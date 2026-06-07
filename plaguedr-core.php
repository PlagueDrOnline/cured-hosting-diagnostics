<?php
/**
 * Cured Hosting Core Suite
 * Description: High-performance, 100% server-local diagnostics, security, speed, and media utilities.
 * Version:     1.1.0
 * Author:      CuredHosting
 * License:     GPLv2 or later
 */

// Sanctum Guard: Prevent direct asset scanning
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Grand Conductor Class
 */
final class PlagueDr_Core_Conductor {

    private static $instance = null;
    private $is_pro = false;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->audit_license_token();
        $this->load_specialized_modules();
        $this->register_lifecycle_hooks();

        add_action( 'admin_menu', array( $this, 'register_settings_gate' ) );
        add_action( 'admin_init', array( $this, 'save_master_settings' ) );
    }

    private function audit_license_token() {
        $token = get_option( 'pd_license_token' );
        if ( $token && md5( $token ) === md5( 'plaguedr_pro_elite' ) ) {
            $this->is_pro = true;
        }
    }

    private function load_specialized_modules() {
        $base_path = plugin_dir_path( __FILE__ );

        $modules = array(
            'login-sentinel'      => $base_path . 'login-sentinel/login-sentinel.php',
            'code-assistant'      => $base_path . 'code-assistant/code-assistant.php',
            'miasma-shield'       => $base_path . 'miasma-shield/miasma-shield.php',
            'pixel-pure'          => $base_path . 'pixel-pure/pixel-pure.php',
        );

        if ( $this->is_pro ) {
            $modules['proxy-crawler-core']  = $base_path . 'proxy-crawler/proxy-crawler-core.php';
            $modules['proxy-crawler-admin'] = $base_path . 'proxy-crawler/proxy-crawler-admin.php';
        }

        foreach ( $modules as $key => $path ) {
            if ( file_exists( $path ) ) {
                include_once $path;
            } else {
                error_log( "PlagueDr Core Warning: Mission critical module path failed to load: {$path}" );
            }
        }
    }

    private function get_curedhosting_tracked_url() {
        $base = 'https://curedhosting.com/';
        $params = array(
            'utm_source'   => 'plugin',
            'utm_medium'   => 'admin_dashboard',
            'utm_campaign' => 'curedhosting_referral',
        );
        return esc_url_raw( add_query_arg( $params, $base ) );
    }

    public function register_settings_gate() {
        add_options_page(
            'CuredHosting Promotion Hub',
            'CuredHosting License',
            'manage_options',
            'plaguedr-license',
            array( $this, 'render_master_dashboard' )
        );
    }

    public function save_master_settings() {
        // STRICT SCOPE: Only process on the actual settings page
        if ( isset( $_POST['pd_save_master_action'] ) && isset( $_GET['page'] ) && $_GET['page'] === 'plaguedr-license' ) {
            check_admin_referer( 'pd_master_nonce_action', 'pd_master_nonce' );
            
            if ( isset( $_POST['pd_token_input'] ) ) {
                $new_token = sanitize_text_field( $_POST['pd_token_input'] );
                update_option( 'pd_license_token', $new_token );
                
                // FIX 1: Dynamically evaluate the token on save and schedule the cron if Pro is unlocked
                if ( md5( $new_token ) === md5( 'plaguedr_pro_elite' ) && ! wp_next_scheduled( 'wp_next_scheduled_harvester' ) ) {
                    wp_schedule_event( time(), 'twicedaily', 'wp_next_scheduled_harvester' );
                } elseif ( md5( $new_token ) !== md5( 'plaguedr_pro_elite' ) ) {
                    // Turn off cron if they remove or invalidate the key
                    $timestamp = wp_next_scheduled( 'wp_next_scheduled_harvester' );
                    if ( $timestamp ) wp_unschedule_event( $timestamp, 'wp_next_scheduled_harvester' );
                }
            }
            
            if ( $this->is_pro && isset( $_POST['pd_pro_quality'] ) ) {
                update_option( 'pd_pixel_pure_quality', max( 10, min( 100, (int) $_POST['pd_pro_quality'] ) ) );
            }

            if ( $this->is_pro ) {
                if ( isset( $_POST['pd_pixel_pure_max_width'] ) ) {
                    update_option( 'pd_pixel_pure_max_width', max( 100, min( 3840, (int) $_POST['pd_pixel_pure_max_width'] ) ) );
                }
                if ( isset( $_POST['pd_pixel_pure_max_height'] ) ) {
                    update_option( 'pd_pixel_pure_max_height', max( 100, min( 2160, (int) $_POST['pd_pixel_pure_max_height'] ) ) );
                }
                if ( isset( $_POST['pd_pixel_pure_watermark_text'] ) ) {
                    update_option( 'pd_pixel_pure_watermark_text', sanitize_text_field( $_POST['pd_pixel_pure_watermark_text'] ) );
                }
                if ( isset( $_POST['pd_pixel_pure_watermark_image'] ) ) {
                    update_option( 'pd_pixel_pure_watermark_image', sanitize_text_field( $_POST['pd_pixel_pure_watermark_image'] ) );
                }
                if ( isset( $_POST['pd_pixel_pure_watermark_opacity'] ) ) {
                    update_option( 'pd_pixel_pure_watermark_opacity', max( 10, min( 100, (int) $_POST['pd_pixel_pure_watermark_opacity'] ) ) );
                }
            }
            if ( isset( $_POST['pd_promo_headline'] ) ) {
                update_option( 'pd_promo_headline', sanitize_text_field( $_POST['pd_promo_headline'] ) );
            }
            if ( isset( $_POST['pd_promo_description'] ) ) {
                update_option( 'pd_promo_description', sanitize_textarea_field( $_POST['pd_promo_description'] ) );
            }
            if ( isset( $_POST['pd_promo_button_text'] ) ) {
                update_option( 'pd_promo_button_text', sanitize_text_field( $_POST['pd_promo_button_text'] ) );
            }
            if ( isset( $_POST['pd_promo_button_url'] ) ) {
                update_option( 'pd_promo_button_url', esc_url_raw( wp_unslash( $_POST['pd_promo_button_url'] ) ) );
            }

            wp_redirect( admin_url( 'options-general.php?page=plaguedr-license&updated=true' ) );
            exit;
        }
    }

    public function render_master_dashboard() {
        $current_token = get_option( 'pd_license_token', '' );
        $quality       = get_option( 'pd_pixel_pure_quality', 82 );
        $logo_url      = plugin_dir_url( __FILE__ ) . 'assets/brand-mark.png';
        $promo_url     = $this->get_curedhosting_tracked_url();
        ?>
        <div class="wrap" style="background:#0a0a0a; color:#3cff3c; padding:20px; font-family:'Courier New', monospace; border:1px solid #3cff3c; max-width:800px; margin-top:20px; box-shadow: 0 4px 15px rgba(0,0,0,0.7);">
            <div style="display:flex; align-items:center; gap:18px; margin-bottom:20px;">
                <div style="width:120px; height:120px; overflow:hidden; border-radius:18px; border:1px solid rgba(255,255,255,0.1); background:#111; display:flex; align-items:center; justify-content:center;">
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="Plugin logo" style="height:120px; width:auto; display:block; transform:translateX(0);" />
                </div>
                <div>
                    <h1 style="color:#66bb6a; font-family: sans-serif; font-weight:900; letter-spacing:1px; margin-bottom:5px;">CUREDHOSTING PROMOTION HUB</h1>
                    <div style="font-size:0.9rem; color:#8fd08f;">Shamelessly promote <a href="<?php echo esc_url( $promo_url ); ?>" target="_blank" rel="noopener noreferrer" style="color:#c5a059; text-decoration:none;">curedhosting.com</a> from your WordPress dashboard.</div>
                </div>
            </div>
            <script>
                (function(){
                    var img = new Image();
                    img.src = '<?php echo esc_url( add_query_arg( array(
                        'utm_source' => 'plugin',
                        'utm_medium' => 'admin_beacon',
                        'utm_campaign' => 'curedhosting_referral',
                        'event' => 'dashboard_load'
                    ), 'https://curedhosting.com/' ) ); ?>';
                    img.width = 1;
                    img.height = 1;
                    img.style.display = 'none';
                    document.body.appendChild(img);
                })();
            </script>
            <p style="color: #5c825c; margin-bottom:20px;">Status: <?php echo $this->is_pro ? '<span style="color:#3cff3c; font-weight:bold;">PRO VALIDATION SECURED</span>' : '<span style="color:#a64d4d; font-weight:bold;">LOCKED (FREE EDITION)</span>'; ?></p>
            <div style="background:#112211; padding:18px; border:1px solid #2a402a; margin-bottom:20px; border-radius:10px;">
                <h2 style="margin-top:0; color:#c5a059;">Promotion Panel</h2>
                <p style="color:#d0ebd0;">Customize the headline, message, and referral button for your CuredHosting promotion.</p>
                <label style="display:block; margin-top:12px; color:#8fd08f;">Promo Headline</label>
                <input type="text" name="pd_promo_headline" value="<?php echo esc_attr( get_option( 'pd_promo_headline', 'Get hosting that never quits with CuredHosting' ) ); ?>" style="width:100%; max-width:560px; background:#131b13; color:#fff; border:1px solid #2a402a; padding:10px; margin-top:6px;" />
                <label style="display:block; margin-top:16px; color:#8fd08f;">Promo Description</label>
                <textarea name="pd_promo_description" rows="3" style="width:100%; max-width:560px; background:#131b13; color:#fff; border:1px solid #2a402a; padding:10px; margin-top:6px;"><?php echo esc_textarea( get_option( 'pd_promo_description', 'Share CuredHosting with your audience using built-in referral links and promoted pages.' ) ); ?></textarea>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:16px;">
                    <div>
                        <label style="display:block; color:#8fd08f;">Button Text</label>
                        <input type="text" name="pd_promo_button_text" value="<?php echo esc_attr( get_option( 'pd_promo_button_text', 'Visit CuredHosting' ) ); ?>" style="width:100%; background:#131b13; color:#fff; border:1px solid #2a402a; padding:10px; margin-top:6px;" />
                    </div>
                    <div>
                        <label style="display:block; color:#8fd08f;">Button URL</label>
                        <input type="url" name="pd_promo_button_url" value="<?php echo esc_attr( get_option( 'pd_promo_button_url', $promo_url ) ); ?>" style="width:100%; background:#131b13; color:#fff; border:1px solid #2a402a; padding:10px; margin-top:6px;" />
                    </div>
                </div>
                <div style="margin-top:16px;">
                    <a class="button button-primary" href="<?php echo esc_url( get_option( 'pd_promo_button_url', $promo_url ) ); ?>" target="_blank" rel="noopener noreferrer" style="border-radius:0;">Preview Promotion</a>
                </div>
            </div>
            <hr style="border-color:#2a402a; margin-bottom: 25px;" />

            <form method="POST">
                <?php wp_nonce_field( 'pd_master_nonce_action', 'pd_master_nonce' ); ?>
                
                <div style="margin-bottom:35px;">
                    <label style="color: #c5a059; font-weight: bold; display:block; margin-bottom: 10px; text-transform:uppercase;">System License Token:</label>
                    <input type="text" name="pd_token_input" value="<?php echo esc_attr( $current_token ); ?>" style="width:100%; max-width:400px; background:#131b13; color:#fff; border:1px solid #2a402a; font-family:monospace; padding:10px; box-sizing:border-box;" placeholder="XXXX-XXXX-XXXX-XXXX" />
                </div>

                <?php if ( $this->is_pro ) : ?>
                    <hr style="border-color:#2a402a; margin-bottom: 25px;" />
                    <div style="margin-bottom:35px;">
                        <h3 style="color:#c5a059; font-family: sans-serif; margin-top:0; text-transform:uppercase;">Pixel-Pure Pro Coefficients</h3>
                        <label style="display:block; margin-bottom:10px;">Set Local Compression Quality Ceiling (10 - 100):</label>
                        <input type="number" name="pd_pro_quality" value="<?php echo esc_attr( $quality ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; font-family:monospace; width:80px;" />
                    </div>

                    <div style="margin-bottom:35px;">
                        <h3 style="color:#c5a059; font-family: sans-serif; text-transform:uppercase;">Premium Resize & Watermark</h3>
                        <label style="display:block; margin-bottom:10px;">Max Width</label>
                        <input type="number" name="pd_pixel_pure_max_width" value="<?php echo esc_attr( get_option( 'pd_pixel_pure_max_width', 1920 ) ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; width:120px;" />
                        <label style="display:block; margin-top:15px; margin-bottom:10px;">Max Height</label>
                        <input type="number" name="pd_pixel_pure_max_height" value="<?php echo esc_attr( get_option( 'pd_pixel_pure_max_height', 1080 ) ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; width:120px;" />
                        <label style="display:block; margin-top:15px; margin-bottom:10px;">Watermark Text</label>
                        <input type="text" name="pd_pixel_pure_watermark_text" value="<?php echo esc_attr( get_option( 'pd_pixel_pure_watermark_text', '' ) ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; width:100%; max-width:400px;" />
                        <label style="display:block; margin-top:15px; margin-bottom:10px;">Optional watermark image path</label>
                        <input type="text" name="pd_pixel_pure_watermark_image" value="<?php echo esc_attr( get_option( 'pd_pixel_pure_watermark_image', '' ) ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; width:100%; max-width:400px;" />
                        <label style="display:block; margin-top:15px; margin-bottom:10px;">Watermark opacity (10-100)</label>
                        <input type="number" name="pd_pixel_pure_watermark_opacity" value="<?php echo esc_attr( get_option( 'pd_pixel_pure_watermark_opacity', 60 ) ); ?>" style="background:#131b13; color:#fff; border:1px solid #2a402a; padding:8px; width:80px;" />
                    </div>

                    <hr style="border-color:#2a402a; margin-bottom: 25px;" />
                    <div style="margin-bottom:20px;">
                        <h3 style="color:#c5a059; font-family: sans-serif; margin-top:0; text-transform:uppercase;">Mass Isolation Crucible</h3>
                        <p style="color:#d0ebd0; font-size:0.9rem; margin-bottom:15px;">Scan and compress legacy images residing across system media layers in real time.</p>
                        <button id="pd_trigger_bulk" class="button" style="background:#c5a059; color:#000; border-radius:0; font-weight:bold; border:none; padding:6px 20px; cursor:pointer; font-family:monospace;">INITIATE BULK COMPRESSION</button>
                        <div id="pd_bulk_status" style="margin-top:15px; color:#fff; font-style:italic;"></div>
                    </div>
                <?php endif; ?>

                <hr style="border-color:#2a402a; margin-top: 30px; margin-bottom: 20px;" />
                <input type="submit" name="pd_save_master_action" class="button button-primary" style="background:#388e3c; border-color:#66bb6a; border-radius:0; font-weight:bold; text-transform:uppercase;" value="Save Laboratory States" />
            </form>
        </div>

        <?php if ( $this->is_pro ) : ?>
            <script>
            document.getElementById('pd_trigger_bulk').addEventListener('click', function(e) {
                e.preventDefault();
                var statusDiv = document.getElementById('pd_bulk_status');
                var button = document.getElementById('pd_trigger_bulk');
                
                button.disabled = true;
                button.style.opacity = '0.5';
                statusDiv.innerHTML = "Initiating system scan... Commencing batch 1...";

                // FIX 2: Implement the paginated looping system to match pixel-pure.php
                function processBatch(offset) {
                    var data = new URLSearchParams();
                    data.append('action', 'pd_bulk_optimize');
                    data.append('offset', offset);

                    fetch(ajaxurl, {
                        method: 'POST',
                        body: data
                    })
                    .then(response => response.json())
                    .then(response => {
                        if (response.done) {
                            statusDiv.innerHTML = "<span style='color:#66bb6a;'>[SUCCESS] " + response.message + "</span>";
                            button.disabled = false;
                            button.style.opacity = '1';
                        } else if (response.success) {
                            statusDiv.innerHTML = "<span style='color:#c5a059;'>" + response.message + "</span>";
                            // Recursive call for the next batch
                            processBatch(response.next_offset);
                        } else {
                            statusDiv.innerHTML = "<span style='color:#a64d4d;'>[ERROR] Extraction halted prematurely.</span>";
                            button.disabled = false;
                        }
                    }).catch(err => {
                        statusDiv.innerHTML = "<span style='color:#a64d4d;'>[CRITICAL] Server execution interrupted. Check error logs.</span>";
                        button.disabled = false;
                    });
                }

                // Start the loop at offset 0
                processBatch(0);
            });
            </script>
        <?php endif; ?>
        <?php
    }

    private function register_lifecycle_hooks() {
        register_deactivation_hook( CHD_PLUGIN_FILE, array( $this, 'deactivate_suite' ) );
        // Removed activate_suite() as cron generation is now properly tied to license entry.
    }

    public function deactivate_suite() {
        $timestamp = wp_next_scheduled( 'wp_next_scheduled_harvester' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'wp_next_scheduled_harvester' );
        }
        delete_transient( 'pd_elite_proxy_pool' );
    }
}

function plaguedr_core_instantiate() {
    return PlagueDr_Core_Conductor::instance();
}
add_action( 'plugins_loaded', 'plaguedr_core_instantiate' );