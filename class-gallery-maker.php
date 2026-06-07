<?php
/**
 * PlagueDr Gallery Maker
 * Builds image/video galleries from remote URLs and renders embeddable shortcode output.
 *
 * @package PlagueDr_Toolset
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PlagueDr_Gallery_Maker {

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'save_gallery_definition' ) );
        add_action( 'admin_init', array( $this, 'delete_gallery_definition' ) );
        add_shortcode( 'plaguedr_gallery', array( $this, 'render_gallery_shortcode' ) );
    }

    public function register_admin_menu() {
        add_options_page(
            'PlagueDr Gallery Maker',
            'Gallery Maker',
            'manage_options',
            'plaguedr-gallery-maker',
            array( $this, 'render_admin_page' )
        );
    }

    public function save_gallery_definition() {
        if ( ! isset( $_POST['plaguedr_gallery_save'] ) || ! isset( $_GET['page'] ) || $_GET['page'] !== 'plaguedr-gallery-maker' ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        check_admin_referer( 'plaguedr_gallery_nonce_action', 'plaguedr_gallery_nonce' );

        $slug = sanitize_title_with_dashes( wp_unslash( $_POST['plaguedr_gallery_slug'] ?? '' ) );
        $title = sanitize_text_field( wp_unslash( $_POST['plaguedr_gallery_title'] ?? '' ) );
        $raw_items = sanitize_textarea_field( wp_unslash( $_POST['plaguedr_gallery_items'] ?? '' ) );

        if ( empty( $slug ) || empty( $raw_items ) ) {
            add_settings_error( 'plaguedr-gallery-maker', 'plaguedr_gallery_error', 'Gallery slug and item list are required.', 'error' );
            return;
        }

        $items = $this->parse_gallery_items( $raw_items );
        if ( empty( $items ) ) {
            add_settings_error( 'plaguedr-gallery-maker', 'plaguedr_gallery_error', 'No valid gallery URLs were detected.', 'error' );
            return;
        }

        $galleries = get_option( 'plaguedr_gallery_definitions', array() );
        $galleries[ $slug ] = array(
            'slug'       => $slug,
            'title'      => $title,
            'items'      => $items,
            'updated_at' => current_time( 'mysql' ),
        );

        update_option( 'plaguedr_gallery_definitions', $galleries );
        add_settings_error( 'plaguedr-gallery-maker', 'plaguedr_gallery_saved', 'Gallery saved successfully.', 'updated' );
    }

    public function delete_gallery_definition() {
        if ( ! isset( $_GET['plaguedr_gallery_delete'] ) || ! isset( $_GET['page'] ) || $_GET['page'] !== 'plaguedr-gallery-maker' ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'plaguedr_gallery_delete_nonce' ) ) {
            return;
        }

        $slug = sanitize_title_with_dashes( wp_unslash( $_GET['plaguedr_gallery_delete'] ) );
        $galleries = get_option( 'plaguedr_gallery_definitions', array() );

        if ( isset( $galleries[ $slug ] ) ) {
            unset( $galleries[ $slug ] );
            update_option( 'plaguedr_gallery_definitions', $galleries );
            add_settings_error( 'plaguedr-gallery-maker', 'plaguedr_gallery_deleted', 'Gallery deleted successfully.', 'updated' );
        }
    }

    public function render_admin_page() {
        $galleries = get_option( 'plaguedr_gallery_definitions', array() );
        $edit_slug = isset( $_GET['edit'] ) ? sanitize_title_with_dashes( wp_unslash( $_GET['edit'] ) ) : '';
        $edit_gallery = $edit_slug && isset( $galleries[ $edit_slug ] ) ? $galleries[ $edit_slug ] : null;

        settings_errors( 'plaguedr-gallery-maker' );
        ?>
        <div class="wrap">
            <h1>PlagueDr Gallery Maker</h1>
            <p>Create embeddable galleries with remote image and video URLs. Use the shortcode <code>[plaguedr_gallery slug="gallery-slug"]</code> to render.</p>

            <div style="display:flex; gap:40px; flex-wrap:wrap;">
                <div style="flex:1; min-width:380px; max-width:680px;">
                    <form method="post" action="?page=plaguedr-gallery-maker">
                        <?php wp_nonce_field( 'plaguedr_gallery_nonce_action', 'plaguedr_gallery_nonce' ); ?>
                        <table class="form-table" style="max-width:680px;">
                            <tr valign="top">
                                <th scope="row">Gallery Slug</th>
                                <td>
                                    <input type="text" name="plaguedr_gallery_slug" value="<?php echo esc_attr( $edit_gallery['slug'] ?? '' ); ?>" class="regular-text" <?php echo $edit_gallery ? 'readonly' : ''; ?> />
                                    <p class="description">A unique identifier used in the shortcode. Example: <code>featured-art</code>.</p>
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">Gallery Title</th>
                                <td>
                                    <input type="text" name="plaguedr_gallery_title" value="<?php echo esc_attr( $edit_gallery['title'] ?? '' ); ?>" class="regular-text" />
                                </td>
                            </tr>
                            <tr valign="top">
                                <th scope="row">Remote URLs</th>
                                <td>
                                    <textarea name="plaguedr_gallery_items" rows="10" class="large-text code"><?php
                                        if ( $edit_gallery && isset( $edit_gallery['items'] ) ) {
                                            foreach ( $edit_gallery['items'] as $item ) {
                                                echo esc_textarea( $item['label'] ? $item['label'] . ' | ' . $item['url'] : $item['url'] ) . "\n";
                                            }
                                        }
                                    ?></textarea>
                                    <p class="description">Enter one URL per line. Optional label may be added using <code>Label | https://example.com/media.mp4</code>.</p>
                                </td>
                            </tr>
                        </table>
                        <p class="submit"><button type="submit" name="plaguedr_gallery_save" class="button button-primary">Save Gallery</button></p>
                    </form>
                </div>

                <div style="flex:1; min-width:280px; max-width:420px;">
                    <h2>Existing Galleries</h2>
                    <?php if ( empty( $galleries ) ) : ?>
                        <p>No galleries defined yet.</p>
                    <?php else : ?>
                        <table class="widefat fixed striped">
                            <thead>
                                <tr>
                                    <th>Slug</th>
                                    <th>Title</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $galleries as $gallery ) : ?>
                                    <tr>
                                        <td><?php echo esc_html( $gallery['slug'] ); ?></td>
                                        <td><?php echo esc_html( $gallery['title'] ); ?></td>
                                        <td>
                                            <a href="?page=plaguedr-gallery-maker&edit=<?php echo esc_attr( $gallery['slug'] ); ?>">Edit</a> |
                                            <a href="?page=plaguedr-gallery-maker&plaguedr_gallery_delete=<?php echo esc_attr( $gallery['slug'] ); ?>&_wpnonce=<?php echo esc_attr( wp_create_nonce( 'plaguedr_gallery_delete_nonce' ) ); ?>" onclick="return confirm('Delete this gallery?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div style="margin-top:30px; max-width:820px;">
                <h2>Shortcode Usage</h2>
                <p>Place this shortcode inside any post or page to render the gallery:</p>
                <pre style="background:#f1f1f1; padding:12px; border-radius:4px;"><code>[plaguedr_gallery slug="your-gallery-slug"]</code></pre>
                <p>This builder supports:</p>
                <ul>
                    <li>Remote image URLs (<code>.jpg .png .webp .gif</code>)</li>
                    <li>Remote video URLs and embeds (YouTube, Vimeo, Dailymotion, MP4, WebM)</li>
                    <li>Optional item labels</li>
                </ul>
            </div>
        </div>
        <?php
    }

    public function render_gallery_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'slug' => '',
            'columns' => 3,
        ), $atts, 'plaguedr_gallery' );

        $slug = sanitize_title_with_dashes( $atts['slug'] );
        if ( empty( $slug ) ) {
            return '<div class="plaguedr-gallery-error">Gallery slug required.</div>';
        }

        $galleries = get_option( 'plaguedr_gallery_definitions', array() );
        if ( ! isset( $galleries[ $slug ] ) || empty( $galleries[ $slug ]['items'] ) ) {
            return '<div class="plaguedr-gallery-error">Gallery not found.</div>';
        }

        $gallery = $galleries[ $slug ];
        $columns = max( 1, min( 6, absint( $atts['columns'] ) ) );
        $items = $gallery['items'];
        $output = '';

        $output .= '<div class="plaguedr-gallery-grid" data-columns="' . esc_attr( $columns ) . '">';
        foreach ( $items as $item ) {
            $output .= '<div class="plaguedr-gallery-item">';
            $output .= '<div class="plaguedr-gallery-media">';
            $output .= $this->render_gallery_item( $item );
            $output .= '</div>';
            if ( ! empty( $item['label'] ) ) {
                $output .= '<div class="plaguedr-gallery-caption">' . esc_html( $item['label'] ) . '</div>';
            }
            $output .= '</div>';
        }
        $output .= '</div>';

        $output .= '<style>
            .plaguedr-gallery-grid{display:grid;gap:16px;grid-template-columns:repeat(' . esc_attr( $columns ) . ',minmax(0,1fr));margin:0;padding:0;}
            .plaguedr-gallery-item{background:#111;border:1px solid #222;padding:8px;border-radius:8px;}
            .plaguedr-gallery-media img,.plaguedr-gallery-media iframe,.plaguedr-gallery-media video{width:100%;height:auto;border-radius:6px;display:block;}
            .plaguedr-gallery-caption{margin-top:8px;color:#ddd;font-size:0.95rem;}
            .plaguedr-gallery-error{padding:12px;border:1px solid #c00;background:#280000;color:#fff;border-radius:6px;}
        </style>';

        return $output;
    }

    private function render_gallery_item( $item ) {
        $url = esc_url_raw( $item['url'] );
        if ( empty( $url ) ) {
            return '<div class="plaguedr-gallery-error">Invalid media URL.</div>';
        }

        $type = $this->detect_media_type( $url );
        if ( $type === 'image' ) {
            return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $item['label'] ?: 'Gallery image' ) . '" loading="lazy" />';
        }

        if ( $type === 'video' ) {
            $embed = wp_oembed_get( $url, array( 'width' => 640 ) );
            if ( $embed ) {
                return $embed;
            }

            $video_url = esc_url( $url );
            return '<video controls preload="metadata"><source src="' . $video_url . '"></video>';
        }

        $embed = wp_oembed_get( $url, array( 'width' => 640 ) );
        if ( $embed ) {
            return $embed;
        }

        return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">View media</a>';
    }

    private function detect_media_type( $url ) {
        $extension = strtolower( pathinfo( parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
        $image_extensions = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg' );
        $video_extensions = array( 'mp4', 'mov', 'webm', 'ogg', 'ogv' );

        if ( in_array( $extension, $image_extensions, true ) ) {
            return 'image';
        }

        if ( in_array( $extension, $video_extensions, true ) ) {
            return 'video';
        }

        return 'embed';
    }

    private function parse_gallery_items( $raw_text ) {
        $lines = preg_split( '/\r?\n/', trim( $raw_text ) );
        $items = array();

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }

            $label = '';
            $url = $line;
            if ( strpos( $line, '|' ) !== false ) {
                list( $label, $url ) = array_map( 'trim', explode( '|', $line, 2 ) );
            }

            $url = esc_url_raw( $url );
            if ( empty( $url ) ) {
                continue;
            }

            $items[] = array(
                'label' => sanitize_text_field( $label ),
                'url'   => $url,
            );
        }

        return $items;
    }
}

function plaguedr_gallery_maker_init() {
    return PlagueDr_Gallery_Maker::instance();
}
add_action( 'plugins_loaded', 'plaguedr_gallery_maker_init' );
