<?php
/**
 * Custom endpoints file
 */

/**
 * Class Disciple_Tools_Users_Endpoints
 */
class Disciple_Tools_Admin_Settings_Endpoints {

    private $context = 'dt-admin-settings';
    private $namespace;


    /**
     * Disciple_Tools_Users_Endpoints constructor.
     */
    public function __construct() {
        $this->namespace = $this->context;
        add_action( 'rest_api_init', [ $this, 'add_api_routes' ] );
    }

    /**
     * Setup for API routes
     */
    public function add_api_routes() {
        register_rest_route(
            $this->namespace, '/plugin-install', [
                'methods'  => 'POST',
                'callback' => [ $this, 'plugin_install' ],
                'permission_callback' => [ $this, 'plugin_install_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/plugin-delete', [
                'methods'  => 'POST',
                'callback' => [ $this, 'plugin_delete' ],
                'permission_callback' => [ $this, 'plugin_install_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/plugin-activate', [
                'methods'  => 'POST',
                'callback' => [ $this, 'plugin_activate' ],
                'permission_callback' => [ $this, 'plugin_activate_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/plugin-deactivate', [
                'methods'  => 'POST',
                'callback' => [ $this, 'plugin_deactivate' ],
                'permission_callback' => [ $this, 'plugin_activate_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/get-post-fields', [
                'methods' => 'POST',
                'callback' => [ $this, 'get_post_fields' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/create-new-post-type', [
                'methods' => 'POST',
                'callback' => [ $this, 'create_new_post_type' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/update-post-type', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_post_type' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/delete-post-type', [
                'methods' => 'POST',
                'callback' => [ $this, 'delete_post_type' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/update-roles', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_roles' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/create-new-tile', [
                'methods' => 'POST',
                'callback' => [ $this, 'create_new_tile' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/get-tile', [
                'methods' => 'POST',
                'callback' => [ $this, 'get_tile' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/edit-tile', [
                'methods' => 'POST',
                'callback' => [ $this, 'edit_tile' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/delete-tile', [
                'methods' => 'POST',
                'callback' => [ $this, 'delete_tile' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/edit-translations', [
                'methods' => 'POST',
                'callback' => [ $this, 'edit_translations' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/new-field', [
                'methods' => 'POST',
                'callback' => [ $this, 'new_field' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/edit-field', [
                'methods' => 'POST',
                'callback' => [ $this, 'edit_field' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
                ]
        );

        register_rest_route(
            $this->namespace, '/field', [
                'methods' => 'DELETE',
                'callback' => [ $this, 'delete_field' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/new-field-option', [
                'methods' => 'POST',
                'callback' => [ $this, 'new_field_option' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/edit-field-option', [
                'methods' => 'POST',
                'callback' => [ $this, 'edit_field_option' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/field-option', [
                'methods' => 'DELETE',
                'callback' => [ $this, 'delete_field_option' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/update-tiles-and-fields-order', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_tiles_and_fields_order' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/update-field-options-order', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_field_options_order' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/remove-custom-field-name', [
                'methods' => 'POST',
                'callback' => [ $this, 'remove_custom_field_name' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/remove-custom-field-option-label', [
                'methods' => 'POST',
                'callback' => [ $this, 'remove_custom_field_option_label' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/languages', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_languages' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );
        register_rest_route(
            $this->namespace, '/modules-update', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_modules' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );
        register_rest_route(
            $this->namespace, '/update-dt-options', [
                'methods' => 'POST',
                'callback' => [ $this, 'update_dt_options' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );

        register_rest_route(
            $this->namespace, '/validate_storage_connection', [
                'methods' => 'POST',
                'callback' => [ $this, 'validate_storage_connection' ],
                'permission_callback' => [ $this, 'default_permission_check' ],
            ]
        );
    }

    public function update_dt_options( WP_REST_REQUEST $request ){
        $params = $request->get_params();
        $updated = false;
        // Options such as dt_custom_roles grant capabilities, so only the ones the setup wizard saves are accepted.
        $allowed_options = apply_filters( 'dt_setup_wizard_allowed_options', [
            'dt_mapbox_api_key',
            'dt_google_map_key',
            'dt_setup_wizard_completed',
        ] );
        foreach ( $params as $option_key => $option_value ){
            if ( !in_array( $option_key, $allowed_options, true ) ){
                continue;
            }
            update_option( $option_key, $option_value );
            $updated = true;
        }
        return $updated;
    }

    public function update_modules( WP_REST_REQUEST $request ) {
        $modules_option_name = 'dt_post_type_modules';
        $modules_to_update = $request->get_param( 'modules' );
        $modules_to_update = dt_recursive_sanitize_array( $modules_to_update );

        $modules = get_option( $modules_option_name );

        foreach ( $modules_to_update as $key => $enabled ){
            if ( !isset( $modules[$key] ) ){
                $modules[$key] = [];
            }
            $modules[$key]['enabled'] = !empty( $enabled );
        }

        update_option( $modules_option_name, $modules );
        return true;
    }

    public function update_languages( WP_REST_REQUEST $request ) {
        $params = $request->get_params();
        $languages = dt_get_option( 'dt_working_languages' );

        $langs = dt_get_available_languages();
        foreach ( $languages as $language_key => $language_options ){

            if ( isset( $params[$language_key]['label'] ) ){
                $label = sanitize_text_field( wp_unslash( $params[$language_key]['label'] ) );
                if ( ( $language_options['label'] ?? '' ) != $label ){
                    $languages[$language_key]['label'] = $label;
                }
            }
            if ( isset( $params[$language_key]['iso_639-3'] ) ){
                $code = sanitize_text_field( wp_unslash( $params[$language_key]['iso_639-3'] ) );
                if ( ( $language_options['iso_639-3'] ?? '' ) != $code ) {
                    $languages[$language_key]['iso_639-3'] = $code;
                }
            }
            if ( isset( $params[$language_key]['enabled'] ) ){
                $enabled = sanitize_text_field( wp_unslash( $params[$language_key]['enabled'] ) );
                if ( ( $language_options['enabled'] ?? '' ) != $enabled ) {
                    $languages[$language_key]['enabled'] = !empty( $enabled );
                }
            }
            if ( isset( $params[$language_key]['translations'] ) ) {
                foreach ( $langs as $lang => $val ){
                    $langcode = $val['language'];
                    if ( isset( $params[$language_key]['translations'][$langcode] ) ) {
                        $translated_label = sanitize_text_field( wp_unslash( $params[$language_key]['translations'][$langcode] ) );
                        if ( ( empty( $translated_label ) && !empty( $languages[$language_key]['translations'][$langcode] ) ) || !empty( $translated_label ) ){
                            $languages[$language_key]['translations'][$langcode] = $translated_label;
                        }
                    }
                }
            }
            $languages[$language_key]['deleted'] = empty( $params[$language_key]['enabled'] );
        }

        update_option( 'dt_working_languages', $languages, false );
        return true;
    }

    public static function get_post_fields() {
        $output = [];
        $post_types = DT_Posts::get_post_types();

        foreach ( $post_types as $post_type ) {
            $post_label = DT_Posts::get_label_for_post_type( $post_type );
            $output[] = [
                'label' => $post_label,
                'post_type' => $post_type,
                'post_tile' => null,
                'post_setting' => null,
            ];
            $no_tile_elements = [];

            $post_tiles = DT_Posts::get_post_tiles( $post_type );
            foreach ( $post_tiles as $tile_key => $tile_value ) {
                $output[] = [
                    'label' => $post_label . ' > ' . $tile_value['label'],
                    'post_type' => $post_type,
                    'post_tile' => $tile_key,
                    'post_setting' => null,
                ];

                $post_settings = DT_Posts::get_post_settings( $post_type, false );

                foreach ( $post_settings['fields'] as $setting_key => $setting_value ) {
                    if ( isset( $setting_value['tile'] ) && $setting_value['tile'] === $tile_key ) {
                        $output[] = [
                            'label' => $post_label . ' > ' . $tile_value['label'] . ' > ' . $setting_value['name'],
                            'post_type' => $post_type,
                            'post_tile' => $tile_key,
                            'post_setting' => $setting_key,
                        ];
                    }
                    if ( !isset( $setting_value['tile'] ) || $setting_value['tile'] === 'no_tile' ) {
                        if ( in_array( $post_label . ' > ' . $setting_value['name'], $no_tile_elements ) ) {
                            continue;
                        }
                        $setting_value['label'] = '(No Tile)';
                            $output[] = [
                                'label' => $post_label . ' > ' . $setting_value['label'] . ' > ' . $setting_value['name'],
                                'post_type' => $post_type,
                                'post_tile' => 'no-tile-hidden',
                                'post_setting' => $setting_key,
                            ];
                            $no_tile_elements[] = $post_label . ' > ' . $setting_value['name'];
                    }
                }
            }
        }
        return $output;
    }

    public static function create_new_post_type( WP_REST_Request $request ){
        $params = self::sanitize_display_text( $request->get_params(), [ 'single', 'plural' ] );
        $response = [];
        if ( isset( $params['key'], $params['single'], $params['plural'] ) ){
            $key = dt_create_field_key( $params['key'] );
            $single = $params['single'];
            $plural = $params['plural'];

            // Validate specified posy type key.
            if ( strlen( $key ) > 20 ) {
                return [
                    'success' => false,
                    'msg' => 'Unable to create '. $key .' record type. Specified key character count greater than 20.'
                ];
            }

            // Create new post type.
            $custom_post_types = get_option( 'dt_custom_post_types', [] );
            if ( !isset( $custom_post_types[$key] ) && !in_array( $key, DT_Posts::get_post_types() ) ){
                $custom_post_types[$key] = [
                    'label_singular' => $single,
                    'label_plural' => $plural,
                    'hidden' => false,
                    'is_custom' => true
                ];

                update_option( 'dt_custom_post_types', $custom_post_types );

                // Return successful response.
                $response = [
                    'success' => true,
                    'post_type' => $key,
                    'post_type_label' => $plural
                ];
            } else {
                $response = [
                    'success' => false,
                    'msg' => 'Unable to create '. $key .' record type; which already exists.'
                ];
            }
        } else {
            $response = [
                'success' => false,
                'msg' => 'Unable to create record type; due to missing parameters.'
            ];
        }

        return $response;
    }

    public static function update_post_type( WP_REST_Request $request ){
        $params = self::sanitize_display_text( $request->get_params(), [ 'single', 'plural' ] );
        if ( !isset( $params['post_type'] ) ){
            return new WP_Error( __FUNCTION__, 'Missing post type', [ 'status' => 400 ] );
        }
        $post_type = $params['post_type'];
        // Fetch existing post type settings and update.
        $custom_post_types = get_option( 'dt_custom_post_types', [] );

        $post_type_settings = !empty( $custom_post_types[$post_type] ) ? $custom_post_types[$post_type] : [];
        $is_custom = $post_type_settings['is_custom'] ?? false;

        //set labels
        $post_type_settings['label_singular'] = $params['single'];
        if ( empty( $params['single'] ) && isset( $post_type_settings['label_singular'] ) ){
            unset( $post_type_settings['label_singular'] );
        }
        $post_type_settings['label_plural'] = $params['plural'];
        if ( empty( $params['plural'] ) && isset( $post_type_settings['label_plural'] ) ){
            unset( $post_type_settings['label_plural'] );
        }
        if ( $is_custom && ( empty( $params['single'] ) || empty( $params['plural'] ) ) ){
            return new WP_Error( __FUNCTION__, 'Missing record type labels', [ 'status' => 400 ] );
        }

        //set label translations
        foreach ( [
            'single_translations' => 'label_singular_translations',
            'plural_translations' => 'label_plural_translations',
        ] as $param_key => $settings_key ){
            if ( !isset( $params[$param_key] ) ){
                continue;
            }
            $translations = self::sanitize_label_translations( $params[$param_key] );
            if ( empty( $translations ) ){
                unset( $post_type_settings[$settings_key] );
            } else {
                $post_type_settings[$settings_key] = $translations;
            }
        }

        //set hidden
        $post_type_settings['hidden'] = empty( $params['displayed'] );

        $custom_post_types[$post_type] = $post_type_settings;

        update_option( 'dt_custom_post_types', $custom_post_types );

        return [
            'updated' => true,
        ];
    }

    /**
     * Sanitize a map of locale => record type label, discarding empty entries and
     * any locale which is not available on this instance.
     *
     * @param array $translations
     *
     * @return array
     */
    private static function sanitize_label_translations( $translations ){
        if ( !is_array( $translations ) ){
            return [];
        }
        $available_languages = dt_get_available_languages( true );
        $sanitized = [];
        foreach ( $translations as $locale => $label ){
            $locale = sanitize_text_field( wp_unslash( $locale ) );
            $label = trim( sanitize_text_field( wp_unslash( $label ) ) );
            if ( $label === '' || !isset( $available_languages[$locale] ) ){
                continue;
            }
            $sanitized[$locale] = $label;
        }
        return $sanitized;
    }

    public static function delete_post_type( WP_REST_Request $request ){
        $params = $request->get_params();
        $deleted = false;
        $deleted_msg = '';
        if ( isset( $params['key'] ) ){
            $post_type = $params['key'];

            // Ensure current user has the ability to delete post type;
            if ( !current_user_can( 'delete_any_' . $post_type ) ){
                return [
                    'deleted' => false,
                    'msg' => 'Current user unable to delete '. $post_type .' record type.'
                ];
            }

            // Only process custom post types.
            $custom_post_types = get_option( 'dt_custom_post_types', [] );
            if ( isset( $custom_post_types[$post_type] ) ){

                // Remove custom post type.
                unset( $custom_post_types[$post_type] );
                update_option( 'dt_custom_post_types', $custom_post_types );

                // Remove field settings.
                $field_customizations = dt_get_option( 'dt_field_customizations' );
                if ( isset( $field_customizations[$post_type] ) ){
                    unset( $field_customizations[$post_type] );

                    update_option( 'dt_field_customizations', $field_customizations );
                    wp_cache_delete( $post_type . '_field_settings' );
                }

                // If specified, proceed with deletion of all associated records.
                if ( isset( $params['delete_all_records'] ) && $params['delete_all_records'] ){
                    global $wpdb;
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->dt_notifications WHERE post_id IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->dt_share WHERE post_id IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE p, pm FROM $wpdb->p2p p LEFT JOIN $wpdb->p2pmeta pm ON pm.p2p_id = p.p2p_id WHERE ( p.p2p_to IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s ) OR p.p2p_from IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s ) )", $post_type, $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE post_id IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE c, cm FROM $wpdb->comments c LEFT JOIN $wpdb->commentmeta cm ON cm.comment_id = c.comment_ID WHERE c.comment_post_ID IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->dt_activity_log WHERE object_id IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->dt_post_user_meta WHERE post_id IN ( SELECT ID FROM $wpdb->posts WHERE post_type = %s )", $post_type ) );
                    $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->posts WHERE post_type = %s", $post_type ) );
                }

                $deleted = true;
                $deleted_msg = 'Deleted post type ' . $post_type;
            } else {
                $deleted_msg = $post_type . ' does not appear to be a custom record type.';
            }
        } else {
            $deleted_msg = 'Unable to delete record type; due to missing parameters.';
        }

        return [
            'deleted' => $deleted,
            'msg' => $deleted_msg
        ];
    }

    public static function update_roles( WP_REST_Request $request ){
        $params = $request->get_params();
        $updated = false;

        if ( isset( $params['roles'] ) && current_user_can( 'edit_roles' ) ){
            $roles = $params['roles'];
            $changes = $params['changes'] ?? [];

            // Fetch existing roles and permissions.
            $existing_roles_permissions = Disciple_Tools_Roles::get_dt_roles_and_permissions();

            // Fetch existing custom roles.
            $existing_custom_roles = get_option( 'dt_custom_roles', [] );

            // Proceed with storing updates, accordingly overwriting existing roles.
            foreach ( $roles as $role => $capabilities ){

                // Skip administrator roles, whilst not currently an administrator.
                if ( $role == 'administrator' && !dt_is_administrator() ){
                    continue;
                }

                // Only focus on actual role changes.
                if ( !isset( $changes[ $role ] ) ) {
                    continue;
                }

                // Sync updated custom role with existing settings.
                $updated_custom_role = [];
                $existing_role = $existing_roles_permissions[$role] ?? [];
                $updated_custom_role['label'] = isset( $existing_roles_permissions[$role] ) ? ( $existing_role['label'] ?? '' ) : $role;
                $updated_custom_role['description'] = isset( $existing_roles_permissions[$role] ) ? ( $existing_role['description'] ?? '' ) : '';
                $updated_custom_role['slug'] = $role;

                if ( isset( $existing_role['is_editable'] ) ) {
                    $updated_custom_role['is_editable'] = $existing_role['is_editable'];
                }

                if ( isset( $existing_role['custom'] ) ) {
                    $updated_custom_role['custom'] = $existing_role['custom'];
                }

                // Identify capabilities selection states.
                $updated_capabilities = ( isset( $existing_custom_roles[$role]['capabilities'] ) && is_array( $existing_custom_roles[$role]['capabilities'] ) ) ? $existing_custom_roles[$role]['capabilities'] : [];
                foreach ( $capabilities ?? [] as $capability ){
                    $updated_capabilities[$capability['key']] = $capability['enabled'];
                }

                // Capture capability updates.
                $updated_custom_role['capabilities'] = $updated_capabilities;

                // Save updates to custom roles option.
                $existing_custom_roles[$role] = $updated_custom_role;
            }

            // Persist updated custom roles.
            update_option( 'dt_custom_roles', $existing_custom_roles );

            $updated = true;
        }

        return [
            'updated' => $updated
        ];
    }

    public static function create_new_tile( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        if ( isset( $post_submission['new_tile_name'], $post_submission['post_type'] ) ) {
            $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
            $new_tile_name = sanitize_text_field( wp_unslash( $post_submission['new_tile_name'] ) );
            $tile_key = dt_create_field_key( $new_tile_name );
            $tile_options = dt_get_option( 'dt_custom_tiles' );
            $post_tiles = DT_Posts::get_post_tiles( $post_type );

            if ( in_array( $tile_key, array_keys( $post_tiles ) ) ) {
                return new WP_Error( __FUNCTION__, 'Tile already exists', [ 'status' => 400 ] );
            }

            if ( !isset( $tile_options[$post_type] ) ) {
                $tile_options[$post_type] = [];
            }

            $tile_options[$post_type][$tile_key] = [ 'label' => $new_tile_name ];

            $new_tile_description = null;
            if ( isset( $post_submission['new_tile_description'] ) ) {
                $new_tile_description = sanitize_text_field( wp_unslash( $post_submission['new_tile_description'] ) );
                $tile_options[$post_type][$tile_key]['description'] = $new_tile_description;
            }

            update_option( 'dt_custom_tiles', $tile_options );
            $created_tile = [
                'post_type' => $post_type,
                'key' => $tile_key,
                'label' => $new_tile_name,
                'description' => $new_tile_description,
            ];
            return $created_tile;
        }
        return false;
    }

    public static function get_tile( WP_REST_Request $request ) {
        $params = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $params['post_type'] ) );
        $tile_key = sanitize_text_field( wp_unslash( $params['tile_key'] ) );
        $tile_options = DT_Posts::get_post_tiles( $post_type, false, false );
        return $tile_options[$tile_key];
    }

    public static function edit_tile( WP_REST_Request $request ) {
        $post_submission = self::sanitize_display_text( $request->get_params(), [ 'tile_label', 'tile_description' ] );

        $post_type = $post_submission['post_type'];
        $tile_options = dt_get_option( 'dt_custom_tiles' );
        $tile_key = $post_submission['tile_key'];

        if ( !isset( $tile_options[$post_type][$tile_key] ) ) {
            $tile_options[$post_type][$tile_key] = [];
        }

        $custom_tile = $tile_options[$post_type][$tile_key];

        if ( isset( $post_submission['tile_label'] ) && $post_submission['tile_label'] != ( $custom_tile['label'] ?? $tile_key ) ) {
            $custom_tile['label'] = $post_submission['tile_label'];
        }

        if ( isset( $post_submission['tile_description'] ) && $post_submission['tile_description'] != ( $custom_tile['description'] ?? $tile_key ) ) {
            $custom_tile['description'] = $post_submission['tile_description'];
        }

        $custom_tile['hidden'] = false;
        if ( isset( $post_submission['hide_tile'] ) ) {
            if ( $post_submission['hide_tile'] ) {
                $custom_tile['hidden'] = true;
            }
        }

        if ( isset( $post_submission['restore_tile'] ) ) {
            $custom_tile['hidden'] = false;
        }

        if ( isset( $post_submission['tile_description'] ) && $post_submission['tile_description'] != ( $custom_tile['description'] ?? '' ) ) {
            $custom_tile['description'] = $post_submission['tile_description'];
        }

        if ( !empty( $custom_tile ) ){
            $tile_options[$post_type][$tile_key] = $custom_tile;
        }
        update_option( 'dt_custom_tiles', $tile_options );
        return $tile_options[$post_type][$tile_key];
    }

    public static function delete_tile( WP_REST_Request $request ) {
        $params = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $params['post_type'] ) );
        $tile_key = sanitize_text_field( wp_unslash( $params['tile_key'] ) );

        if ( self::is_custom_tile( $post_type, $tile_key ) === false ) {
            $tile_options = dt_get_option( 'dt_custom_tiles' );
            unset( $tile_options[$post_type][$tile_key] );
            update_option( 'dt_custom_tiles', $tile_options );

            // Move all tile fields to No Tile
            $field_customizations = dt_get_option( 'dt_field_customizations' );
            foreach ( $field_customizations[$post_type] as  $field_key => $field_settings ) {
                if ( $field_customizations[$post_type][$field_key]['tile'] === $tile_key ) {
                    $field_customizations[$post_type][$field_key]['tile'] = 'no_tile';
                }
            }
            update_option( 'dt_field_customizations', $field_customizations );
            return true;
        }
        return false;
    }

    public static function is_custom_tile( $post_type, $tile_key ) {
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );

        foreach ( $default_fields as $fields ) {
            foreach ( $fields as $field_key => $field_value ) {
                if ( $field_key === 'tile' && $field_value === $tile_key ) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function edit_translations( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        if ( isset( $post_submission['translation_type'] ) && isset( $post_submission['post_type'] ) && isset( $post_submission['tile_key'] ) && isset( $post_submission['translations'] ) ) {
            $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
            $tile_key = sanitize_text_field( wp_unslash( $post_submission['tile_key'] ) );
            $translations = self::sanitize_translations( json_decode( $post_submission['translations'], true ) );

            $tile_options = dt_get_option( 'dt_custom_tiles' );
            $field_customizations = dt_get_option( 'dt_field_customizations' );

            switch ( $post_submission['translation_type'] ) {
                case 'tile-label':
                case 'tile-description':
                    $translated_element = $tile_options[$post_type][$tile_key];
                    break;

                case 'field-label':
                case 'field-description':
                    if ( !isset( $post_submission['field_key'] ) ) {
                        return false;
                    }
                    $field_key = $post_submission['field_key'];
                    $translated_element = $field_customizations[$post_type][$field_key];
                    break;

                case 'field-option-label':
                case 'field-option-description':
                    if ( !isset( $post_submission['field_key'] ) || !isset( $post_submission['field_option_key'] ) ) {
                        return false;
                    }
                    $field_key = $post_submission['field_key'];
                    $field_option_key = $post_submission['field_option_key'];
                    if ( !self::is_known_option_key( DT_Posts::get_post_field_settings( $post_type, false, true )[$field_key]['default'] ?? [], $field_option_key ) ) {
                        return new WP_Error( __METHOD__, 'Invalid field option key', [ 'status' => 400 ] );
                    }
                    $translated_element = $field_customizations[$post_type][$field_key]['default'][$field_option_key] ?? [];
                    break;
            }
            // Check if translation is a description
            $translations_element_key = 'translations';
            if ( strpos( $post_submission['translation_type'], 'description' ) ) {
                $translations_element_key = 'description_translations';
            }
            $translated_element[$translations_element_key] = [];

            foreach ( $translations as $lang_key => $translation_val ) {
                if ( $lang_key !== '' || !is_null( $lang_key ) ) {
                    $translated_element[$translations_element_key][$lang_key] = $translation_val;
                }
            }

            switch ( $post_submission['translation_type'] ) {
                case 'tile-label':
                case 'tile-description':
                    $tile_options[$post_type][$tile_key] = $translated_element;
                    update_option( 'dt_custom_tiles', $tile_options );
                    break;

                case 'field-label':
                case 'field-description':
                    $field_customizations[$post_type][$field_key] = $translated_element;
                    update_option( 'dt_field_customizations', $field_customizations );
                    break;

                case 'field-option-label':
                case 'field-option-description':
                    $field_customizations[$post_type][$field_key]['default'][$field_option_key] = $translated_element;
                    update_option( 'dt_field_customizations', $field_customizations );
                    break;
            }
            return $translations;
        }
        return false;
    }

    public function plugin_install( WP_REST_Request $request ) {
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        $params = $request->get_params();
        $download_url = sanitize_text_field( wp_unslash( $params['download_url'] ?? '' ) );

        // Only fetch validated, externally-routable http(s) URLs. wp_http_validate_url() rejects
        // loopback, private and link-local addresses, closing server-side request forgery.
        if ( empty( $download_url )
            || ! wp_http_validate_url( $download_url )
            || ! in_array( wp_parse_url( $download_url, PHP_URL_SCHEME ), [ 'http', 'https' ], true ) ) {
            return new WP_Error( 'invalid_download_url', 'Invalid download URL.', [ 'status' => 400 ] );
        }

        // wp_http_validate_url() does not cover link-local (e.g. 169.254.169.254 cloud metadata)
        // or all reserved ranges; reject any host that resolves into a private or reserved network.
        $resolved_ip = gethostbyname( (string) wp_parse_url( $download_url, PHP_URL_HOST ) );
        if ( filter_var( $resolved_ip, FILTER_VALIDATE_IP )
            && ! filter_var( $resolved_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            return new WP_Error( 'invalid_download_url', 'Invalid download URL.', [ 'status' => 400 ] );
        }

        set_time_limit( 0 );
        WP_Filesystem();

        // Download to a temp file through the HTTP API rather than reading the URL directly.
        $tmp_file = download_url( $download_url );
        if ( is_wp_error( $tmp_file ) ) {
            return $tmp_file;
        }

        $unzip = unzip_file( $tmp_file, realpath( get_home_path() . 'wp-content/plugins/' ) );
        unlink( $tmp_file );
        if ( is_wp_error( $unzip ) ) {
            return $unzip;
        }
        return true;
    }

    public function plugin_install_permission_check() {
        if ( !current_user_can( 'manage_dt' ) || !current_user_can( 'install_plugins' ) ) {
            return new WP_Error( 'forbidden', 'You are not allowed to do that.', array( 'status' => 403 ) );
        }
        return true;
    }
    public function plugin_activate_permission_check() {
        if ( !current_user_can( 'manage_dt' ) || !current_user_can( 'activate_plugins' ) ) {
            return new WP_Error( 'forbidden', 'You are not allowed to do that.', array( 'status' => 403 ) );
        }
        return true;
    }

    public function plugin_delete( WP_REST_Request $request ) {
        require_once( ABSPATH . 'wp-admin/includes/file.php' );
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
        $params = $request->get_params();
        $plugin_slug = sanitize_text_field( wp_unslash( $params['plugin_slug'] ) );
        $installed_plugins = get_plugins();
        foreach ( $installed_plugins as $index => $plugin ) {
            if ( $plugin['TextDomain'] === $plugin_slug ) {
                delete_plugins( [ $index ] );
                return true;
            }
        }
        return false;
    }

    private static function sanitize_display_text( array $params, array $keys ): array {
        if ( current_user_can( 'unfiltered_html' ) ){
            return $params;
        }
        foreach ( $keys as $key ){
            if ( !isset( $params[$key] ) ){
                continue;
            }
            $value = is_scalar( $params[$key] ) ? (string) $params[$key] : '';
            // Icons are URLs or class names, which sanitize_text_field() would change.
            $params[$key] = strpos( $key, 'icon' ) !== false ? trim( preg_replace( '/["\'<>`\r\n\t]/', '', $value ) ) : sanitize_text_field( $value );
        }
        return $params;
    }

    /**
     * Sanitize translations, given by locale, by the same rule as the labels they replace.
     */
    public static function sanitize_translations( $translations ): array {
        $translations = is_array( $translations ) ? $translations : [];
        return self::sanitize_display_text( $translations, array_keys( $translations ) );
    }

    /**
     * Sanitize imported tile or field settings at every level, by the same rule as settings saved one at a time.
     */
    public static function sanitize_imported_settings( $settings ) {
        if ( current_user_can( 'unfiltered_html' ) || !is_array( $settings ) ){
            return $settings;
        }
        $clean = [];
        foreach ( $settings as $key => $value ){
            if ( preg_match( '/["\'`]|<[a-z\/!]/i', (string) $key ) ){
                continue;
            }
            if ( is_array( $value ) ){
                $clean[$key] = self::sanitize_imported_settings( $value );
            } else {
                $clean[$key] = is_string( $value ) ? self::sanitize_display_text( [ $key => $value ], [ $key ] )[$key] : $value;
            }
        }
        return $clean;
    }

    /**
     * An option, field or tile that already exists, or a key that is safe to add. Some built-in keys, such as '<19', aren't.
     */
    public static function is_known_option_key( $options, $key ): bool {
        return is_scalar( $key ) && ( ( is_array( $options ) && isset( $options[$key] ) ) || self::is_valid_option_key( $key ) );
    }

    /**
     * Option, field and tile keys are used in HTML attributes and meta values.
     */
    private static function is_valid_option_key( $key ): bool {
        return ( is_string( $key ) || is_int( $key ) ) && $key !== '' && !preg_match( '/["\'<>&`]/', (string) $key );
    }

    public static function new_field( WP_REST_Request $request ) {
        $post_submission = self::sanitize_display_text( $request->get_params(), [ 'new_field_name' ] );
        if ( isset( $post_submission['connection_field_options'] ) && is_array( $post_submission['connection_field_options'] ) ){
            $post_submission['connection_field_options'] = self::sanitize_display_text( $post_submission['connection_field_options'], [ 'reverse_connection_name', 'other_field_name' ] );
        }
        if ( isset( $post_submission['new_field_name'], $post_submission['new_field_type'], $post_submission['post_type'] ) ){
            $post_type = $post_submission['post_type'];
            $field_type = $post_submission['new_field_type'];
            $tile_key = $post_submission['tile_key'] ?? '';
            $field_key = dt_create_field_key( $post_submission['new_field_name'] );
            $custom_field_options = dt_get_option( 'dt_field_customizations' );

            if ( !$field_key ){
                return false;
            }
            if ( !is_string( $field_type ) || !isset( DT_Posts::get_field_types()[$field_type] ) ){
                return new WP_Error( __METHOD__, 'Invalid field type', [ 'status' => 400 ] );
            }

            // Handle communication channel field type prefixes.
            if ( in_array( $field_type, [ 'communication_channel' ] ) ){
                $field_key = dt_create_field_key( 'contact_' . $post_submission['new_field_name'] );
            }

            // Field privacy
            $field_private = !empty( $post_submission['new_field_private'] );

            $post_fields = DT_Posts::get_post_field_settings( $post_type, false, true );
            if ( isset( $post_fields[ $field_key ] ) ){
                return new WP_Error( __METHOD__, 'Field already exists', [ 'status' => 400 ] );
            }
            $new_field = [
                'name' => $post_submission['new_field_name'],
                'type' => $field_type,
                'default' => '',
                'tile' => $tile_key,
                'customizable' => 'all',
                'private' => $field_private
            ];
            if ( in_array( $field_type, [ 'key_select', 'multi_select', 'tags', 'link', 'location', 'location_meta' ], true ) ){
                $new_field['default'] = [];

                if ( $field_type === 'link' ) {
                    $new_field['default']['default'] = [
                        'label' => 'Default'
                    ];
                }
            }
            if ( $field_type === 'connection' ){
                $new_field = [];
                $connection_field_options = $post_submission['connection_field_options'] ?? [];
                if ( !$connection_field_options['connection_target'] ){
                    return new WP_Error( __METHOD__, 'Please select a connection target', [ 'status' => 400 ] );
                }

                $p2p_key = $post_type . '_to_' . $connection_field_options['connection_target'];
                if ( p2p_type( $p2p_key ) !== false ){
                    $p2p_key = dt_create_field_key( $p2p_key, true );
                }

                // Connection field to the same post type
                if ( $post_type === $connection_field_options['connection_target'] ){
                    //default direction to "any". If not multidirectional, then from
                    $direction = 'any';
                    if ( $connection_field_options['multidirectional'] != 1 ) {
                        $direction = 'from';
                    }
                    $custom_field_options[$post_type][$field_key] = [
                        'name'        => $post_submission['new_field_name'],
                        'type'        => 'connection',
                        'post_type' => $connection_field_options['connection_target'],
                        'p2p_direction' => $direction,
                        'p2p_key' => $p2p_key,
                        'tile'     => $tile_key,
                        'customizable' => 'all',
                    ];

                    // If not multidirectional, create the reverse direction field
                    if ( $connection_field_options['multidirectional'] != 1 ){
                        $reverse_name = $connection_field_options['reverse_connection_name'] ?: $post_submission['new_field_name'];
                        $custom_field_options[$post_type][$field_key . '_reverse']  = [
                            'name'        => $reverse_name,
                            'type'        => 'connection',
                            'post_type' => $post_type,
                            'p2p_direction' => 'to',
                            'p2p_key' => $p2p_key,
                            'tile'     => 'other',
                            'customizable' => 'all',
                            'hidden' => !empty( $connection_field_options['disable_reverse_connection'] )
                        ];
                    }
                } else {
                    $direction = 'from';
                    $custom_field_options[$post_type][$field_key] = [
                        'name'        => $post_submission['new_field_name'],
                        'type'        => 'connection',
                        'post_type' => $connection_field_options['connection_target'],
                        'p2p_direction' => $direction,
                        'p2p_key' => $p2p_key,
                        'tile'     => $tile_key,
                        'customizable' => 'all',
                    ];
                    // Create the reverse fields on the connection post type
                    $reverse_name = $connection_field_options['other_field_name'] ?: $post_submission['new_field_name'];
                    $reverse_post_type = $connection_field_options['connection_target'];
                    $reverse_key = $field_key;
                    if ( isset( $custom_field_options[$reverse_post_type][$reverse_key] ) ){
                        $reverse_key = dt_create_field_key( $reverse_key, true );
                    }
                    $custom_field_options[$connection_field_options['connection_target']][$reverse_key]  = [
                        'name'        => $reverse_name,
                        'type'        => 'connection',
                        'post_type' => $post_type,
                        'p2p_direction' => 'to',
                        'p2p_key' => $p2p_key,
                        'tile'     => 'other',
                        'customizable' => 'all',
                        'hidden' => !empty( $connection_field_options['disable_other_post_type_field'] )
                    ];
                }
            }
            if ( !empty( $new_field ) ){
                $custom_field_options[$post_type][$field_key] = $new_field;
            }
            update_option( 'dt_field_customizations', $custom_field_options );
            wp_cache_delete( $post_type . '_field_settings' );
            $custom_field_options[$post_type][$field_key]['key'] = $field_key; // Key added for reference in js callback function
            return $custom_field_options[$post_type][$field_key];
        }
        return false;
    }

    public static function new_field_option( WP_REST_Request $request ) {
        $post_submission = self::sanitize_display_text( $request->get_params(), [ 'field_option_name', 'field_option_description', 'field_option_icon' ] );
        if ( isset( $post_submission['post_type'], $post_submission['tile_key'], $post_submission['field_key'], $post_submission['field_option_name'] ) ) {
            $field_key = $post_submission['field_key'];
            $post_type = $post_submission['post_type'];
            $new_field_option_name = $post_submission['field_option_name'];
            $new_field_option_key = $post_submission['field_option_key'] ?? dt_create_field_key( $new_field_option_name );
            if ( !self::is_valid_option_key( $new_field_option_key ) ) {
                return new WP_Error( __METHOD__, 'Invalid field option key', [ 'status' => 400 ] );
            }
            $new_field_option_description = $post_submission['field_option_description'] ?? '';
            $field_option_icon = $post_submission['field_option_icon'] ?? '';

            $custom_field_options = dt_get_option( 'dt_field_customizations' );
            $custom_field_options[$post_type][$field_key]['default'][$new_field_option_key] = [
                    'label' => $new_field_option_name,
                    'description' => $new_field_option_description,
                ];

            if ( $field_option_icon ) {
                $field_option_icon = strtolower( trim( $field_option_icon ) );
                $icon_key = ( strpos( $field_option_icon, 'mdi' ) !== 0 ) ? 'icon' : 'font-icon';
                $null_icon_key = ( $icon_key === 'font-icon' ) ? 'icon' : 'font-icon';

                // reset unused icon key
                $custom_field_options[ $post_type ][ $field_key ]['default'][ $new_field_option_key ][ $icon_key ]      = $field_option_icon;
                $custom_field_options[ $post_type ][ $field_key ]['default'][ $new_field_option_key ][ $null_icon_key ] = null;
            }

            update_option( 'dt_field_customizations', $custom_field_options );
            return $new_field_option_key;
        }
        return false;
    }

    public static function edit_field_option( WP_REST_Request $request ) {
        $post_submission = self::sanitize_display_text( $request->get_params(), [ 'new_field_option_label', 'new_field_option_description', 'field_option_icon' ] );
        if ( !isset( $post_submission['post_type'], $post_submission['tile_key'], $post_submission['field_key'], $post_submission['field_option_key'], $post_submission['new_field_option_label'] ) ) {
            return new WP_Error( __METHOD__, __( 'Missing required parameters', 'disciple_tools' ), [ 'status' => 400 ] );
        }
        $field_key = $post_submission['field_key'];
        $post_type = $post_submission['post_type'];
        $field_option_key = $post_submission['field_option_key'];
        $new_field_option_label = $post_submission['new_field_option_label'];
        $new_field_option_description = $post_submission['new_field_option_description'] ?? '';
        $field_option_icon = $post_submission['field_option_icon'] ?? '';

        $fields = DT_Posts::get_post_field_settings( $post_type, false, true );
        $field_options = $fields[$field_key]['default'] ?? [];
        if ( !self::is_known_option_key( $field_options, $field_option_key ) ) {
            return new WP_Error( __METHOD__, 'Invalid field option key', [ 'status' => 400 ] );
        }
        $field_option = $field_options[$field_option_key] ?? [];

        $field_customizations = dt_get_option( 'dt_field_customizations' );
        $custom_field_option = [];
        if ( isset( $field_customizations[$post_type][$field_key]['default'][$field_option_key] ) ){
            $custom_field_option = array_merge( $field_customizations[$post_type][$field_key]['default'][$field_option_key], $custom_field_option );
        }
        $default_label = self::get_default_field_option_label( $post_type, $field_key, $field_option_key );
        if ( $new_field_option_label !== $default_label ){
            $custom_field_option['label'] = $new_field_option_label;
        }
        $default_description = self::get_default_field_option_description( $post_type, $field_key, $field_option_key );
        if ( $new_field_option_description !== $default_description ){
            $custom_field_option['description'] = $new_field_option_description;
        }

        if ( $field_option_icon && strpos( $field_option_icon, 'undefined' ) === false ) {
            $field_option_icon = strtolower( trim( $field_option_icon ) );
            $icon_key = ( strpos( $field_option_icon, 'mdi' ) !== 0 ) ? 'icon' : 'font-icon';
            $null_icon_key = ( $icon_key === 'font-icon' ) ? 'icon' : 'font-icon';

            // reset unused icon key
            $custom_field_option[ $icon_key ]      = $field_option_icon;
            $custom_field_option[ $null_icon_key ] = null;
        }

        // Create default_name to store the default field option label if it changed
        if ( self::default_field_option_label_changed( $post_type, $field_key, $field_option_key, $custom_field_option['label'] ?? '' ) ) {
            $custom_field_option['default_name'] = self::get_default_field_option_label( $post_type, $field_key, $field_option_key );
        }

        // Field option hidden
        if ( isset( $post_submission['visibility']['hidden'] ) ) {
            $custom_field_option['deleted'] = $post_submission['visibility']['hidden'];
        }

        $field_customizations[$post_type][$field_key]['default'][$field_option_key] = $custom_field_option;
        update_option( 'dt_field_customizations', $field_customizations );
        return array_merge( $field_option, $custom_field_option );
    }

    public function delete_field_option( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        if ( !isset( $post_submission['post_type'], $post_submission['field_key'], $post_submission['field_option_key'] ) ) {
            return new WP_Error( __METHOD__, 'Missing post_type or field_key or field_option_key', [ 'status' => 400 ] );
        }
        $field_key = $post_submission['field_key'];
        $post_type = $post_submission['post_type'];
        $field_option_key = $post_submission['field_option_key'];

        $field_customizations = dt_get_option( 'dt_field_customizations' );

        // Adopt a different flow for key_select none options.
        if ( in_array( $field_option_key, [ 'none' ] ) && isset( $field_customizations[$post_type][$field_key]['type'] ) && $field_customizations[$post_type][$field_key]['type'] === 'key_select' ) {
            $field_customizations[$post_type][$field_key]['select_cannot_be_empty'] = true;
            update_option( 'dt_field_customizations', $field_customizations );

            return $field_customizations;
        }

        // Proceed with default flow.
        if ( !isset( $field_customizations[$post_type][$field_key]['default'][$field_option_key] ) ){
            return new WP_Error( __METHOD__, 'Field option does not exist', [ 'status' => 400 ] );
        }

        unset( $field_customizations[$post_type][$field_key]['default'][$field_option_key] );
        update_option( 'dt_field_customizations', $field_customizations );
        return $field_customizations;
    }

    public function plugin_activate( WP_REST_Request $request ) {
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
        $params = $request->get_params();
        $plugin_slug = sanitize_text_field( wp_unslash( $params['plugin_slug'] ) );
        $installed_plugins = get_plugins();
        foreach ( $installed_plugins as $index => $plugin ) {
            if ( $plugin['TextDomain'] === $plugin_slug ) {
                if ( is_multisite() && is_network_only_plugin( $index ) && !current_user_can( 'manage_network_plugins' ) ) {
                    return new WP_Error( __METHOD__, 'Only a network administrator can activate this plugin', [ 'status' => 403 ] );
                }
                activate_plugin( $index );
                return true;
            }
        }
        return false;
    }

    public static function default_field_name_changed( $post_type, $field_key, $custom_name ) {
        $base_fields = Disciple_Tools_Post_Type_Template::get_base_post_type_fields();
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );
        $all_non_custom_fields = array_merge( $base_fields, $default_fields );
        if ( ( $all_non_custom_fields[$field_key]['name'] ?? '' ) === trim( $custom_name ) ) {
            return false;
        }
        return true;
    }
    public static function default_field_option_label_changed( $post_type, $field_key, $field_option_key, $custom_label ) {
        $base_fields = Disciple_Tools_Post_Type_Template::get_base_post_type_fields();
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );
        $all_non_custom_fields = array_merge( $base_fields, $default_fields );
        if ( $all_non_custom_fields[$field_key]['default'][$field_option_key]['label'] ?? '' == trim( $custom_label ) ) {
            return false;
        }
        return true;
    }

    public static function get_default_field_name( $post_type, $field_key ) {
        $base_fields = Disciple_Tools_Post_Type_Template::get_base_post_type_fields();
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );
        $all_non_custom_fields = array_merge( $base_fields, $default_fields );
        $default_name = $all_non_custom_fields[$field_key]['name'] ?? '';
        return $default_name;
    }

    public static function get_default_field_option_label( $post_type, $field_key, $field_option_key ) {
        $base_fields = Disciple_Tools_Post_Type_Template::get_base_post_type_fields();
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );
        $all_non_custom_fields = array_merge( $base_fields, $default_fields );
        $default_name = $all_non_custom_fields[$field_key]['default'][$field_option_key]['label'] ?? '';
        return $default_name;
    }
    public static function get_default_field_option_description( $post_type, $field_key, $field_option_key ) {
        $base_fields = Disciple_Tools_Post_Type_Template::get_base_post_type_fields();
        $default_fields = apply_filters( 'dt_custom_fields_settings', [], $post_type );
        $all_non_custom_fields = array_merge( $base_fields, $default_fields );
        $default_name = $all_non_custom_fields[$field_key]['default'][$field_option_key]['description'] ?? '';
        return $default_name;
    }

    public static function update_tiles_and_fields_order( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
        $dt_custom_tiles_and_fields_ordered = dt_recursive_sanitize_array( $post_submission['dt_custom_tiles_and_fields_ordered'] );
        $tile_options = dt_get_option( 'dt_custom_tiles' );

        if ( !isset( $tile_options[$post_type] ) ) {
            $tile_options[$post_type] = [];
        }

        foreach ( $dt_custom_tiles_and_fields_ordered as $tile_key => $tile_values ) {
            if ( !self::is_known_option_key( $tile_options[$post_type], $tile_key ) ) {
                continue;
            }
            if ( !isset( $tile_options[$post_type][$tile_key] ) ) {
                $tile_options[$post_type][$tile_key] = [];
            }
            $tile_options[$post_type][$tile_key]['tile_priority'] = $tile_values['tile_priority'];
            $tile_options[$post_type][$tile_key]['order'] = $tile_values['order'];
        }

        update_option( 'dt_custom_tiles', $tile_options );
        return $tile_options;
    }

    public static function update_field_options_order( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
        $field_key = sanitize_text_field( wp_unslash( $post_submission['field_key'] ) );

        $field_customizations = dt_get_option( 'dt_field_customizations' );
        $custom_field = $field_customizations[$post_type][$field_key] ?? [];

        $sortable_field_options_ordering = dt_recursive_sanitize_array( $post_submission['sortable_field_options_ordering'] );
        if ( !empty( $sortable_field_options_ordering ) ) {
            $custom_field['order'] = $sortable_field_options_ordering;
        }

        $field_customizations[$post_type][$field_key] = $custom_field;
        update_option( 'dt_field_customizations', $field_customizations );
        wp_cache_delete( $post_type . '_field_settings' );
        return $sortable_field_options_ordering;
    }

    public static function remove_custom_field_name( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
        $field_key = sanitize_text_field( wp_unslash( $post_submission['field_key'] ) );

        if ( !empty( $post_type ) && !empty( $field_key ) ) {
            $field_customizations = dt_get_option( 'dt_field_customizations' );
            $default_name = $field_customizations[$post_type][$field_key]['default_name'];
            $field_customizations[$post_type][$field_key]['name'] = $default_name;
            unset( $field_customizations[$post_type][$field_key]['default_name'] );
            update_option( 'dt_field_customizations', $field_customizations );
            wp_cache_delete( $post_type . '_field_settings' );
            return $default_name;
        }
        return false;
    }

    public static function remove_custom_field_option_label( WP_REST_Request $request ) {
        $post_submission = $request->get_params();
        $post_type = sanitize_text_field( wp_unslash( $post_submission['post_type'] ) );
        $field_key = sanitize_text_field( wp_unslash( $post_submission['field_key'] ) );
        $field_option_key = sanitize_text_field( wp_unslash( $post_submission['field_option_key'] ) );

        if ( !empty( $post_type ) && !empty( $field_key ) ) {
            $field_customizations = dt_get_option( 'dt_field_customizations' );
            $default_label = $field_customizations[$post_type][$field_key]['default'][$field_option_key]['default_name'];
            $field_customizations[$post_type][$field_key]['default'][$field_option_key]['label'] = $default_label;
            unset( $field_customizations[$post_type][$field_key]['default'][$field_option_key]['default_name'] );
            update_option( 'dt_field_customizations', $field_customizations );
            wp_cache_delete( $post_type . '_field_settings' );
            return $default_label;
        }
        return false;
    }

    public static function edit_field( WP_REST_Request $request ) {
        $post_submission = self::sanitize_display_text( $request->get_params(), [ 'custom_name', 'field_description', 'field_icon' ] );

        if ( !isset( $post_submission['post_type'], $post_submission['field_key'] ) ) {
            return false;
        }

        $post_type = $post_submission['post_type'];
        $field_key = $post_submission['field_key'];
        $field_icon = $post_submission['field_icon'];

        $post_fields = DT_Posts::get_post_field_settings( $post_type, false, true );
        $field_customizations = dt_get_option( 'dt_field_customizations' );

        if ( isset( $post_fields[$field_key] ) ) {
            if ( !isset( $field_customizations[$post_type][$field_key] ) ){
                $field_customizations[$post_type][$field_key] = [];
            }
            $custom_field = $field_customizations[$post_type][$field_key];

            // Update name
            if ( isset( $post_submission['custom_name'] ) && !empty( $post_submission['custom_name'] ) ) {
                $custom_field['name'] = $post_submission['custom_name'];
                $custom_field['default_name'] = self::get_default_field_name( $post_type, $field_key );
            }

            // Create default_name to store the default field name if it changed
            if ( self::default_field_name_changed( $post_type, $field_key, $custom_field['name'] ) === true ) {
                $custom_field['default_name'] = self::get_default_field_name( $post_type, $field_key );
            }

            // Field tile
            if ( isset( $post_submission['tile_select'] ) ) {
                $custom_field['tile'] = $post_submission['tile_select'];
            }

            // Field description
            if ( isset( $post_submission['field_description'] ) && $post_submission['field_description'] != ( $custom_field['description'] ?? '' ) ){
                $custom_field['description'] = $post_submission['field_description'];
            }

            // Field icon
            if ( isset( $post_submission['field_icon'] ) && strpos( $post_submission['field_icon'], 'undefined' ) === false ) {
                $field_icon_key                       = ( ! empty( $field_icon ) && strpos( $field_icon, 'mdi mdi-' ) === 0 ) ? 'font-icon' : 'icon';
                $field_null_icon_key                  = ( $field_icon_key === 'font-icon' ) ? 'icon' : 'font-icon';
                $custom_field[ $field_icon_key ]      = $field_icon;
                $custom_field[ $field_null_icon_key ] = null;
            }

            // Field hidden
            if ( isset( $post_submission['visibility']['hidden'] ) ) {
                $custom_field['hidden'] = $post_submission['visibility']['hidden'];
            }
            // show only for types
            if ( isset( $post_submission['visibility']['type_visibility'] ) && isset( $post_fields['type']['default'] ) ) {
                $selected = [];
                foreach ( $post_fields['type']['default'] as $type_key => $type_value ){
                    if ( in_array( $type_key, $post_submission['visibility']['type_visibility'], true ) ){
                        $selected[] = $type_key;
                    }
                }
                if ( empty( $selected ) ){
                    $custom_field['only_for_types'] = false;
                    $custom_field['hidden'] = true;
                } else if ( count( $selected ) === count( $post_fields['type']['default'] ) ){
                    $custom_field['only_for_types'] = true;
                } else {
                    $custom_field['only_for_types'] = array_values( $selected );
                }
            }
            // Show in list table.
            if ( isset( $post_submission['visibility']['show_in_table'] ) && ( !isset( $post_fields[$field_key]['show_in_table'] ) || !is_numeric( $post_fields[$field_key]['show_in_table'] ) ) ) {
                $custom_field['show_in_table'] = $post_submission['visibility']['show_in_table'];
            } else if ( isset( $post_submission['visibility']['show_in_table'] ) && $post_submission['visibility']['show_in_table'] === false ) {
                $custom_field['show_in_table'] = $post_submission['visibility']['show_in_table'];
            }

            // Show as a default field in record creation form.
            $custom_field['in_create_form'] = ( isset( $post_submission['visibility']['in_create_form'] ) && $post_submission['visibility']['in_create_form'] === true ) ? true : null;

            // Boolean Field Types: Checked by default
            if ( isset( $post_submission['visibility']['checked_by_default'] ) && ( $post_fields[$field_key]['type'] ?? '' ) === 'boolean' ) {
                $custom_field['default'] = (bool) $post_submission['visibility']['checked_by_default'];
            }

            // Upload File Field Types: Field-specific options
            if ( isset( $post_fields[$field_key]['type'] ) && $post_fields[$field_key]['type'] === 'file_upload' ) {
                // Accepted file types
                if ( isset( $post_submission['visibility']['accepted_file_types'] ) ) {
                    $raw_accepted = trim( $post_submission['visibility']['accepted_file_types'] );
                    if ( $raw_accepted === '' ) {
                        // Clear any previously saved override so defaults are used
                        unset( $custom_field['accepted_file_types'] );
                    } else {
                        $types = array_map( 'sanitize_text_field', array_map( 'trim', explode( ',', $raw_accepted ) ) );
                        $custom_field['accepted_file_types'] = $types;
                    }
                }

                // Max file size
                if ( isset( $post_submission['visibility']['max_file_size'] ) && $post_submission['visibility']['max_file_size'] !== '' ) {
                    $custom_field['max_file_size'] = (int) $post_submission['visibility']['max_file_size'];
                } else if ( isset( $custom_field['max_file_size'] ) ) {
                    unset( $custom_field['max_file_size'] );
                }

                // Delete enabled
                if ( isset( $post_submission['visibility']['delete_enabled'] ) ) {
                    $custom_field['delete_enabled'] = (bool) $post_submission['visibility']['delete_enabled'];
                } else {
                    $custom_field['delete_enabled'] = false;
                }

                // Display layout
                if ( isset( $post_submission['visibility']['display_layout'] ) ) {
                    $custom_field['display_layout'] = sanitize_text_field( wp_unslash( $post_submission['visibility']['display_layout'] ) );
                }

                // Auto upload
                if ( isset( $post_submission['visibility']['auto_upload'] ) ) {
                    $custom_field['auto_upload'] = (bool) $post_submission['visibility']['auto_upload'];
                } else {
                    $custom_field['auto_upload'] = false;
                }

                // Download enabled
                if ( isset( $post_submission['visibility']['download_enabled'] ) ) {
                    $custom_field['download_enabled'] = (bool) $post_submission['visibility']['download_enabled'];
                } else {
                    $custom_field['download_enabled'] = false;
                }

                // Rename enabled
                if ( isset( $post_submission['visibility']['rename_enabled'] ) ) {
                    $custom_field['rename_enabled'] = (bool) $post_submission['visibility']['rename_enabled'];
                } else {
                    $custom_field['rename_enabled'] = false;
                }
            }

            $field_customizations[$post_type][$field_key] = $custom_field;
            update_option( 'dt_field_customizations', $field_customizations );
            wp_cache_delete( $post_type . '_field_settings' );

            $post_fields = DT_Posts::get_post_field_settings( $post_type, false, true );
            return $post_fields[$field_key];
        }
        return new WP_Error( 'error', 'Something went wrong', [ 'status' => 500 ] );
    }

    public function delete_field( WP_REST_Request $request ) {
        $post_submission = $request->get_params();

        if ( !isset( $post_submission['post_type'], $post_submission['field_key'] ) ) {
            return new WP_Error( __METHOD__, 'Missing post_type or field_key', [ 'status' => 400 ] );
        }

        $post_type = $post_submission['post_type'];
        $field_key = $post_submission['field_key'];

        $field_customizations = dt_get_option( 'dt_field_customizations' );

        if ( isset( $field_customizations[$post_type][$field_key] ) ) {
            unset( $field_customizations[$post_type][$field_key] );
            update_option( 'dt_field_customizations', $field_customizations );
            wp_cache_delete( $post_type . '_field_settings' );
            return true;
        }
        return false;
    }

    public function default_permission_check( ?WP_REST_Request $request = null ) {
        if ( ! current_user_can( 'manage_dt' ) ) {
            return new WP_Error( 'forbidden', 'You are not allowed to do that.', array( 'status' => 403 ) );
        }
        return $request ? self::check_setting_keys( $request->get_params() ) : true;
    }

    /**
     * Refuse record type, tile and field keys that don't exist yet and aren't safe to add.
     *
     * @return true|WP_Error
     */
    private static function check_setting_keys( array $params ) {
        $post_type = $params['post_type'] ?? '';
        $is_known = empty( $post_type ) || self::is_known_option_key( array_flip( DT_Posts::get_post_types() ), $post_type );
        if ( $is_known && !empty( $params['tile_key'] ) ) {
            $is_known = self::is_known_option_key( DT_Posts::get_post_tiles( $post_type ), $params['tile_key'] );
        }
        if ( $is_known && !empty( $params['field_key'] ) ) {
            $is_known = self::is_known_option_key( DT_Posts::get_post_field_settings( $post_type, false, true ), $params['field_key'] );
        }
        return $is_known ? true : new WP_Error( __METHOD__, 'Invalid record type, tile or field key', [ 'status' => 400 ] );
    }

    public function plugin_deactivate( WP_REST_Request $request ) {
        require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
        $params = $request->get_params();
        $plugin_slug = sanitize_text_field( wp_unslash( $params['plugin_slug'] ) );
        $installed_plugins = get_plugins();
        foreach ( $installed_plugins as $index => $plugin ) {
            if ( $plugin['TextDomain'] === $plugin_slug ) {
                if ( is_plugin_active_for_network( $index ) && !current_user_can( 'manage_network_plugins' ) ) {
                    return new WP_Error( __METHOD__, 'Only a network administrator can deactivate this plugin', [ 'status' => 403 ] );
                }
                deactivate_plugins( $index );
                return true;
            }
        }
        return false;
    }

    public function validate_storage_connection( WP_REST_Request $request ): array {
        return DT_Storage_API::validate_connection_settings();
    }
}
