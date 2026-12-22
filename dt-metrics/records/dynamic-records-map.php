<?php
if ( !defined( 'ABSPATH' ) ) {
    exit;
} // Exit if accessed directly.

class DT_Metrics_Dynamic_Records_Map extends DT_Metrics_Chart_Base
{

    //slug and title of the top menu folder
    public $base_slug; // lowercase
    public $base_title;
    public $post_type = 'contacts';
    public $post_types = [];
    public $post_type_options = [];
    public $post_type_system_options = [];

    public $title;
    public $slug = 'dynamic_records_map'; // lowercase
    public $js_object_name = 'wp_js_object'; // This object will be loaded into the metrics.js file by the wp_localize_script.
    public $js_file_name = '/dt-metrics/records/dynamic-records-map.js'; // should be full file name plus extension
    public $permissions = [];
    public $namespace = 'dt-metrics/records';
    public $base_filter = [];

    public function __construct( $base_slug, $base_title ) {
        $this->base_slug = $base_slug;
        $this->base_title = $base_title;

        parent::__construct();

        $this->title = __( 'Maps', 'disciple_tools' );

        // Build post types array, excluding post types that don't have valid location field types.
        // Use array_diff() to exclude post types that shouldn't appear in the map interface.
        // Example: array_diff( $post_types, [ 'post_type_to_exclude' ] )
        $post_types = DT_Posts::get_post_types();
        $post_types = array_values( array_diff( $post_types, [] ) );
        $this->post_types = $post_types;
        $this->post_type_options = [];
        foreach ( $post_types as $post_type ){
            $field_settings = [];
            foreach ( DT_Posts::get_post_field_settings( $post_type ) ?? [] as $field_key => $field_setting ){
                if ( isset( $field_setting['type'] ) && in_array( $field_setting['type'], [ 'key_select', 'multi_select' ] ) ){
                    if ( ( isset( $field_setting['hidden'] ) && $field_setting['hidden'] ) || ( isset( $field_setting['private'] ) && $field_setting['private'] ) ){
                        continue;
                    } else {
                        $field_settings[$field_key] = [
                            'key' => $field_key,
                            'type' => $field_setting['type'],
                            'name' => $field_setting['name'],
                            'default' => $field_setting['default'] ?? []
                        ];
                    }
                }
            }

            $this->post_type_options[$post_type] = [
                'post_type' => $post_type,
                'label' => DT_Posts::get_label_for_post_type( $post_type ),
                'fields' => $field_settings
            ];
        }

        $this->post_type_system_options = [];
        $this->post_type_system_options['users'] = [
            'label' => __( 'Users', 'disciple_tools' )
        ];

        $url_path = dt_get_url_path( true );
        if ( "metrics/$this->base_slug/$this->slug" === $url_path ) {
            add_action( 'wp_enqueue_scripts', [ $this, 'scripts' ], 99 );
        }

        $this->namespace = "dt-metrics/$this->base_slug/$this->slug";
        add_action( 'rest_api_init', [ $this, 'add_api_routes' ] );
    }

    public function scripts() {
        DT_Mapbox_API::load_mapbox_header_scripts();
        // Map starter Script
        wp_enqueue_script( 'dt_mapbox_script',
            get_template_directory_uri() .  $this->js_file_name,
            [
                'jquery',
                'lodash'
            ],
            filemtime( get_theme_file_path() .  $this->js_file_name ),
            true
        );
        wp_localize_script(
            'dt_mapbox_script', 'dt_mapbox_metrics', [
                'translations' => [
                    'show_archived' => __( 'Show Archived', 'disciple_tools' ),
                    'add_records' => [
                        'title' => __( 'Add Records', 'disciple_tools' ),
                        'post_types_title' => __( 'Record Types', 'disciple_tools' ),
                        'layer_tab_button_title' => __( 'Layer', 'disciple_tools' ),
                        'confirm_delete_layer' => __( 'Are you sure you wish to delete layer?', 'disciple_tools' ),
                        'post_type_select_opt_group_record_types' => __( 'Record Types', 'disciple_tools' ),
                        'post_type_select_opt_group_record_types_query_all' => __( 'All', 'disciple_tools' ),
                        'post_type_select_opt_group_system' => __( 'System', 'disciple_tools' )
                    ]
                ],
                'settings' => [
                    'map_key' => DT_Mapbox_API::get_key(),
                    'no_map_key_msg' => _x( 'To view this map, a mapbox key is needed; click here to add.', 'install mapbox key to view map', 'disciple_tools' ),
                    'map_mirror' => dt_get_location_grid_mirror( true ),
                    'menu_slug' => $this->base_slug,
                    'post_type' => $this->post_type,
                    'post_types' => $this->post_type_options,
                    'post_types_system_options' => $this->post_type_system_options,
                    'title' => $this->title,
                    'geocoder_url' => trailingslashit( get_stylesheet_directory_uri() ),
                    'geocoder_nonce' => wp_create_nonce( 'wp_rest' ),
                    'rest_base_url' => $this->namespace,
                    'rest_url' => 'cluster_geojson',
                    'post_type_rest_url' => 'post_type_geojson',
                    'totals_rest_url' => 'get_grid_totals',
                    'list_by_grid_rest_url' => 'get_list_by_grid_id',
                    'points_rest_url' => 'points_geojson'
                ],
            ]
        );
    }

    public function add_api_routes() {
        register_rest_route(
            $this->namespace, '/post_type_geojson', [
                [
                    'methods'  => WP_REST_Server::CREATABLE,
                    'callback' => [ $this, 'post_type_geojson' ],
                    'permission_callback' => [ $this, 'has_permission' ]
                ]
            ]
        );
        register_rest_route(
            $this->namespace, '/cluster_geojson', [
                [
                    'methods'  => WP_REST_Server::CREATABLE,
                    'callback' => [ $this, 'cluster_geojson' ],
                    'permission_callback' => [ $this, 'has_permission' ]
                ]
            ]
        );
        register_rest_route(
            $this->namespace, '/get_grid_totals', [
                [
                    'methods'  => WP_REST_Server::CREATABLE,
                    'callback' => [ $this, 'get_grid_totals' ],
                    'permission_callback' => [ $this, 'has_permission' ]
                ]
            ]
        );
        register_rest_route(
            $this->namespace, '/get_list_by_grid_id', [
                [
                    'methods'  => WP_REST_Server::CREATABLE,
                    'callback' => [ $this, 'get_list_by_grid_id' ],
                    'permission_callback' => [ $this, 'has_permission' ]
                ]
            ]
        );
        register_rest_route(
            $this->namespace, '/points_geojson', [
                [
                    'methods'  => WP_REST_Server::CREATABLE,
                    'callback' => [ $this, 'points_geojson' ],
                    'permission_callback' => [ $this, 'has_permission' ]
                ]
            ]
        );
    }

    public function post_type_geojson( WP_REST_Request $request ){
        $response = [];
        $has_more = false;
        $params = $request->get_json_params() ?? $request->get_body_params();
        $offset = !empty( $params['offset'] ) ? $params['offset'] : 0;
        $limit = !empty( $params['limit'] ) ? $params['limit'] : 500000;

        // Ensure to prevent any backdoor entries for non-slug related requests.
        if ( !empty( $params['post_type'] ) && !empty( $params['slug'] ) ) {
            $slug = $params['slug'];

            // Ensure params shape is altered accordingly, for system based post types.
            switch ( $params['post_type'] ){
                case 'system-users':
                    $params['field_type'] = 'user_select';
                    break;
                default:
                    break;
            }

            // Ensure user has required permissions, based on specified slug request.
            $has_permission = false;
            if ( ( $slug === 'personal' ) && current_user_can( 'access_contacts' ) ) {
                $has_permission = true;
            }
            if ( ( $slug === 'records' ) && ( current_user_can( 'dt_all_access_contacts' ) || current_user_can( 'view_project_metrics' ) ) ) {
                $has_permission = true;
            }

            // Other keys, such as the ones of contact details, would reveal who a value belongs to.
            if ( in_array( $params['field_type'] ?? '', [ 'key_select', 'multi_select' ], true ) ) {
                $field_type = is_string( $params['field_key'] ?? null ) ? DT_Posts::get_post_field_settings( $params['post_type'] )[$params['field_key']]['type'] ?? '' : '';
                $has_permission = $has_permission && in_array( $field_type, [ 'key_select', 'multi_select' ], true );
            }

            if ( $has_permission ) {

                // Determine type of query to be executed, based on incoming slug.
                if ( $slug === 'personal' ) {
                    $params['user_id'] = get_current_user_id();
                }

                // Execute request query.
                $response = Disciple_Tools_Mapping_Queries::post_type_geojson( $params['post_type'], $params, $offset, $limit );
                $has_more = count( $response['features'] ) >= (int) $limit;
                $response = $this->remove_hidden_contacts( $response );

                // Ensure to unset user_id for security reasons.
                unset( $params['user_id'] );
            }
        }

        return [
            'request' => $params,
            'response' => $response,
            'has_more' => $has_more
        ];
    }

    /**
     * Authorize the current user for a map query and scope the query to the records they may view.
     *
     * The 'records' instance is for project-wide maps: only users with all-access or project metrics
     * permissions may query it, and their results are unscoped. The 'personal' instance requires type
     * access and limits results to records shared with or assigned to the current user, unless the user
     * also holds project-wide access.
     *
     * @param string $post_type
     * @param array  $query
     * @return array|WP_Error The query scoped for the current user, or a WP_Error when not permitted.
     */
    private function authorize_and_scope_query( $post_type, $query ) {
        $has_all_access = current_user_can( 'dt_all_access_' . $post_type ) || current_user_can( 'view_project_metrics' );

        if ( $this->base_slug === 'records' ) {
            if ( !$has_all_access || !$this->can_filter_all_records_by( $post_type, $query ) ) {
                return new WP_Error( __METHOD__, 'You do not have permission for this.', [ 'status' => 403 ] );
            }
            return $query;
        }

        if ( !current_user_can( 'access_' . $post_type ) ) {
            return new WP_Error( __METHOD__, 'You do not have permission for this.', [ 'status' => 403 ] );
        }
        if ( !$has_all_access || !$this->can_filter_all_records_by( $post_type, $query ) ) {
            $query['shared_with'] = [ 'me' ];
        }
        return $query;
    }

    /**
     * Whether the current user may run this query on all records. A match on a name, text or contact detail would reveal
     * it for records the user can't view.
     */
    private function can_filter_all_records_by( $post_type, $query ): bool {
        if ( DT_Posts::can_view_all( $post_type ) || !is_array( $query ) ) {
            return true;
        }
        $field_settings = DT_Posts::get_post_field_settings( $post_type );
        foreach ( $query as $key => $value ) {
            $is_text = $key === 'name' || in_array( $field_settings[$key]['type'] ?? '', [ 'text', 'textarea', 'communication_channel', 'link' ], true );
            if ( ( is_string( $key ) && $is_text ) || ( is_array( $value ) && !$this->can_filter_all_records_by( $post_type, $value ) ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Leave out private contacts the viewer cannot view, from map features or a list of rows.
     */
    private function remove_hidden_contacts( $result ) {
        if ( !is_array( $result ) ) {
            return $result;
        }
        $has_features = isset( $result['features'] );
        $rows = $has_features ? $result['features'] : $result;
        $get_id = function ( $row ) {
            return (int) ( $row['properties']['post_id'] ?? $row['post_id'] ?? 0 );
        };
        $hidden_ids = array_flip( DT_Posts::get_hidden_private_contact_ids( array_map( $get_id, $rows ) ) );
        $rows = array_values( array_filter( $rows, function ( $row ) use ( $get_id, $hidden_ids ) {
            return !isset( $hidden_ids[ $get_id( $row ) ] );
        } ) );
        if ( $has_features ) {
            $result['features'] = $rows;
            return $result;
        }
        return $rows;
    }

    public function cluster_geojson( WP_REST_Request $request ) {
        $params = $request->get_json_params() ?? $request->get_body_params();
        if ( ! isset( $params['post_type'] ) || empty( $params['post_type'] ) ) {
            return new WP_Error( __METHOD__, 'Missing Post Types', [ 'status' => 400 ] );
        }
        $post_type = $params['post_type'];
        $query = ( isset( $params['query'] ) && !empty( $params['query'] ) ) ? $params['query'] : [];
        $query = dt_array_merge_recursive_distinct( $query, $this->base_filter );

        $query = $this->authorize_and_scope_query( $post_type, $query );
        if ( is_wp_error( $query ) ) {
            return $query;
        }

        return $this->remove_hidden_contacts( Disciple_Tools_Mapping_Queries::cluster_geojson( $post_type, $query ) );
    }



    public function get_grid_totals( WP_REST_Request $request ) {
        $params = $request->get_json_params() ?? $request->get_body_params();
        if ( ! isset( $params['post_type'] ) || empty( $params['post_type'] ) ) {
            return new WP_Error( __METHOD__, 'Missing Post Types', [ 'status' => 400 ] );
        }
        $post_type = $params['post_type'];
        $query = ( isset( $params['query'] ) && !empty( $params['query'] ) ) ? $params['query'] : [];
        $query = dt_array_merge_recursive_distinct( $query, $this->base_filter );

        $query = $this->authorize_and_scope_query( $post_type, $query );
        if ( is_wp_error( $query ) ) {
            return $query;
        }
        $results = Disciple_Tools_Mapping_Queries::query_location_grid_meta_totals( $post_type, $query );
        if ( is_wp_error( $results ) ) {
            return $results;
        }

        $list = [];
        foreach ( $results as $result ) {
            $list[$result['grid_id']] = $result;
        }

        return $list;
    }

    public function get_list_by_grid_id( WP_REST_Request $request ) {
        $params = $request->get_json_params() ?? $request->get_body_params();
        if ( ! isset( $params['grid_id'] ) || empty( $params['grid_id'] ) ) {
            return new WP_Error( __METHOD__, 'Missing Post Types', [ 'status' => 400 ] );
        }
        $grid_id = sanitize_text_field( wp_unslash( $params['grid_id'] ) );
        $post_type = $params['post_type'];
        $query = ( isset( $params['query'] ) && !empty( $params['query'] ) ) ? $params['query'] : [];
        $query = dt_array_merge_recursive_distinct( $query, $this->base_filter );

        $query = $this->authorize_and_scope_query( $post_type, $query );
        if ( is_wp_error( $query ) ) {
            return $query;
        }

        return $this->remove_hidden_contacts( Disciple_Tools_Mapping_Queries::query_under_location_grid_meta_id( $post_type, $grid_id, $query ) );
    }


    /**
     * Points
     */
    public function points_geojson( WP_REST_Request $request ) {
        $params = $request->get_json_params() ?? $request->get_body_params();
        if ( ! isset( $params['post_type'] ) || empty( $params['post_type'] ) ) {
            return new WP_Error( __METHOD__, 'Missing Post Types', [ 'status' => 400 ] );
        }
        $post_type = $params['post_type'];
        $query = ( isset( $params['query'] ) && !empty( $params['query'] ) ) ? $params['query'] : [];
        $query = dt_array_merge_recursive_distinct( $query, $this->base_filter );

        $query = $this->authorize_and_scope_query( $post_type, $query );
        if ( is_wp_error( $query ) ) {
            return $query;
        }

        return $this->remove_hidden_contacts( Disciple_Tools_Mapping_Queries::points_geojson( $post_type, $query ) );
    }
}
