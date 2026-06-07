<?php
/**
 * PlagueDr Zencoder Media Pipeline
 * Intercepts video asset uploads and triggers distortion-free cloud optimization.
 */

if ( ! defined( 'WPINC' ) ) {
    die;
}

class PlagueDr_Media_Pipeline {

    public static function init() {
        // Keep 10, 2 to accept both arguments passed by the filter
        add_filter( 'wp_handle_upload', array( __CLASS__, 'process_uploaded_video' ), 10, 2 );
    }

    private static function is_premium_active() {
        return class_exists( 'PlagueDr_Diagnostics' ) && PlagueDr_Diagnostics::is_premium_active();
    }

    private static function get_zencoder_api_key() {
        return get_option( 'plaguedr_zencoder_api_token', '' );
    }

    /**
     * Intercepts media uploads and routes video mime-types out to the cloud pipeline
     * * @param array $upload The upload data array
     * @param string|array $context The upload context (string or array)
     * @return array
     */
    public static function process_uploaded_video( array $upload, $context ): array {
        // WordPress passes $context as a string (e.g., 'upload'). 
        // If your logic needs it as an array, you can cast it here.
        if ( ! is_array( $context ) ) {
            $context = (array) $context;
        }

        if ( ! self::is_premium_active() ) {
            return $upload;
        }

        // Only target video files
        if ( isset( $upload['type'] ) && strpos( $upload['type'], 'video/' ) !== false ) {
            $file_url  = $upload['url'];
            $file_path = $upload['file'];

            $api_key = self::get_zencoder_api_key();
            if ( empty( $api_key ) ) {
                return $upload;
            }

            // Trigger the cloud offload processing function
            self::dispatch_zencoder_job( $file_url, $file_path, $api_key );
        }

        return $upload;
    }

    /**
     * Assembles the asynchronous JSON instruction payload and sends it to the cloud transcoder API
     */
    private static function dispatch_zencoder_job( string $file_url, string $file_path, string $api_key ): void {
        $api_endpoint = 'https://app.zencoder.com/api/v2/jobs';

        $payload = array(
            'input'   => $file_url,
            'outputs' => array(
                array(
                    'label'       => 'web-optimized-mp4',
                    'format'      => 'mp4',
                    'video_codec' => 'h264',
                    'quality'     => 4,
                    'speed'       => 3,
                    'public'      => true
                )
            )
        );

        wp_remote_post( $api_endpoint, array(
            'method'    => 'POST',
            'blocking'  => false,
            'headers'   => array(
                'Content-Type'      => 'application/json',
                'Zencoder-Api-Key'  => $api_key
            ),
            'body'      => json_encode( $payload )
        ));
    }
}