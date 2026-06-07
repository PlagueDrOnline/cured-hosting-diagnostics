<?php
/**
 * PlagueDr Banner & Affiliate Manager
 * Premium banner placement and affiliate link management for WordPress.
 *
 * @package PlagueDr_Toolset
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PlagueDr_Banner_Affiliate {

    private static $instance = null;
    private $premium = false;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->premium = $this->is_premium_active();

        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'save_settings' ) );
        add_action( 'admin_init', array( $this, 'handle_deletes' ) );

        add_shortcode( 'plaguedr_banner', array( $this, 'render_banner_shortcode' ) );
        add_shortcode( 'plaguedr_affiliate', array( $this, 'render_affiliate_shortcode' ) );

        add_action( 'wp_body_open', array( $this, 'render_header_banners' ) );
        add_action( 'wp_head', array( $this, 'render_header_fallback' ), 1 );
        add_action( 'wp_footer', array( $this, 'render_footer_banners' ) );
    }

    private function is_premium_active() {
        return class_exists( 'PlagueDr_Diagnostics' ) && PlagueDr_Diagnostics::is_premium_active();
    }

    public function register_admin_menu() {
        add_options_page(
            'PlagueDr Banner Manager',
            'Banner Manager',
            'manage_options',
            'plaguedr-banner-affiliate',
            array( $this, 'render_admin_page' )
        );
    }

    public function save_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( ! $this->premium ) {
            return;
        }

        if ( isset( $_POST['plaguedr_banner_affiliate_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['plaguedr_banner_affiliate_nonce'] ) ), 'plaguedr_banner_affiliate_save' ) ) {
            if ( isset( $_POST['plaguedr_save_banner'] ) ) {
                $this->save_banner_definition();
            }

            if ( isset( $_POST['plaguedr_save_affiliate'] ) ) {
                $this->save_affiliate_definition();
            }
        }
    }

    public function handle_deletes() {
        if ( ! current_user_can( 'manage_options' ) || ! $this->premium ) {
            return;
        }

        if ( isset( $_GET['plaguedr_delete_banner'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'plaguedr_delete_banner' ) ) {
            $slug = sanitize_title_with_dashes( wp_unslash( $_GET['plaguedr_delete_banner'] ) );
            $banners = get_option( 'plaguedr_banner_definitions', array() );
            if ( isset( $banners[ $slug ] ) ) {
                unset( $banners[ $slug ] );
                update_option( 'plaguedr_banner_definitions', $banners );
                add_settings_error( 'plaguedr_banner_affiliate', 'banner_deleted', 'Banner removed.', 'updated' );
            }
        }

        if ( isset( $_GET['plaguedr_delete_affiliate'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'plaguedr_delete_affiliate' ) ) {
            $slug = sanitize_title_with_dashes( wp_unslash( $_GET['plaguedr_delete_affiliate'] ) );
            $programs = get_option( 'plaguedr_affiliate_definitions', array() );
            if ( isset( $programs[ $slug ] ) ) {
                unset( $programs[ $slug ] );
                update_option( 'plaguedr_affiliate_definitions', $programs );
                add_settings_error( 'plaguedr_banner_affiliate', 'affiliate_deleted', 'Affiliate program removed.', 'updated' );
            }
        }
    }

    private function save_banner_definition() {
        $slug = sanitize_title_with_dashes( wp_unslash( $_POST['plaguedr_banner_slug'] ?? '' ) );
        $title = sanitize_text_field( wp_unslash( $_POST['plaguedr_banner_title'] ?? '' ) );
        $image = esc_url_raw( wp_unslash( $_POST['plaguedr_banner_image'] ?? '' ) );
        $url = esc_url_raw( wp_unslash( $_POST['plaguedr_banner_url'] ?? '' ) );
        $placement = sanitize_text_field( wp_unslash( $_POST['plaguedr_banner_placement'] ?? 'manual' ) );
        $caption = sanitize_text_field( wp_unslash( $_POST['plaguedr_banner_caption'] ?? '' ) );
        $affiliate = sanitize_title_with_dashes( wp_unslash( $_POST['plaguedr_banner_affiliate'] ?? '' ) );
        $active = isset( $_POST['plaguedr_banner_active'] ) ? true : false;

        if ( empty( $slug ) || empty( $image ) || empty( $url ) ) {
            add_settings_error( 'plaguedr_banner_affiliate', 'banner_error', 'Banner slug, image URL, and destination URL are required.', 'error' );
            return;
        }

        $banners = get_option( 'plaguedr_banner_definitions', array() );
        $banners[ $slug ] = array(
            'slug' => $slug,
            'title' => $title,
            'image' => $image,
            'url' => $url,
            'placement' => in_array( $placement, array( 'header', 'footer', 'sidebar', 'manual' ), true ) ? $placement : 'manual',
            'caption' => $caption,
            'affiliate' => $affiliate,
            'active' => $active,
            'updated_at' => current_time( 'mysql' ),
        );

        update_option( 'plaguedr_banner_definitions', $banners );
        add_settings_error( 'plaguedr_banner_affiliate', 'banner_saved', 'Banner saved.', 'updated' );
    }

    private function save_affiliate_definition() {
        $slug = sanitize_title_with_dashes( wp_unslash( $_POST['plaguedr_affiliate_slug'] ?? '' ) );
        $partner = sanitize_text_field( wp_unslash( $_POST['plaguedr_affiliate_partner'] ?? '' ) );
        $base_url = esc_url_raw( wp_unslash( $_POST['plaguedr_affiliate_base_url'] ?? '' ) );
        $query_key = sanitize_text_field( wp_unslash( $_POST['plaguedr_affiliate_query_key'] ?? 'ref' ) );
        $query_value = sanitize_text_field( wp_unslash( $_POST['plaguedr_affiliate_query_value'] ?? '' ) );
        $description = sanitize_textarea_field( wp_unslash( $_POST['plaguedr_affiliate_description'] ?? '' ) );
        $active = isset( $_POST['plaguedr_affiliate_active'] ) ? true : false;

        if ( empty( $slug ) || empty( $partner ) || empty( $base_url ) || empty( $query_value ) ) {
            add_settings_error( 'plaguedr_banner_affiliate', 'affiliate_error', 'Affiliate slug, partner, base URL, and parameter value are required.', 'error' );
            return;
        }

        $programs = get_option( 'plaguedr_affiliate_definitions', array() );
        $programs[ $slug ] = array(
            'slug' => $slug,
            'partner' => $partner,
            'base_url' => $base_url,
            'query_key' => $query_key,
            'query_value' => $query_value,
            'description' => $description,
            'active' => $active,
            'updated_at' => current_time( 'mysql' ),
        );

        update_option( 'plaguedr_affiliate_definitions', $programs );
        add_settings_error( 'plaguedr_banner_affiliate', 'affiliate_saved', 'Affiliate program saved.', 'updated' );
    }

    public function render_admin_page() {
        $banners = get_option( 'plaguedr_banner_definitions', array() );
        $programs = get_option( 'plaguedr_affiliate_definitions', array() );
        $edit_banner = null;
        $edit_affiliate = null;

        if ( isset( $_GET['edit_banner'] ) ) {
            $slug = sanitize_title_with_dashes( wp_unslash( $_GET['edit_banner'] ) );
            if ( isset( $banners[ $slug ] ) ) {
                $edit_banner = $banners[ $slug ];
            }
        }

        if ( isset( $_GET['edit_affiliate'] ) ) {
            $slug = sanitize_title_with_dashes( wp_unslash( $_GET['edit_affiliate'] ) );
            if ( isset( $programs[ $slug ] ) ) {
                $edit_affiliate = $programs[ $slug ];
            }
        }

        settings_errors( 'plaguedr_banner_affiliate' );
        ?>
        <div class="wrap">
            <h1>PlagueDr Banner & Affiliate Manager</h1>
            <?php if ( ! $this->premium ) : ?>
                <div class="notice notice-error"><p><strong>Premium feature:</strong> Banner placement and affiliate manager require an active premium license.</p></div>
            <?php endif; ?>
            <div class="postbox-container" style="width:100%;"> 
                <div class="meta-box-sortables ui-sortable" style="display:flex; gap:24px; flex-wrap:wrap;">
                    <div style="flex:1 1 480px; max-width:720px;">
                        <div class="postbox">
                            <h2 class="hndle"><span>Banner Campaigns</span></h2>
                            <div class="inside">
                                <form method="post" action="?page=plaguedr-banner-affiliate">
                                    <?php wp_nonce_field( 'plaguedr_banner_affiliate_save', 'plaguedr_banner_affiliate_nonce' ); ?>
                                    <input type="hidden" name="plaguedr_save_banner" value="1" />
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_slug">Banner Slug</label></th>
                                            <td><input id="plaguedr_banner_slug" name="plaguedr_banner_slug" type="text" value="<?php echo esc_attr( $edit_banner['slug'] ?? '' ); ?>" class="regular-text" <?php echo $edit_banner ? 'readonly' : ''; ?> /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_title">Banner Title</label></th>
                                            <td><input id="plaguedr_banner_title" name="plaguedr_banner_title" type="text" value="<?php echo esc_attr( $edit_banner['title'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_image">Banner Image URL</label></th>
                                            <td><input id="plaguedr_banner_image" name="plaguedr_banner_image" type="url" value="<?php echo esc_attr( $edit_banner['image'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_url">Destination URL</label></th>
                                            <td><input id="plaguedr_banner_url" name="plaguedr_banner_url" type="url" value="<?php echo esc_attr( $edit_banner['url'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_placement">Placement</label></th>
                                            <td>
                                                <select id="plaguedr_banner_placement" name="plaguedr_banner_placement">
                                                    <?php foreach ( array( 'header' => 'Site Header', 'footer' => 'Site Footer', 'sidebar' => 'Sidebar / Inline', 'manual' => 'Manual Shortcode' ) as $key => $label ) : ?>
                                                        <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $edit_banner['placement'] ?? 'manual', $key ); ?>><?php echo esc_html( $label ); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_caption">Caption</label></th>
                                            <td><input id="plaguedr_banner_caption" name="plaguedr_banner_caption" type="text" value="<?php echo esc_attr( $edit_banner['caption'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_banner_affiliate">Affiliate Program</label></th>
                                            <td>
                                                <input id="plaguedr_banner_affiliate" name="plaguedr_banner_affiliate" type="text" value="<?php echo esc_attr( $edit_banner['affiliate'] ?? '' ); ?>" class="regular-text" />
                                                <p class="description">Optional affiliate program slug to wrap the destination URL with a tracking link.</p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">Status</th>
                                            <td><label><input name="plaguedr_banner_active" type="checkbox" value="1" <?php checked( $edit_banner['active'] ?? false ); ?> /> Active</label></td>
                                        </tr>
                                    </table>
                                    <?php submit_button( $this->premium ? 'Save Banner' : 'Premium required', 'primary', 'submit', $this->premium ); ?>
                                </form>
                            </div>
                        </div>

                        <div class="postbox" style="margin-top:24px;">
                            <h2 class="hndle"><span>Affiliate Programs</span></h2>
                            <div class="inside">
                                <form method="post" action="?page=plaguedr-banner-affiliate">
                                    <?php wp_nonce_field( 'plaguedr_banner_affiliate_save', 'plaguedr_banner_affiliate_nonce' ); ?>
                                    <input type="hidden" name="plaguedr_save_affiliate" value="1" />
                                    <table class="form-table">
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_slug">Affiliate Slug</label></th>
                                            <td><input id="plaguedr_affiliate_slug" name="plaguedr_affiliate_slug" type="text" value="<?php echo esc_attr( $edit_affiliate['slug'] ?? '' ); ?>" class="regular-text" <?php echo $edit_affiliate ? 'readonly' : ''; ?> /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_partner">Partner Name</label></th>
                                            <td><input id="plaguedr_affiliate_partner" name="plaguedr_affiliate_partner" type="text" value="<?php echo esc_attr( $edit_affiliate['partner'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_base_url">Base URL</label></th>
                                            <td><input id="plaguedr_affiliate_base_url" name="plaguedr_affiliate_base_url" type="url" value="<?php echo esc_attr( $edit_affiliate['base_url'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_query_key">Query Parameter</label></th>
                                            <td><input id="plaguedr_affiliate_query_key" name="plaguedr_affiliate_query_key" type="text" value="<?php echo esc_attr( $edit_affiliate['query_key'] ?? 'ref' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_query_value">Parameter Value</label></th>
                                            <td><input id="plaguedr_affiliate_query_value" name="plaguedr_affiliate_query_value" type="text" value="<?php echo esc_attr( $edit_affiliate['query_value'] ?? '' ); ?>" class="regular-text" /></td>
                                        </tr>
                                        <tr>
                                            <th scope="row"><label for="plaguedr_affiliate_description">Description</label></th>
                                            <td><textarea id="plaguedr_affiliate_description" name="plaguedr_affiliate_description" rows="4" class="large-text"><?php echo esc_textarea( $edit_affiliate['description'] ?? '' ); ?></textarea></td>
                                        </tr>
                                        <tr>
                                            <th scope="row">Status</th>
                                            <td><label><input name="plaguedr_affiliate_active" type="checkbox" value="1" <?php checked( $edit_affiliate['active'] ?? false ); ?> /> Active</label></td>
                                        </tr>
                                    </table>
                                    <?php submit_button( $this->premium ? 'Save Affiliate Program' : 'Premium required', 'primary', 'submit', $this->premium ); ?>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div style="flex:1 1 320px; max-width:380px;">
                        <div class="postbox">
                            <h2 class="hndle"><span>Shortcodes</span></h2>
                            <div class="inside">
                                <p><code>[plaguedr_banner slug="banner-slug"]</code> — renders a banner by slug.</p>
                                <p><code>[plaguedr_affiliate slug="partner-slug" text="Shop now"]</code> — returns an affiliate URL button.</p>
                                <p>Auto-placement banners will appear in the site header or footer when placement is set.</p>
                            </div>
                        </div>

                        <div class="postbox" style="margin-top:24px;">
                            <h2 class="hndle"><span>Active Campaigns</span></h2>
                            <div class="inside">
                                <?php if ( empty( $banners ) && empty( $programs ) ) : ?>
                                    <p>No banner campaigns or affiliate programs defined yet.</p>
                                <?php else : ?>
                                    <h3>Banners</h3>
                                    <ul>
                                        <?php foreach ( $banners as $banner ) : ?>
                                            <li><?php echo esc_html( $banner['slug'] ); ?> — <?php echo esc_html( $banner['placement'] ); ?> <?php echo $banner['active'] ? '(active)' : '(inactive)'; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <h3>Affiliates</h3>
                                    <ul>
                                        <?php foreach ( $programs as $program ) : ?>
                                            <li><?php echo esc_html( $program['slug'] ); ?> — <?php echo esc_html( $program['partner'] ); ?> <?php echo $program['active'] ? '(active)' : '(inactive)'; ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="postbox" style="margin-top:24px;">
                    <h2 class="hndle"><span>Available Banners</span></h2>
                    <div class="inside">
                        <?php if ( empty( $banners ) ) : ?>
                            <p>No banners defined.</p>
                        <?php else : ?>
                            <table class="widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th>Slug</th>
                                        <th>Placement</th>
                                        <th>Affiliate</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $banners as $banner ) : ?>
                                        <tr>
                                            <td><?php echo esc_html( $banner['slug'] ); ?></td>
                                            <td><?php echo esc_html( $banner['placement'] ); ?></td>
                                            <td><?php echo esc_html( $banner['affiliate'] ); ?></td>
                                            <td>
                                                <a href="?page=plaguedr-banner-affiliate&edit_banner=<?php echo esc_attr( $banner['slug'] ); ?>">Edit</a> |
                                                <a href="?page=plaguedr-banner-affiliate&plaguedr_delete_banner=<?php echo esc_attr( $banner['slug'] ); ?>&amp;_wpnonce=<?php echo esc_attr( wp_create_nonce( 'plaguedr_delete_banner' ) ); ?>" onclick="return confirm('Delete this banner?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="postbox" style="margin-top:24px;">
                    <h2 class="hndle"><span>Affiliate Programs</span></h2>
                    <div class="inside">
                        <?php if ( empty( $programs ) ) : ?>
                            <p>No affiliate programs defined.</p>
                        <?php else : ?>
                            <table class="widefat fixed striped">
                                <thead>
                                    <tr>
                                        <th>Slug</th>
                                        <th>Partner</th>
                                        <th>URL</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $programs as $program ) : ?>
                                        <tr>
                                            <td><?php echo esc_html( $program['slug'] ); ?></td>
                                            <td><?php echo esc_html( $program['partner'] ); ?></td>
                                            <td><code><?php echo esc_html( $this->build_affiliate_url( $program ) ); ?></code></td>
                                            <td>
                                                <a href="?page=plaguedr-banner-affiliate&edit_affiliate=<?php echo esc_attr( $program['slug'] ); ?>">Edit</a> |
                                                <a href="?page=plaguedr-banner-affiliate&plaguedr_delete_affiliate=<?php echo esc_attr( $program['slug'] ); ?>&amp;_wpnonce=<?php echo esc_attr( wp_create_nonce( 'plaguedr_delete_affiliate' ) ); ?>" onclick="return confirm('Delete this affiliate program?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function render_banner_shortcode( $atts ) {
        if ( ! $this->premium ) {
            return '<div class="plaguedr-banner-error">Premium banner feature is locked.</div>';
        }

        $atts = shortcode_atts( array( 'slug' => '' ), $atts, 'plaguedr_banner' );
        $slug = sanitize_title_with_dashes( $atts['slug'] );

        if ( empty( $slug ) ) {
            return '<div class="plaguedr-banner-error">Banner slug required.</div>';
        }

        $banners = get_option( 'plaguedr_banner_definitions', array() );
        if ( empty( $banners[ $slug ] ) || ! $banners[ $slug ]['active'] ) {
            return '<div class="plaguedr-banner-error">Banner not found or inactive.</div>';
        }

        return $this->render_banner( $banners[ $slug ] );
    }

    public function render_affiliate_shortcode( $atts ) {
        if ( ! $this->premium ) {
            return '<div class="plaguedr-affiliate-error">Premium affiliate feature is locked.</div>';
        }

        $atts = shortcode_atts( array( 'slug' => '', 'text' => 'Visit partner' ), $atts, 'plaguedr_affiliate' );
        $slug = sanitize_title_with_dashes( $atts['slug'] );

        if ( empty( $slug ) ) {
            return '<div class="plaguedr-affiliate-error">Affiliate slug required.</div>';
        }

        $programs = get_option( 'plaguedr_affiliate_definitions', array() );
        if ( empty( $programs[ $slug ] ) || ! $programs[ $slug ]['active'] ) {
            return '<div class="plaguedr-affiliate-error">Affiliate program not found or inactive.</div>';
        }

        $url = $this->build_affiliate_url( $programs[ $slug ] );
        return '<a class="plaguedr-affiliate-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( sanitize_text_field( $atts['text'] ) ) . '</a>';
    }

    public function render_header_banners() {
        if ( ! $this->premium ) {
            return;
        }
        $this->render_placement( 'header' );
    }

    public function render_header_fallback() {
        if ( ! $this->premium ) {
            return;
        }
        if ( did_action( 'wp_body_open' ) > 0 ) {
            return;
        }
        $this->render_placement( 'header' );
    }

    public function render_footer_banners() {
        if ( ! $this->premium ) {
            return;
        }
        $this->render_placement( 'footer' );
    }

    private function render_placement( $placement ) {
        $banners = get_option( 'plaguedr_banner_definitions', array() );
        if ( empty( $banners ) ) {
            return;
        }

        $html = '';
        foreach ( $banners as $banner ) {
            if ( $banner['active'] && $banner['placement'] === $placement ) {
                $html .= $this->render_banner( $banner );
            }
        }

        if ( $html ) {
            echo '<div class="plaguedr-banner-zone plaguedr-banner-zone-' . esc_attr( $placement ) . '">' . $html . '</div>';
            $this->output_banner_styles();
        }
    }

    private function render_banner( $banner ) {
        $url = $banner['url'];
        if ( ! empty( $banner['affiliate'] ) ) {
            $programs = get_option( 'plaguedr_affiliate_definitions', array() );
            if ( ! empty( $programs[ $banner['affiliate'] ] ) && $programs[ $banner['affiliate'] ]['active'] ) {
                $url = $this->build_affiliate_url( $programs[ $banner['affiliate'] ] );
            }
        }

        $html = '<div class="plaguedr-banner-card">';
        $html .= '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">';
        $html .= '<img src="' . esc_url( $banner['image'] ) . '" alt="' . esc_attr( $banner['title'] ?: 'Banner' ) . '" loading="lazy" />';
        $html .= '</a>';
        if ( ! empty( $banner['caption'] ) ) {
            $html .= '<div class="plaguedr-banner-caption">' . esc_html( $banner['caption'] ) . '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    private function output_banner_styles() {
        static $printed = false;
        if ( $printed ) {
            return;
        }
        $printed = true;

        echo '<style>' .
            '.plaguedr-banner-zone{margin:16px auto;max-width:1200px;}' .
            '.plaguedr-banner-zone-header,.plaguedr-banner-zone-footer{padding:8px 0;}' .
            '.plaguedr-banner-card{border:1px solid rgba(255,255,255,0.08);background:#0d0d0d;padding:8px;border-radius:10px;text-align:center;}' .
            '.plaguedr-banner-card img{max-width:100%;height:auto;border-radius:8px;display:block;margin:0 auto;}' .
            '.plaguedr-banner-caption{margin-top:8px;color:#d4d4d4;font-size:0.95rem;}' .
            '.plaguedr-affiliate-link{display:inline-block;padding:10px 18px;border:1px solid #5c9dff;border-radius:6px;color:#fff;background:#1d3a5f;text-decoration:none;}' .
        '</style>';
    }

    private function build_affiliate_url( $program ) {
        if ( empty( $program['base_url'] ) ) {
            return '';
        }

        $url = $program['base_url'];
        $separator = strpos( $url, '?' ) === false ? '?' : '&';
        return esc_url_raw( $url . $separator . rawurlencode( $program['query_key'] ) . '=' . rawurlencode( $program['query_value'] ) );
    }
}

function plaguedr_banner_affiliate_init() {
    return PlagueDr_Banner_Affiliate::instance();
}
add_action( 'plugins_loaded', 'plaguedr_banner_affiliate_init' );
