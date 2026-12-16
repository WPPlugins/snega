<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Snega_Admin {

    public static function init() {

        // SNEGA WORDPRESS PRIVACY V2.
        add_action(
            'admin_init',
            array( __CLASS__, 'register_privacy_content' )
        );


        add_action(
            'admin_post_snega_check_domain',
            array( __CLASS__, 'check_domain' )
        );

        add_action(
            'admin_menu',
            array( __CLASS__, 'register_menu' )
        );

        add_action(
            'admin_init',
            array( __CLASS__, 'register_settings' )
        );

        add_filter(
            'plugin_action_links_' .
            plugin_basename( SNEGA_PLUGIN_FILE ),
            array( __CLASS__, 'plugin_action_links' )
        );
    }


    public static function register_privacy_content() {

        if ( ! function_exists(
            'wp_add_privacy_policy_content'
        ) ) {
            return;
        }

        $content = '<p>' . esc_html__(
            'This website uses the SNEGA AI website translation service when enabled by the website administrator.',
            'snega'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'The service loads a translation script from the SNEGA content delivery network. When translation is requested, eligible website text, language selections and technical connection information may be processed by SNEGA servers.',
            'snega'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'The service may use browser storage to remember language preferences and translation-related information. Network requests may expose the visitor IP address to the service provider.',
            'snega'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'When the website administrator manually checks domain authorization, the website domain is sent to SNEGA.',
            'snega'
        ) . '</p>';

        $content .= '<p>' . sprintf(
            '<a href="%s">%s</a> | <a href="%s">%s</a>',
            esc_url(
                'https://www.snega.org/privacy-notice'
            ),
            esc_html__( 'SNEGA Privacy Notice', 'snega' ),
            esc_url(
                'https://www.snega.org/terms-of-service'
            ),
            esc_html__( 'SNEGA Terms of Service', 'snega' )
        ) . '</p>';

        wp_add_privacy_policy_content(
            'SNEGA',
            wp_kses_post( $content )
        );
    }

    public static function register_menu() {
        add_menu_page(
            __( 'SNEGA', 'snega' ),
            __( 'SNEGA', 'snega' ),
            'manage_options',
            'snega',
            array( __CLASS__, 'render_page' ),
            'dashicons-translation',
            80
        );
    }

    public static function register_settings() {
        register_setting(
            'snega_settings',
            'snega_settings',
            array(
                'type'              => 'array',
                'sanitize_callback' => array(
                    __CLASS__,
                    'sanitize_settings'
                ),
                'default' => array(
                    'enabled' => 0,
                    'consent' => 0,
                ),
            )
        );
    }

    public static function sanitize_settings( $input ) {
        $input = is_array( $input ) ? $input : array();

        // SNEGA WORDPRESS SECURITY V1.
        $consent = in_array(
            $input['consent'] ?? 0,
            array( 1, '1' ),
            true
        ) ? 1 : 0;

        $enabled = in_array(
            $input['enabled'] ?? 0,
            array( 1, '1' ),
            true
        ) ? 1 : 0;

        if ( ! $consent ) {
            delete_option( 'snega_domain_status' );
        }

        if ( $enabled && ! $consent ) {
            $enabled = 0;

            add_settings_error(
                'snega_settings',
                'snega_consent_required',
                __(
                    'Consent is required to enable translation.',
                    'snega'
                ),
                'error'
            );
        }

        return array(
            'enabled' => $enabled,
            'consent' => $consent,
        );
    }

    public static function plugin_action_links( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url(
                admin_url( 'admin.php?page=snega' )
            ),
            esc_html__( 'Settings', 'snega' )
        );

        array_unshift( $links, $settings_link );

        return $links;
    }


    public static function check_domain() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die(
                esc_html__(
                    'Permission denied.',
                    'snega'
                )
            );
        }

        if (
            ! isset( $_SERVER['REQUEST_METHOD'] ) ||
            'POST' !== $_SERVER['REQUEST_METHOD']
        ) {
            wp_die(
                esc_html__(
                    'Invalid request method.',
                    'snega'
                ),
                '',
                array( 'response' => 405 )
            );
        }

        check_admin_referer( 'snega_check_domain' );

        $settings = get_option(
            'snega_settings',
            array()
        );

        if (
            ! is_array( $settings ) ||
            ! in_array(
                $settings['consent'] ?? 0,
                array( 1, '1' ),
                true
            )
        ) {
            wp_safe_redirect(
                admin_url( 'admin.php?page=snega' )
            );
            exit;
        }

        $domain = wp_parse_url(
            home_url(),
            PHP_URL_HOST
        );

        $status = 'unavailable';

        if ( is_string( $domain ) && '' !== $domain ) {

            $response = wp_safe_remote_post(
                'https://www.snega.org/api/wordpress/domain-status',
                array(
                    'timeout' => 8,
                    'redirection' => 0,
                    'sslverify' => true,
                    'limit_response_size' => 4096,
                    'headers' => array(
                        'Content-Type' => 'application/json',
                    ),
                    'body' => wp_json_encode(
                        array(
                            'domain' => $domain,
                        )
                    ),
                )
            );

            if ( ! is_wp_error( $response ) ) {

                $http_status =
                    wp_remote_retrieve_response_code(
                        $response
                    );

                if ( 200 === $http_status ) {

                    $data = json_decode(
                        wp_remote_retrieve_body(
                            $response
                        ),
                        true
                    );

                    if (
                        is_array( $data ) &&
                        count( $data ) === 1 &&
                        isset( $data['authorized'] ) &&
                        is_bool( $data['authorized'] )
                    ) {
                        $status = $data['authorized']
                            ? 'authorized'
                            : 'unauthorized';
                    }

                } elseif ( 429 === $http_status ) {

                    $status = 'rate_limited';

                } elseif ( 400 === $http_status ) {

                    $status = 'invalid';

                }
            }
        }

        update_option(
            'snega_domain_status',
            array(
                'domain' => $domain,
                'status' => $status,
                'checked_at' => time(),
            ),
            false
        );

        wp_safe_redirect(
            admin_url( 'admin.php?page=snega' )
        );

        exit;
    }

    public static function render_page() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die(
                esc_html__(
                    'You do not have permission to access this page.',
                    'snega'
                )
            );
        }

        $domain = wp_parse_url(
            home_url(),
            PHP_URL_HOST
        );

        $authorization = get_option(
            'snega_domain_status',
            array()
        );

        if (
            ! is_array( $authorization ) ||
            ( $authorization['domain'] ?? '' ) !== $domain
        ) {
            $authorization = array();
        }

        $authorization_labels = array(
            'authorized' => __( 'Authorized', 'snega' ),
            'unauthorized' => __( 'Not authorized', 'snega' ),
            'unavailable' => __( 'Service unavailable', 'snega' ),
            'rate_limited' => __( 'Too many requests. Try again later.', 'snega' ),
            'invalid' => __( 'Invalid domain', 'snega' ),
        );

        $settings = wp_parse_args(
            get_option( 'snega_settings', array() ),
            array(
                'enabled' => 0,
                'consent' => 0,
            )
        );

        ?>
        <div class="wrap">

            <h1>SNEGA</h1>

            <p class="description">
                <?php esc_html_e(
                    'AI Website Translation',
                    'snega'
                ); ?>
            </p>

            <?php settings_errors(); ?>

            <div class="card">

                <h2>
                    <?php esc_html_e(
                        'Integration status',
                        'snega'
                    ); ?>
                </h2>

                <table class="widefat striped">
                    <tbody>

                        <tr>
                            <th scope="row">
                                <?php esc_html_e(
                                    'Plugin status',
                                    'snega'
                                ); ?>
                            </th>
                            <td>
                                <?php esc_html_e(
                                    'Active',
                                    'snega'
                                ); ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <?php esc_html_e(
                                    'Website domain',
                                    'snega'
                                ); ?>
                            </th>
                            <td>
                                <?php echo esc_html(
                                    $domain ?: ''
                                ); ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <?php esc_html_e(
                                    'Domain authorization',
                                    'snega'
                                ); ?>
                            </th>
                            <td>
                                <?php echo esc_html(
                                    ! empty( $settings['consent'] )
                                    ? (
                                        $authorization_labels[
                                            is_string(
                            $authorization['status'] ?? null
                        )
                            ? $authorization['status']
                            : ''
                                        ] ?? __( 'Not verified', 'snega' )
                                    )
                                    : __( 'Not verified', 'snega' )
                                ); ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <?php esc_html_e(
                                    'AI Translation',
                                    'snega'
                                ); ?>
                            </th>
                            <td>
                                <?php echo $settings['enabled']
                                    ? esc_html__(
                                        'Enabled',
                                        'snega'
                                    )
                                    : esc_html__(
                                        'Disabled',
                                        'snega'
                                    ); ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <?php esc_html_e(
                                    'Plugin version',
                                    'snega'
                                ); ?>
                            </th>
                            <td>
                                <?php echo esc_html(
                                    SNEGA_VERSION
                                ); ?>
                            </td>
                        </tr>

                    </tbody>
                </table>

                <?php if ( ! empty( $settings['consent'] ) ) : ?>

                    <?php if ( ! empty( $authorization['checked_at'] ) ) : ?>

                        <p class="description">
                            <?php esc_html_e(
                                'Last checked:',
                                'snega'
                            ); ?>
                            <?php echo esc_html(
                                wp_date(
                                    get_option( 'date_format' ) .
                                    ' ' .
                                    get_option( 'time_format' ),
                                    (int) $authorization['checked_at']
                                )
                            ); ?>
                        </p>

                    <?php endif; ?>

                    <form method="post"
                          action="<?php echo esc_url(
                              admin_url( 'admin-post.php' )
                          ); ?>">

                        <input type="hidden"
                               name="action"
                               value="snega_check_domain">

                        <?php wp_nonce_field(
                            'snega_check_domain'
                        ); ?>

                        <?php submit_button(
                            __( 'Check domain authorization', 'snega' ),
                            'secondary',
                            'submit',
                            false
                        ); ?>

                    </form>

                <?php else : ?>

                    <p class="description">
                        <?php esc_html_e(
                            'Enable consent to check domain authorization.',
                            'snega'
                        ); ?>
                    </p>

                <?php endif; ?>

                <p class="description">
                    <?php esc_html_e(
                        'Checking authorization sends your website domain to SNEGA. Domain authorization is managed by SNEGA.',
                        'snega'
                    ); ?>
                </p>

            </div>

            <div class="card">

                <h2>
                    <?php esc_html_e(
                        'Translation settings',
                        'snega'
                    ); ?>
                </h2>

                <form method="post" action="options.php">

                    <?php settings_fields(
                        'snega_settings'
                    ); ?>

                    <p>
                        <label>
                            <input
                                type="checkbox"
                                name="snega_settings[enabled]"
                                value="1"
                                <?php checked(
                                    1,
                                    $settings['enabled']
                                ); ?>
                            >
                            <?php esc_html_e(
                                'Enable website translation',
                                'snega'
                            ); ?>
                        </label>
                    </p>

                    <p>
                        <label>
                            <input
                                type="checkbox"
                                name="snega_settings[consent]"
                                value="1"
                                <?php checked(
                                    1,
                                    $settings['consent']
                                ); ?>
                            >
                            <?php esc_html_e(
                                'I agree to use the external SNEGA translation service.',
                                'snega'
                            ); ?>
                        </label>
                    </p>

                    <p class="description">
                        <?php esc_html_e(
                            'When connected, SNEGA processes eligible website text and language selections on its external servers to provide translations. An authorized domain is required.',
                            'snega'
                        ); ?>
                    </p>

                    <p class="description">

                        <a href="<?php echo esc_url(
                            'https://www.snega.org/privacy-notice'
                        ); ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            <?php esc_html_e(
                                'Privacy Notice',
                                'snega'
                            ); ?>
                        </a>

                        |

                        <a href="<?php echo esc_url(
                            'https://www.snega.org/terms-of-service'
                        ); ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            <?php esc_html_e(
                                'Terms of Service',
                                'snega'
                            ); ?>
                        </a>

                    </p>

                    <?php submit_button(
                        __( 'Save settings', 'snega' )
                    ); ?>

                </form>

            </div>

            
            <!-- SNEGA CLIENT PANEL INTEGRATION V1 -->

            <div class="card">

                <h2><?php esc_html_e(
                    'SNEGA Client Panel',
                    'snega'
                ); ?></h2>

                <p>
                    <?php esc_html_e(
                        'Manage your domains, translations, subscriptions and translation analytics.',
                        'snega'
                    ); ?>
                </p>

                <p>
                    <a class="button button-primary"
                       href="https://www.snega.org/login"
                       target="_blank"
                       rel="noopener noreferrer">
                        <?php esc_html_e(
                            'Open Client Panel',
                            'snega'
                        ); ?>
                    </a>
                </p>

                <hr>

                <h2><?php esc_html_e(
                    'Visual Editor',
                    'snega'
                ); ?></h2>

                <p>
                    <?php esc_html_e(
                        'Edit automatic translations directly on your website using the SNEGA Visual Editor.',
                        'snega'
                    ); ?>
                </p>

                <p>
                    <a class="button button-secondary"
                       href="https://www.snega.org/login"
                       target="_blank"
                       rel="noopener noreferrer">
                        <?php esc_html_e(
                            'Access Visual Editor',
                            'snega'
                        ); ?>
                    </a>
                </p>

                <p class="description">
                    <?php esc_html_e(
                        'Sign in to your SNEGA Client Panel and select your authorized domain to launch the Visual Editor.',
                        'snega'
                    ); ?>
                </p>

                <p class="description">
                    <?php esc_html_e(
                        'A SNEGA account and an authorized domain are required.',
                        'snega'
                    ); ?>
                </p>

            </div>

            <div class="card">

                <h2>
                    <?php esc_html_e(
                        'SNEGA Website',
                        'snega'
                    ); ?>
                </h2>

                <p>
                    <?php esc_html_e(
                        'Learn more about SNEGA AI website translation services.',
                        'snega'
                    ); ?>
                </p>

                <a
                    class="button button-primary"
                    href="<?php echo esc_url(
                        'https://www.snega.org/'
                    ); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <?php esc_html_e(
                        'Visit SNEGA',
                        'snega'
                    ); ?>
                </a>

            </div>

        </div>
        <?php
    }
}
