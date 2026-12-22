<?php
/**
 * Mapping Module Admin Section Elements
 * These elements are designed to be included into the admin areas of other themes and plugins.
 * Example:
 *      DT_Mapping_Module_Admin::instance()->population_metabox();
 */

if ( ! defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

if ( ! class_exists( 'DT_Mapping_Module_Admin' ) ) {

    /**
     * Class DT_Mapping_Module_Admin
     */
    class DT_Mapping_Module_Admin
    {
        public $token = 'dt_mapping_module';

        // Singleton
        private static $_instance = null;

        public static function instance() {
            if ( is_null( self::$_instance ) ) {
                self::$_instance = new self();
            }

            return self::$_instance;
        }

        public $spinner;
        public $nonce;
        public $current_user_id;

        public function __construct() {
            global $dt_mapping;
            /**
             * If allowed, this class will load into every admin the header scripts and rest endpoints. It is best
             * practice to add a filter to a config file in the plugin or theme using this module that filters for the
             * specific option page that these metaboxes are to be loaded, for the overall weight of the admin area.
             * Example:
             *  function dt_load_mapping_admin_class( $approved ) {
             *      global $pagenow;
             *      if ( 'my_admin_page' === $pagenow ) {
             *          return true;
             *      }
             *      return false;
             *  }
             *  add_filter('dt_mapping_module_admin_load_approved', 'dt_load_only_on_options_page' )
             */
            if ( ! apply_filters( 'dt_mapping_module_admin_load_approved', true ) ) {
                return; // this allows you to control what environments the admin loads.
            }

            add_action( 'admin_menu', [ $this, 'register_menu' ] );
            add_action( 'admin_notices', [ $this, 'dt_locations_migration_admin_notice' ] );
            if ( is_admin() && isset( $_GET['page'] ) && 'dt_mapping_module' === $_GET['page'] ) {
                $this->spinner = $dt_mapping['spinner'];
                $this->nonce = wp_create_nonce( 'wp_rest' );
                $this->current_user_id = get_current_user_id();

                add_action( 'admin_head', [ $this, 'scripts' ] );
                add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_drilldown_script' ] );

                // load mapbox resources
                if ( ! class_exists( 'DT_Mapbox_API' ) ) {
                    require_once( 'geocode-api/mapbox-api.php' );
                }
                DT_Mapbox_API::load_admin_header();
                // end mapbox

            }
        }

        /**
         * Admin Page Elements
         */
        public function scripts() {
            global $dt_mapping;
            ?>
            <script>
                function send_update(data) {
                    let options = {
                        type: 'POST',
                        contentType: 'application/json; charset=utf-8',
                        dataType: 'json',
                        url: `<?php echo esc_url_raw( rest_url() )  ?>dt/v1/mapping_module/modify_location`,
                        beforeSend: xhr => {
                            xhr.setRequestHeader('X-WP-Nonce', '<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ) ?>');
                        }
                    }

                    if (data) {
                        options.data = JSON.stringify(data)
                    }

                    return jQuery.ajax(options)
                }

                function update(grid_id, value, key) {
                    if (value) {
                        jQuery('#button-' + grid_id).append(`<span><img src="<?php echo esc_url_raw( $dt_mapping['spinner'] ) ?>" width="20px" /></span>`)

                        let update = send_update({key: key, value: value, grid_id: grid_id})

                        update.done(function (data) {
                            if (data) {
                                jQuery('#label-' + grid_id).html(`${value}`)
                                jQuery('#input-' + grid_id).val('')
                                jQuery('#button-' + grid_id + ' span').remove()
                            }
                        })
                    }
                }

                function reset(grid_id, key) {
                    jQuery('#reset-' + grid_id).append(`<span><img src="<?php echo esc_url_raw( $dt_mapping['spinner'] ) ?>" width="20px" /></span>`)

                    let update = send_update({key: key, reset: true, grid_id: grid_id})

                    update.done(function (data) {
                        if (data.status === 'OK') {
                            jQuery('#label-' + grid_id).html(`${data.value}`)
                            jQuery('#input-' + grid_id).val('')
                            jQuery('#reset-' + grid_id + ' span').remove()
                        }
                    })
                    update.fail(function (e) {
                        jQuery('#reset-' + grid_id + ' span').remove()
                        console.log(e)
                    })
                }
            </script>
            <style>
                a.pointer {
                    cursor: pointer;
                }
                .drill_down {
                    margin-bottom: 0;
                    list-style-type: none;
                }

                .drill_down li {
                    display: inline;
                    margin-right: 3px;
                }

                .drill_down li select {
                    width: 150px;
                }
                /* used in connection boxes, Polygons and Geocoding tabs */
                .connected {
                    padding: 10px;
                    background-color: lightgreen;
                }
                .not-connected {
                    padding: 10px;
                    background-color: red;
                }
            </style>
            <?php
        }

        public function register_menu() {
            add_menu_page( __( 'Mapping', 'disciple_tools' ),
                __( 'Mapping', 'disciple_tools' ),
                'manage_dt',
                $this->token,
                [ $this, 'content' ],
                'dashicons-admin-site',
                7
            );
        }

        public function enqueue_drilldown_script( $hook ) {

            if ( 'admin.php' === $hook ) {
                return;
            }
            global $dt_mapping;


            DT_Mapping_Module::instance()->drilldown_script();
        }

        /**
         * Whether the current user may change the location grid itself. A grid shared by all sites of a network belongs to
         * the network administrators.
         */
        public static function can_change_grid(): bool {
            return !apply_filters( 'dt_using_multisite_location_grid_table', false ) || is_super_admin();
        }

        /**
         * Whether the current user may change a location: any location of the site's own grid, or on a shared grid the
         * locations this site added. The name is compared because the ID of a deleted location is used again.
         */
        public static function can_change_location( $grid_id ): bool {
            if ( self::can_change_grid() ) {
                return true;
            }
            global $wpdb;
            $added_name = get_option( 'dt_added_shared_locations', [] )[ (int) $grid_id ] ?? null;
            return $added_name !== null && $added_name === $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $wpdb->dt_location_grid WHERE grid_id = %d", $grid_id ) );
        }

        public function process_rest_edits( $params ) {
            if ( isset( $params['key'] ) && isset( $params['grid_id'] ) ) {
                $grid_id = (int) sanitize_key( wp_unslash( $params['grid_id'] ) );
                if ( $params['key'] !== 'sub_location' && !self::can_change_location( $grid_id ) ) {
                    return new WP_Error( __METHOD__, 'Only network administrators can change locations shared by all sites.', [ 'status' => 403 ] );
                }
                $value = false;
                if ( isset( $params['value'] ) ) {
                    $value = sanitize_text_field( wp_unslash( $params['value'] ) );
                }

                global $wpdb;

                switch ( $params['key'] ) {
                    case 'name':
                        if ( isset( $params['reset'] ) && $params['reset'] === true ) {
                            // get the original name for the grid_id
                            $wpdb->query( $wpdb->prepare( "
                                UPDATE $wpdb->dt_location_grid
                                SET alt_name=name
                                WHERE grid_id = %d
                            ", $grid_id ) );

                            $name = $wpdb->get_var( $wpdb->prepare( "
                                SELECT alt_name as name FROM $wpdb->dt_location_grid WHERE grid_id = %d
                            ", $grid_id ) );

                            return [
                                'status' => 'OK',
                                'value'  => $name,
                            ];
                        } elseif ( $value ) {
                            $update_id = $wpdb->update(
                                $wpdb->dt_location_grid,
                                [ 'alt_name' => $value ],
                                [ 'grid_id' => $grid_id ],
                                [ '%s' ],
                                [ '%d' ]
                            );
                            if ( $update_id ) {
                                return true;
                            } else {
                                return new WP_Error( 'insert_fail', 'Failed to insert record' );
                            }
                        }
                        break;
                    case 'population':

                        if ( isset( $params['reset'] ) && $params['reset'] === true ) {
                            // get the original name for the grid_id
                            $wpdb->query( $wpdb->prepare( "
                                UPDATE $wpdb->dt_location_grid
                                SET alt_population=NULL
                                WHERE grid_id = %d
                            ", $grid_id ) );

                            $population = $wpdb->get_var( $wpdb->prepare( "
                                SELECT population FROM $wpdb->dt_location_grid WHERE grid_id = %d
                            ", $grid_id ) );

                            return [
                                'status' => 'OK',
                                'value'  => $population,
                            ];
                        } elseif ( $value ) {
                            $update_id = $wpdb->update(
                                $wpdb->dt_location_grid,
                                [ 'alt_population' => preg_replace( '/[^0-9.]/', '', $value ) ],
                                [ 'grid_id' => $grid_id ],
                                [ '%d' ],
                                [ '%d' ]
                            );
                            if ( $update_id ) {
                                return true;
                            } else {
                                return new WP_Error( 'update_fail', 'Failed to update population' );
                            }
                        }
                        break;
                    case 'longitude':
                        if ( $value ) {
                            $update_id = $wpdb->update(
                                $wpdb->dt_location_grid,
                                [ 'longitude' => $value ],
                                [ 'grid_id' => $grid_id ],
                                [ '%f' ],
                                [ '%s' ]
                            );
                            if ( $update_id ) {
                                return true;
                            } else {
                                return new WP_Error( 'update_fail', 'Failed to update longitude' );
                            }
                        }
                        break;
                    case 'latitude':
                        if ( $value ) {
                            $update_id = $wpdb->update(
                                $wpdb->dt_location_grid,
                                [ 'latitude' => $value ],
                                [ 'grid_id' => $grid_id ],
                                [ '%s' ],
                                [ '%s' ]
                            );
                            if ( $update_id ) {
                                return true;
                            } else {
                                return new WP_Error( 'update_fail', 'Failed to update latitude' );
                            }
                        }
                        break;
                    case 'sub_location':

                        if ( isset( $params['value']['name'] ) && ! empty( $params['value']['name'] ) ) {
                            $name = sanitize_text_field( wp_unslash( $params['value']['name'] ) );
                        } else {
                            return new WP_Error( 'missing_param', 'Missing name parameter' );
                        }

                        $population = !empty( $params['value']['population'] ) ? sanitize_text_field( wp_unslash( $params['value']['population'] ) ) : 0;
                        $longitude = !empty( $params['value']['longitude'] ) ? sanitize_text_field( wp_unslash( $params['value']['longitude'] ) ) : null;
                        $latitude = !empty( $params['value']['latitude'] ) ? sanitize_text_field( wp_unslash( $params['value']['latitude'] ) ) : null;

                        $custom_grid_id = $this->add_sublocation_under_location_grid( $grid_id, $name, $population, $longitude, $latitude );
                        if ( !is_wp_error( $custom_grid_id ) && apply_filters( 'dt_using_multisite_location_grid_table', false ) ) {
                            $added = get_option( 'dt_added_shared_locations', [] );
                            $added[ (int) $custom_grid_id ] = $name;
                            update_option( 'dt_added_shared_locations', $added );
                        }

                        return [
                                'name' => $name,
                                'grid_id' => $custom_grid_id
                        ];
                        break;
                    default:
                        return new WP_Error( __METHOD__, 'Missing parameters.', [ 'status' => 400 ] );
                        break;
                }
            }

            return new WP_Error( __METHOD__, 'Missing parameters.', [ 'status' => 400 ] );
        }

        public function content() {

            if ( ! current_user_can( 'manage_dt' ) ) { // manage dt is a permission that is specific to Disciple.Tools and allows admins, strategists and dispatchers into the wp-admin
                wp_die( esc_attr__( 'You do not have sufficient permissions to access this page.' ) );
            }
            if ( (int) get_option( 'dt_mapping_module_migration_lock', 0 ) ) {
                $last_migration_error = get_option( 'dt_mapping_module_migrate_last_error', false );
                if ( isset( $_POST['reset_mapping_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['reset_mapping_nonce'] ) ), 'reset_mapping' ) ) {
                    $this->migrations_reset_and_rerun();
                }
            }
            if ( (int) get_option( 'dt_mapping_module_migration_lock', 0 ) ) :
                $last_migration_error = get_option( 'dt_mapping_module_migrate_last_error', false ); ?>
                <form method="post">
                <?php if ( empty( $last_migration_error ) ) :?>
                    <h3>Could not open the mapping system</h3>

                    <p>The migration might still be in progress. Please wait a couple minutes and try <strong>refreshing</strong> this page.
                        If this problem persists click the retry button below.</p>
                    Click here to refresh <button type="submit" name="refresh" value="1">Refresh</button>
                <?php else : ?>
                    <h3>Something went wrong with the mapping system.</h3>
                <?php endif; ?>
                    <h4></h4>
                    <?php wp_nonce_field( 'reset_mapping', 'reset_mapping_nonce' ) ?>
                    Retry setting up the mapping system:
                    <button type="submit" name="reset" value="1">Retry</button>
                </form>
                <br>

                <?php if ( !empty( $last_migration_error ) ) {
                    if ( isset( $last_migration_error['message'] ) ) : ?>
                        <strong>Error message:</strong>
                        <p>Cannot migrate, as migration lock is held. This is the last error: <strong><?php echo esc_html( $last_migration_error['message'] ); ?></strong></p>
                    <?php else :
                        var_dump( 'Cannot migrate, as migration lock is held. This is the previous stored migration error: ' . var_export( $last_migration_error, true ) );
                    endif;
                }
                die();
            endif;

            if ( isset( $_GET['tab'] ) ) {
                $tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
            } else {
                $tab = 'general';
            }

            $link = 'admin.php?page=' . $this->token . '&tab=';

            ?>
            <div class="wrap">
                <h2><?php esc_attr_e( 'Mapping', 'disciple_tools' ) ?></h2>
                <h2 class="nav-tab-wrapper">

                    <!-- General Tab -->
                    <a href="<?php echo esc_attr( $link ) . 'general' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'general' || ! isset( $tab ) ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'General Settings', 'disciple_tools' ) ?>
                    </a>

                    <!-- Starting Map -->
                    <a href="<?php echo esc_attr( $link ) . 'focus' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'focus' ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'Mapping Focus', 'disciple_tools' ) ?>
                    </a>

                    <!-- Polygon -->
                    <a href="<?php echo esc_attr( $link ) . 'polygons' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'polygons' ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'Polygons', 'disciple_tools' ) ?>
                    </a>
                    <!-- Levels -->
                    <a href="<?php echo esc_attr( $link ) . 'levels' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'levels' ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'Levels', 'disciple_tools' ) ?>
                    </a>
                    <!-- Geocoding -->
                    <a href="<?php echo esc_attr( $link ) . 'geocoding' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'geocoding' ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'Geocoding', 'disciple_tools' ) ?>
                    </a>
                    <?php if ( !apply_filters( 'dt_using_multisite_location_grid_table', false ) ) : ?>
                      <!-- Names Tab -->
                      <a href="<?php echo esc_attr( $link ) . 'names' ?>" class="nav-tab
                          <?php echo esc_attr( ( $tab == 'names' ) ? 'nav-tab-active' : '' ); ?>">
                          <?php esc_attr_e( 'Locations List', 'disciple_tools' ) ?>
                      </a>
                      <!-- Add Migration -->
                      <a href="<?php echo esc_attr( $link ) . 'migration' ?>" class="nav-tab
                          <?php echo esc_attr( ( $tab == 'migration' ) ? 'nav-tab-active' : '' ); ?>">
                          <?php esc_attr_e( 'Migration', 'disciple_tools' ) ?>
                      </a>
                    <?php endif; ?>

                    <!-- Add Locations Explorer -->
                    <a href="<?php echo esc_attr( $link ) . 'credits' ?>" class="nav-tab
                        <?php echo esc_attr( ( $tab == 'credits' ) ? 'nav-tab-active' : '' ); ?>">
                        <?php esc_attr_e( 'Credits', 'disciple_tools' ) ?>
                    </a>

                </h2>

                <?php
                switch ( $tab ) {
                    case 'general':
                        $this->tab_general_settings();
                        break;
                    case 'focus':
                        $this->tab_mapping_focus();
                        break;
                    case 'polygons':
                        $this->tab_polygons();
                        break;
                    case 'levels':
                        $this->tab_levels();
                        break;
                    case 'geocoding':
                        $this->tab_geocoding();
                        break;
                    case 'names':
                        $this->tab_names();
                        break;
                    case 'migration':
                        $this->tab_migration();
                        break;
                    case 'credits':
                        $this->box_credits();
                        break;
                    default:
                        break;
                }
                ?>
            </div><!-- End wrap -->
            <?php
        }

        public function tab_general_settings() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-2">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_general_settings() ?>


                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_mapping_focus() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-2">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_mapping_focus_start_level(); ?>

                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <?php $this->box_mapping_focus_instructions() ?>

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_polygons() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_polygons_select_mirror(); ?>

                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_levels() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_levels(); ?>

                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_geocoding() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_mapbox(); ?>
                            <?php if ( DT_Mapbox_API::get_key() ) : ?>

                                <?php $this->box_google_maps(); ?><br>

                                <?php $this->box_mapbox_post_upgrade(); ?><br>
                                <?php $this->box_mapbox_user_upgrade(); ?><br>

                            <?php endif; ?>



                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_names() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_location_grids() ?>

                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }

        public function tab_migration() {
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">
                            <!-- Main Column -->

                            <?php $this->box_migration_status() ?>
                            <br>
                            <?php $this->box_migration_rebuild_location() ?>
                            <br>
                            <?php $this->box_migration_from_locations() ?>


                            <!-- End Main Column -->
                        </div><!-- end post-body-content -->
                        <div id="postbox-container-1" class="postbox-container">
                            <!-- Right Column -->

                            <!-- End Right Column -->
                        </div><!-- postbox-container 1 -->
                        <div id="postbox-container-2" class="postbox-container">
                        </div><!-- postbox-container 2 -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->
            <?php
        }



        /**
         * Admin Page Metaboxes
         */

        public function box_general_settings() {
            ?>
            <!-- Box -->
            <table class="widefat striped">
                <thead>
                <tr>
                <th>Name</th>
                <th>Current Setting</th>
                <th></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        Mapping Focus
                    </td>
                    <td>
                        <?php
                        $list = DT_Mapping_Module::instance()->default_map_short_list();
                        if ( is_array( $list ) ) {
                            foreach ( $list as $key => $value ) {
                                echo esc_html( $value ) . '<br>';
                            }
                        }
                        ?>
                    </td>
                    <td>
                        <a href="admin.php?page=dt_mapping_module&tab=focus">Edit</a>
                    </td>
                </tr>
                <tr>
                    <td>
                        Polygon Mirror Source
                    </td>
                    <td>
                        <?php
                        $mirror = dt_get_location_grid_mirror();
                        echo esc_attr( $mirror['label'] ) ?? '';
                        ?>
                    </td>
                    <td>
                        <a href="admin.php?page=dt_mapping_module&tab=polygons">Edit</a>
                    </td>
                </tr>
                <tr>
                    <td>
                        Population
                    </td>
                    <td>
                        <?php
                        echo esc_attr( get_option( 'dt_mapping_module_population' ) );
                        ?>
                    </td>
                    <td>

                    </td>
                </tr>
                </tbody>
            </table>
            <br>
            <br>
            <?php
            $this->box_population_division();
        }

        public function box_mapping_focus_start_level() {
            dt_write_log( 'BEGIN' );

            // load mapping class
            $mm = DT_Mapping_Module::instance();

            // set variables
            $default_map_settings = $mm->default_map_settings();

            /*******************************
             * PROCESS POST
             ******************************/
            if ( isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'starting_map_level' . get_current_user_id() ) ) {
                dt_write_log( $_POST );
                $option = [];

                // set focus
                if ( isset( $_POST['focus_type'] ) && ! empty( $_POST['focus_type'] ) ) {
                    $option['type'] = sanitize_key( wp_unslash( $_POST['focus_type'] ) );
                    if ( $option['type'] !== $default_map_settings['type'] ) { // if focus changed, reset elements
                        $_POST['parent'] = 'world';
                        $_POST['children'] = [];
                    }
                } else {
                    $option['type'] = $default_map_settings['type'];
                }

                // set parent
                if ( $option['type'] === 'world' || $option['type'] === 'country' || empty( $_POST['parent'] ) ) {
                    $option['parent'] = 'world';
                } else {
                    $option['parent'] = (int) sanitize_key( wp_unslash( $_POST['parent'] ) );
                }

                // set children
                if ( $option['type'] === 'world' ) {
                    $option['children'] = [];
                }
                else if ( $option['type'] === 'country' && empty( $_POST['children'] ) ) {
                    $option['children'] = Disciple_Tools_Mapping_Queries::get_countries( true );
                }
                else if ( $option['type'] === 'state' && ( !isset( $_POST['children'] ) || empty( $_POST['children'] ) ) && !empty( $_POST['parent'] ) ) {
                    $list = Disciple_Tools_Mapping_Queries::get_children_by_grid_id( $option['parent'] );
                    foreach ( $list as $item ) {
                        $option['children'][] = $item['grid_id'];
                    }
                }
                else {
                    // Code check does not recognize the array_filter sanitization, even though it runs sanitization.
                    // @codingStandardsIgnoreLine
                    $option['children'] = array_filter( wp_unslash( $_POST['children'] ), 'sanitize_key' );
                }

                // @codingStandardIgnoreLine
                update_option( 'dt_mapping_module_starting_map_level', $option, false );
                $default_map_settings = $mm->default_map_settings();
            }
            dt_write_log( $default_map_settings );

            /*******************************
             * FOCUS SELECTION
             ******************************/

            /* End focus select */

            ?>
            <form method="post"> <!-- Begin form -->
                <?php wp_nonce_field( 'starting_map_level' . get_current_user_id() ); ?>

                <!-- Box -->
                <table class="widefat striped">
                    <thead>
                    <tr><th>Starting Map Level</th></tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <select name="focus_type">
                                <option value="world" <?php echo ( $default_map_settings['type'] === 'world' ) ? 'selected' : '' ?>>
                                    World
                                </option>
                                <option value="country" <?php echo ( $default_map_settings['type'] === 'country' ) ? 'selected' : ''; ?>>
                                    Country
                                </option>
                                <option value="state" <?php echo ( $default_map_settings['type'] === 'state' ) ? 'selected' : ''; ?>>
                                    State
                                </option>
                            </select>
                            <button type="submit" class="button">Select</button>
                        </td>
                    </tr>
                    </tbody>
                </table>
                <br>
                <!-- End Box -->
                <script>
                    function check_region(ids) {
                        jQuery.each(ids, function (i, v) {
                            jQuery('#' + v).attr('checked', 'checked')
                        })
                    }

                    function uncheck_all() {
                        jQuery('.country-item').removeAttr('checked')
                    }

                    function check_all() {
                        jQuery('.country-item').attr('checked', 'checked')
                    }
                </script>

                <?php

                /*******************************
                 * COUNTRY TYPE
                 ******************************/
                if ( $default_map_settings['type'] === 'country' ) :

                    $country_list = Disciple_Tools_Mapping_Queries::get_countries();

                    ?>
                    <!-- Box -->
                    <table class="widefat striped">
                        <thead>
                        <tr><th colspan="2">Select Country or Countries of Focus</th></tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <table class="widefat striped">
                                    <tr>
                                        <td>
                                        <span style="float: right;">
                                            <a class="button" style="cursor:pointer;" onclick="uncheck_all()">Uncheck All</a>
                                            <a class="button" style="cursor:pointer;"
                                               onclick="check_all()">Check All</a>
                                            <button type="submit" class="button">Save</button>
                                        </span>
                                            <strong>Select Countries</strong><br><br>
                                            <hr clear="all"/>

                                            <input type="hidden" name="type" value="country"/>
                                            <input type="hidden" name="parent" value="0"/>
                                            <fieldset>
                                                <?php
                                                foreach ( $country_list as $country ) {
                                                    echo '<input id="' . esc_attr( $country['grid_id'] ) . '" class="country-item" type="checkbox" name="children[]" value="' . esc_attr( $country['grid_id'] ) . '"';
                                                    if ( array_search( $country['grid_id'], $default_map_settings['children'] ) !== false ) {
                                                        echo 'checked';
                                                    }
                                                    echo '>' . esc_html( $country['name'] ) . '<br>';
                                                }
                                                ?>
                                                <hr clear="all">
                                                <span style="float: right;">
                                                <a class="button" style="cursor:pointer;" onclick="uncheck_all()">Uncheck All</a>
                                                <a class="button" style="cursor:pointer;" onclick="check_all()">Check All</a>
                                                <button type="submit" class="button">Save</button>
                                            </span>
                                            </fieldset>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                            <td>
                                <p>Presets</p>

                                <hr>
                                <?php
                                $regions = $mm->get_countries_grouped_by_region();
                                foreach ( $regions as $key => $value ) {
                                    $country_ids = '';
                                    foreach ( $value['countries'] as $country ) {
                                        if ( ! empty( $country_ids ) ) {
                                            $country_ids .= ',';
                                        }
                                        $country_ids .= $country['grid_id'];
                                    }
                                    echo '<a id="' . esc_attr( $key ) . '" style="cursor:pointer;" onclick="check_region([' . esc_attr( $country_ids ) . ']);jQuery(this).append(\' &#x2714;\');">' . esc_html( $value['name'] ) . '</a><br>';
                                }

                                ?>
                            </td>
                        </tr>
                        </tbody>
                    </table>

                    <br>
                    <!-- End Box -->
                <?php endif; // end country selection

                /*******************************
                 * STATE TYPE
                 ******************************/
                if ( $default_map_settings['type'] === 'state' ) :

                    // create select
                    $country_list = Disciple_Tools_Mapping_Queries::get_countries();

                    ?>
                    <table class="widefat striped">
                        <thead>
                        <tr><th colspan="2">Select Country</th></tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <select name="parent"><option></option><option>-------------</option>
                                    <?php
                                    foreach ( $country_list as $result ) {
                                        echo '<option value="' . esc_attr( $result['grid_id'] ) . '" ';
                                        if ( $default_map_settings['parent'] === (int) $result['grid_id'] ) {
                                            echo 'selected';
                                        }
                                        echo '>' . esc_html( $result['name'] ) . '</option>';
                                    }
                                    ?>
                                </select>
                                <button type="submit" class="button">Select</button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                    <br>


                    <?php
                    // if country selection is made
                    if ( $default_map_settings['parent'] ) :

                        $country_id = $default_map_settings['parent'];
                        $parent = Disciple_Tools_Mapping_Queries::get_by_grid_id( $country_id );
                        $state_list = Disciple_Tools_Mapping_Queries::get_children_by_grid_id( $country_id );

                        ?>
                        <!-- Box -->
                        <table class="widefat striped">
                            <thead>
                            <tr>
                                <th colspan="2">
                                    <strong>Select States for <?php echo esc_html( $parent['name'] ) ?? '?' ?></strong>
                                    <span style="float: right;">
                                <a class="button" style="cursor:pointer;" onclick="uncheck_all()">Uncheck All</a>
                                <a class="button" style="cursor:pointer;" onclick="check_all()">Check All</a>
                                <button type="submit" class="button">Save</button>
                            </span>
                                </th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td>
                                    <fieldset>
                                        <?php
                                        foreach ( $state_list as $value ) {
                                            echo '<input id="' . esc_attr( $value['grid_id'] ) . '" class="country-item" type="checkbox" name="children[]" value="' . esc_attr( $value['grid_id'] ) . '"';
                                            if ( array_search( $value['grid_id'], $default_map_settings['children'] ) !== false ) {
                                                echo 'checked';
                                            }
                                            echo '>' . esc_html( $value['name'] ) . '<br>';
                                        }
                                        ?>
                                    </fieldset>
                                </td>
                            </tr>
                            </tbody>
                            <tfoot>
                            <tr>
                                <td><span style="float: right;"><button type="submit" class="button">Save</button></span>
                                </td>
                            </tr>
                            </tfoot>
                        </table>
                        <br>
                        <!-- End Box -->
                    <?php endif; ?>
                <?php endif; ?>
            </form>
            <?php // End form

            dt_write_log( 'END' );
        }

        public function box_mapping_focus_instructions() {

            $list = DT_Mapping_Module::instance()->default_map_short_list();

            ?>
            <!-- Box -->
            <table class="widefat striped">
                <thead>
                <tr><th>Current Selection</th></tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <?php
                        if ( is_array( $list ) ) {
                            foreach ( $list as $key => $value ) {
                                echo esc_attr( $value ) . '<br>';
                            }
                        }
                        ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <!-- End Box -->
            <br>
            <!-- Box -->
            <table class="widefat striped">
                <thead>
                <tr><th>Instructions</th></tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <p>You can select World, Country, or State level focus for the mapping. By selecting the most
                            specific region of focus, you optimize the performance of the site load and various drop
                            down lists throughout the site.
                        </p>
                    </td>
                </tr>
                </tbody>
            </table>
            <!-- End Box -->
            <br>

            <?php
        }

        public function box_polygons_select_mirror() {

            /**
             * https://storage.googleapis.com/disciple-tools-maps/
             * https://raw.githubusercontent.com/DiscipleTools/location-grid-project/master/
             * https://s3.amazonaws.com/mapping-source/
             */
            $mirror_list = [
                'google' => [
                    'key'   => 'google',
                    'label' => 'Google',
                    'url'   => 'https://storage.googleapis.com/location-grid-mirror-v2/',
                ],
                'amazon' => [
                    'key'   => 'amazon',
                    'label' => 'Amazon',
                    'url'   => 'https://location-grid-mirror-v2.s3.amazonaws.com/',
                ],
                'other'  => [
                    'key'   => 'other',
                    'label' => 'Other',
                    'url'   => '',
                ],
            ];

            // process post action
            if ( isset( $_POST['source'] )
                 && ( isset( $_POST['_wpnonce'] )
                      && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'set_polygon_mirror' . get_current_user_id() ) )
            ) {

                $selection_key = sanitize_text_field( wp_unslash( $_POST['source'] ) );

                if ( $selection_key === 'other' && ! empty( $_POST['other_value'] ) ) { // must be set to other and have a url
                    $url = trailingslashit( sanitize_text_field( wp_unslash( $_POST['other_value'] ) ) );
                    if ( 'https://' === substr( $url, 0, 8 ) ) { // must begin with https
                        $array = [
                            'key'   => 'other',
                            'label' => 'Other',
                            'url'   => $url,
                        ];
                        update_option( 'dt_location_grid_mirror', $array, true );
                    }
                } elseif ( $selection_key !== 'other' ) {
                    $array = [
                        'key'   => $selection_key,
                        'label' => $mirror_list[$selection_key]['label'],
                        'url'   => $mirror_list[$selection_key]['url'],
                    ];
                    update_option( 'dt_location_grid_mirror', $array, true );
                }
            }

            $mirror = dt_get_location_grid_mirror();

            set_error_handler( [ $this, 'warning_handler' ], E_WARNING );
            $list = file_get_contents( $mirror['url'] . 'low/1.geojson' );
            restore_error_handler();

            if ( $list ) {
                $status_class = 'connected';
                $message = 'Successfully connected to selected source.';
            } else {
                $status_class = 'not-connected';
                $message = 'MIRROR SOURCE NOT AVAILABLE';
            }

            ?>
            <!-- Box -->

            <form method="post">
                <table class="widefat striped">
                    <thead>
                    <th>Set the Mirror Source for Mapping Polygons</th>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?php wp_nonce_field( 'set_polygon_mirror' . get_current_user_id() ); ?>

                            <p><input type="radio" id="google" name="source"
                                      value="google" <?php echo ( isset( $mirror['key'] ) && $mirror['key'] === 'google' ) ? 'checked' : '' ?>><label
                                    for="google"><?php echo esc_html( $mirror_list['google']['label'] ) ?></label>
                            </p>
                            <p><input type="radio" id="amazon" name="source"
                                      value="amazon" <?php echo ( isset( $mirror['key'] ) && $mirror['key'] === 'amazon' ) ? 'checked' : '' ?>><label
                                    for="amazon"><?php echo esc_html( $mirror_list['amazon']['label'] ) ?></label>
                            </p>
                            <p><input type="radio" id="other" name="source"
                                      value="other" <?php echo ( isset( $mirror['key'] ) && $mirror['key'] === 'other' ) ? 'checked' : '' ?>>
                                <input type="text" style="width:50em;"
                                       placeholder="add full url of your custom mirror. Must begin with https."
                                       name="other_value"
                                       value="<?php echo ( $mirror['key'] === 'other' ) ? esc_url_raw( $mirror['url'] ) : ''; ?>"/>
                                (see Custom Mirror Note below)

                            </p>
                            <p>
                                <button type="submit" class="button">Update</button>
                            </p>

                            <p id="reachable_source" class="<?php echo esc_attr( $status_class ) ?>">
                                <?php echo esc_html( $message ); ?>
                            </p>

                            <p>
                                <strong>Custom Mirror Note:</strong>
                                <em>
                                    Note: The custom mirror option allows you to download the polygon source repo (<a
                                        href="https://github.com/DiscipleTools/location-grid-project/">GitHub Location Grid Project</a>) and install
                                    this folder to your own mirror. You will be responsible for syncing occasional
                                    updates to the folder. But this allows you to obscure traffic to these default mirrors, if you
                                    have security concerns with from your country.
                                </em>
                            </p>
                            <p>
                                <strong>Other Notes:</strong><br>
                                <em>The polygons that make up of the boarders for each country, state, and county are a
                                    significant amount of data. Mapping has broken these up into individual files that are stored at
                                    various mirror locations. You can choose the mirror that works for you and your country, or
                                    you can host your own mirror for security reasons.
                                </em>
                            </p>

                        </td>
                    </tr>
                    </tbody>
                </table>
            </form>
            <br>
            <!-- End Box -->
            <?php
        }

        public function box_levels() {
            global $wpdb;
            $location_grid_count = $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->dt_location_grid" );
            $disabled = $location_grid_count > self::FULL_GRID_MIN_COUNT;

            ?>
            <!-- Box -->
            <table class="widefat striped">
                <thead>
                <tr>
                    <th><p style="max-width:450px"></p>
                        <h3>Full Location Grid Database Install</h3>
                        <p>
                            By default, administrative levels 0-2 are installed in the Disciple.Tools system, if available for the country. This means that level 0 (country),
                            level 1 (state), and level 2 (county or province or delegation) is already installed. But some countries have lower level administrative divisions
                            (levels 3, 4, 5). Installing administrative levels will increase the database from 50k records to 380k records
                        </p>
                        <hr>
                      <?php if ( $disabled ) : ?>
                          <p><strong>All lower levels are already installed</strong></p>
                      <?php elseif ( !self::can_change_grid() ) : ?>
                          <p><strong>This location grid is shared by all sites. Only network administrators can install more levels.</strong></p>
                      <?php else : ?>
                        <p><a class="button" id="upgrade_button" href="<?php echo esc_url( trailingslashit( admin_url() ) ) ?>admin.php?page=<?php echo esc_attr( $this->token ) ?>&tab=levels&loop=true&start_nonce=<?php echo esc_attr( wp_create_nonce( 'dt_levels_upgrade' ) ) ?>" disabled="true">Upgrade Away!</a></p>
                        <p id="show_message">LEAVE THIS PAGE OPEN UNTIL YOU SEE "FINISHED"</p>
                      <?php endif; ?>
                    </th>
                </tr>
                </thead>
                <tbody>
                <?php
                /* disable button */
                $is_starting = isset( $_GET['loop'], $_GET['start_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['start_nonce'] ) ), 'dt_levels_upgrade' );
                $is_running = isset( $_GET['loop'], $_GET['step'], $_GET['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'loop' . get_current_user_id() );
                if ( !$is_starting && !$is_running ) {
                    $this->stop_waiting();
                }
                /* Start loop & add spinner */
                if ( isset( $_GET['loop'], $_GET['start_nonce'] ) && ! isset( $_GET['step'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['start_nonce'] ) ), 'dt_levels_upgrade' ) ) {
                    ?>
                    <tr>
                        <td><img src="<?php echo esc_url( get_theme_file_uri() ) ?>/spinner.svg" width="30px" alt="spinner" /></td>
                    </tr>
                    <script type="text/javascript">
                        function nextpage() {
                            location.href = "<?php echo esc_url( admin_url() ) ?>admin.php?page=<?php echo esc_attr( $this->token )  ?>&tab=levels&loop=true&step=1&nonce=<?php echo esc_attr( wp_create_nonce( 'loop'.get_current_user_id() ) ) ?>";
                        }
                        setTimeout( "nextpage()", 1500 );
                    </script>
                    <?php
                }

                /* Loop */
                if ( isset( $_GET['loop'], $_GET['step'], $_GET['nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'loop'.get_current_user_id() ) ) {
                    $step = sanitize_text_field( wp_unslash( $_GET['step'] ) );
                    $this->run_loop( $step );
                }

                ?>
                </tbody>
            </table>


            <?php
        }

        public function run_loop( $step ){
            if ( !self::can_change_grid() ) {
                echo esc_html( 'Only network administrators can change locations shared by all sites.' );
                $this->stop_waiting();
                return;
            }
            $func = 'process_step_' . $step;
            $result = false;
            if ( method_exists( $this, $func ) ){
                $result = $this->$func();
            }
            if ( $result && !is_wp_error( $result ) ) {
                ?>
                <?php foreach ( $this->steps as $index => $label ) :
                    if ( $index <= $step ) : ?>
                        <tr>
                            <td><?php echo esc_html( $label ) ?></td>
                        </tr>
                    <?php endif;
                endforeach; ?>
                <?php if ( $step < count( $this->steps ) - 1 ) : ?>
                    <tr>
                        <td><img src="<?php echo esc_url( get_theme_file_uri() ) ?>/spinner.svg" width="30px" alt="spinner" /></td>
                    </tr>
                    <script type="text/javascript">
                        function nextpage() {
                            location.href = "<?php echo esc_url( admin_url() ) ?>admin.php?page=<?php echo esc_attr( $this->token )  ?>&tab=levels&loop=true&step=<?php echo esc_attr( $step + 1 ) ?>&nonce=<?php echo esc_attr( wp_create_nonce( 'loop'.get_current_user_id() ) ) ?>";
                        }
                        setTimeout( "nextpage()", 1500 );
                    </script>
                <?php endif; ?>
                <?php
            } else {
                ?>
                Ooops. Error found. Step <?php echo esc_html( $step ); ?><br>
                <?php
                echo esc_html( is_wp_error( $result ) ? $result->get_error_message() : '' );
                $this->stop_waiting();
            }
        }

        private function stop_waiting(){
            ?>
            <script>
                jQuery(document).ready(function(){
                    jQuery('#upgrade_button').removeAttr('disabled')
                    jQuery('#show_message').hide()
                })
            </script>
            <?php
        }
        public $steps = [
            '', // 0
            'Create staging tables', // 1
            'Upload batch 1 of 12 records',
            'Upload batch 2 of 12 records',
            'Upload batch 3 of 12 records',
            'Upload batch 4 of 12 records',
            'Upload batch 5 of 12 records',
            'Upload batch 6 of 12 records',
            'Upload batch 7 of 12 records',
            'Upload batch 8 of 12 records',
            'Upload batch 9 of 12 records',
            'Upload batch 10 of 12 records',
            'Upload batch 11 of 12 records',
            'Upload batch 12 of 12 records',
            'Migrate custom records',
            'Swap live with new database',
            'Update post records',
            'Finished!'
        ];

        public function process_step_1() {
            global $wpdb;
            dt_write_log( __METHOD__ );
            $wpdb->query("
                DROP TABLE IF EXISTS `{$wpdb->prefix}dt_location_grid_upgrade`
            ");
            $result = $wpdb->query("
            CREATE TABLE `{$wpdb->prefix}dt_location_grid_upgrade` (
                  `grid_id` bigint(20) NOT NULL AUTO_INCREMENT,
                  `name` varchar(200) NOT NULL DEFAULT '',
                  `level` float DEFAULT NULL,
                  `level_name` varchar(7) DEFAULT NULL,
                  `country_code` varchar(10) DEFAULT NULL,
                  `admin0_code` varchar(10) DEFAULT NULL,
                  `parent_id` bigint(20) DEFAULT NULL,
                  `admin0_grid_id` bigint(20) DEFAULT NULL,
                  `admin1_grid_id` bigint(20) DEFAULT NULL,
                  `admin2_grid_id` bigint(20) DEFAULT NULL,
                  `admin3_grid_id` bigint(20) DEFAULT NULL,
                  `admin4_grid_id` bigint(20) DEFAULT NULL,
                  `admin5_grid_id` bigint(20) DEFAULT NULL,
                  `longitude` float DEFAULT NULL,
                  `latitude` float DEFAULT NULL,
                  `north_latitude` float DEFAULT NULL,
                  `south_latitude` float DEFAULT NULL,
                  `east_longitude` float DEFAULT NULL,
                  `west_longitude` float DEFAULT NULL,
                  `population` bigint(20) NOT NULL DEFAULT '0',
                  `modification_date` date DEFAULT NULL,
                  `alt_name` varchar(200) DEFAULT NULL,
                  `alt_population` bigint(20) DEFAULT '0',
                  `is_custom_location` tinyint(1) NOT NULL DEFAULT '0',
                  `alt_name_changed` tinyint(1) NOT NULL DEFAULT '0',
                  PRIMARY KEY (`grid_id`),
                  KEY `level` (`level`),
                  KEY `latitude` (`latitude`),
                  KEY `longitude` (`longitude`),
                  KEY `admin0_code` (`admin0_code`),
                  KEY `parent_id` (`parent_id`),
                  KEY `country_code` (`country_code`),
                  KEY `north_latitude` (`north_latitude`),
                  KEY `south_latitude` (`south_latitude`),
                  KEY `west_longitude` (`east_longitude`),
                  KEY `east_longitude` (`west_longitude`),
                  KEY `admin0_grid_id` (`admin0_grid_id`),
                  KEY `admin1_grid_id` (`admin1_grid_id`),
                  KEY `admin2_grid_id` (`admin2_grid_id`),
                  KEY `admin3_grid_id` (`admin3_grid_id`),
                  KEY `admin4_grid_id` (`admin4_grid_id`),
                  KEY `admin5_grid_id` (`admin5_grid_id`),
                  KEY `level_name` (`level_name`),
                  KEY `population` (`population`),
                  FULLTEXT KEY `name` (`name`),
                  FULLTEXT KEY `alt_name` (`alt_name`)
                ) ENGINE=InnoDB AUTO_INCREMENT=1003867580 DEFAULT CHARSET=utf8;
            ");
            if ( $result === false ) {
                return new WP_Error( __METHOD__, 'Did not create table', [ 'error', $result ] );
            }

            return true;
        }
        // The full location grid has a few more standard locations than this.
        const FULL_GRID_MIN_COUNT = 386000;

        public function retrieve_grid_file( $file_name ) {
            $dir = wp_upload_dir();
            $mirror_source = dt_get_theme_data_url();
            $uploads_dir = trailingslashit( $dir['basedir'] );
            $full_zip_mirror_url = $mirror_source . 'location_grid/'.$file_name.'.tsv.zip';
            $full_unzipped_mirror_url = $mirror_source . 'location_grid/'.$file_name.'.tsv';
            $local_zip_path = $uploads_dir . 'location_grid_download/'.$file_name.'.tsv.zip';
            $local_unzipped_path = $uploads_dir . 'location_grid_download/'.$file_name.'.tsv';
            $local_download_dir_path = $uploads_dir . 'location_grid_download';

            if ( file_exists( $uploads_dir . 'location_grid_download' ) ) {
                $scan = array_diff( scandir( $uploads_dir . 'location_grid_download' ), array( '.', '..' ) );
                foreach ( $scan as $f ) {
                    if ( is_dir( $uploads_dir . 'location_grid_download/' . $f ) ) {
                        rmdir( $uploads_dir . 'location_grid_download/' . $f );
                    } else {
                        unlink( $uploads_dir . 'location_grid_download/' . $f );
                    }
                }
            }
            if ( file_exists( $uploads_dir . 'location_grid_download' ) ) {
                rmdir( $uploads_dir . 'location_grid_download' );
            }

            if ( ! file_exists( $uploads_dir . 'location_grid_download' ) ) {
                mkdir( $uploads_dir . 'location_grid_download' );
            }
            if ( file_exists( $local_zip_path ) ) {
                unlink( $local_zip_path );
            }
            if ( file_exists( $local_unzipped_path ) ) {
                unlink( $local_unzipped_path );
            }

            // pass 1
            if ( class_exists( 'ZipArchive' ) ) { // if ZipArchive enabled on server

                $zip_resource = fopen( $local_zip_path, 'w' );

                $ch_start = curl_init();
                curl_setopt( $ch_start, CURLOPT_URL, $full_zip_mirror_url );
                curl_setopt( $ch_start, CURLOPT_FAILONERROR, true );
                curl_setopt( $ch_start, CURLOPT_HEADER, 0 );
                curl_setopt( $ch_start, CURLOPT_FOLLOWLOCATION, true );
                curl_setopt( $ch_start, CURLOPT_AUTOREFERER, true );
                curl_setopt( $ch_start, CURLOPT_BINARYTRANSFER, true );
                curl_setopt( $ch_start, CURLOPT_TIMEOUT, 30 );
                curl_setopt( $ch_start, CURLOPT_SSL_VERIFYHOST, 0 );
                curl_setopt( $ch_start, CURLOPT_SSL_VERIFYPEER, 0 );
                curl_setopt( $ch_start, CURLOPT_FILE, $zip_resource );
                $page = curl_exec( $ch_start );
                if ( !$page )
                {
                    error_log( 'Error :- '.curl_error( $ch_start ) );
                }
                curl_close( $ch_start );

                $zip = new ZipArchive();
                if ( $zip->open( $local_zip_path ) === true ) {
                    $zip->extractTo( $local_download_dir_path );
                    $expected = $zip->statName( $file_name . '.tsv' );
                    $zip->close();
                    // some PHP versions don't report damaged data
                    if ( file_exists( $local_unzipped_path ) && ( !$expected || hash_file( 'crc32b', $local_unzipped_path ) !== sprintf( '%08x', $expected['crc'] & 0xffffffff ) ) ) {
                        unlink( $local_unzipped_path );
                    }
                } else {
                    error_log( 'Error :- Unable to open the Zip File' );
                }
            }

            // pass 2
            if ( ! file_exists( $local_unzipped_path ) ) {
                $zip_resource = fopen( $local_unzipped_path, 'w' );

                $ch_start = curl_init();
                curl_setopt( $ch_start, CURLOPT_URL, $full_unzipped_mirror_url );
                curl_setopt( $ch_start, CURLOPT_FAILONERROR, true );
                curl_setopt( $ch_start, CURLOPT_HEADER, 0 );
                curl_setopt( $ch_start, CURLOPT_FOLLOWLOCATION, true );
                curl_setopt( $ch_start, CURLOPT_AUTOREFERER, true );
                curl_setopt( $ch_start, CURLOPT_BINARYTRANSFER, true );
                curl_setopt( $ch_start, CURLOPT_TIMEOUT, 30 );
                curl_setopt( $ch_start, CURLOPT_SSL_VERIFYHOST, 0 );
                curl_setopt( $ch_start, CURLOPT_SSL_VERIFYPEER, 0 );
                curl_setopt( $ch_start, CURLOPT_FILE, $zip_resource );
                $page = curl_exec( $ch_start );
                if ( !$page )
                {
                    error_log( 'Error :- '.curl_error( $ch_start ) );
                }
                curl_close( $ch_start );
                fclose( $zip_resource );
                if ( !$page ) {
                    // an interrupted download leaves part of the file
                    unlink( $local_unzipped_path );
                    return new WP_Error( __METHOD__, 'Failed to download ' . $file_name );
                }
            }

            clearstatcache();
            if ( !file_exists( $local_unzipped_path ) || filesize( $local_unzipped_path ) === 0 ) {
                return new WP_Error( __METHOD__, 'Failed to download ' . $file_name );
            }
            return $local_unzipped_path;
        }
        public function process_step_2() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_0' ) );
        }
        public function process_step_3() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_1' ) );
        }
        public function process_step_4() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_2' ) );
        }
        public function process_step_5() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_3' ) );
        }
        public function process_step_6() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_4' ) );
        }
        public function process_step_7() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_5' ) );
        }
        public function process_step_8() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_6' ) );
        }
        public function process_step_9() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_7' ) );
        }
        public function process_step_10() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_8' ) );
        }
        public function process_step_11() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_9' ) );
        }
        public function process_step_12() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_10' ) );
        }
        public function process_step_13() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_11' ) );
        }
        public function process_step_14() {
            dt_write_log( __METHOD__ );
            return $this->install_upgrade_db_file( $this->retrieve_grid_file( 'dt_full_location_grid_12' ) );
        }
        public function process_step_15() {
            dt_write_log( __METHOD__ );
            global $wpdb;
            // the step can run again after an interruption
            $wpdb->query( "DELETE FROM {$wpdb->prefix}dt_location_grid_upgrade WHERE grid_id >= 1000000000" );
            $copied = $wpdb->query("
                INSERT INTO {$wpdb->prefix}dt_location_grid_upgrade
                SELECT * FROM $wpdb->dt_location_grid WHERE grid_id >= 1000000000
            ");
            if ( $copied === false && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->dt_location_grid ) ) ) ) {
                return new WP_Error( __METHOD__, 'Failed to copy the custom locations' );
            }
            // keep the names and populations an admin changed on standard locations
            $names = $wpdb->query( "
                UPDATE {$wpdb->prefix}dt_location_grid_upgrade s
                INNER JOIN $wpdb->dt_location_grid l ON l.grid_id = s.grid_id
                SET s.alt_name = l.alt_name, s.alt_name_changed = l.alt_name_changed
                WHERE s.grid_id < 1000000000 AND l.alt_name IS NOT NULL AND BINARY l.alt_name <> BINARY l.name
            " );
            $populations = $wpdb->query( "
                UPDATE {$wpdb->prefix}dt_location_grid_upgrade s
                INNER JOIN $wpdb->dt_location_grid l ON l.grid_id = s.grid_id
                SET s.alt_population = l.alt_population
                WHERE s.grid_id < 1000000000 AND l.alt_population IS NOT NULL AND l.alt_population <> l.population
            " );
            if ( $copied !== false && ( $names === false || $populations === false ) ) {
                return new WP_Error( __METHOD__, 'Failed to copy the edited names and populations' );
            }

            return true;
        }
        public function process_step_16() {
            dt_write_log( __METHOD__ );
            global $wpdb;
            $new_table = $wpdb->prefix . 'dt_location_grid_upgrade';
            $old_table = $wpdb->prefix . 'dt_location_grid_old';
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $has_new_table = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $new_table ) ) );
            if ( !$has_new_table && (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$wpdb->dt_location_grid` WHERE grid_id < 1000000000" ) > self::FULL_GRID_MIN_COUNT ){
                // the swap ran already
                return true;
            }
            $new_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$new_table`" );
            $new_standard_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$new_table` WHERE grid_id < 1000000000" );
            $live_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$wpdb->dt_location_grid`" );
            if ( $new_standard_count <= self::FULL_GRID_MIN_COUNT || $new_count < $live_count ){
                return new WP_Error( __METHOD__, 'The new location grid is incomplete, so the current one was not replaced.' );
            }
            $has_live_table = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->dt_location_grid ) ) );
            // both renames happen together, so there is always a live table
            $wpdb->query( "DROP TABLE IF EXISTS `$old_table`" );
            $rename_live = $has_live_table ? "`$wpdb->dt_location_grid` TO `$old_table`," : '';
            $renamed = $wpdb->query( "RENAME TABLE $rename_live `$new_table` TO `$wpdb->dt_location_grid`" );
            if ( $renamed === false ){
                return new WP_Error( __METHOD__, 'The location grid could not be replaced.' );
            }
            $wpdb->query( "DROP TABLE IF EXISTS `$old_table`" );
            // phpcs:enable
            $wpdb->query( "UPDATE $wpdb->dt_location_grid SET level = '0' WHERE level is NULL AND level_name = 'admin0'" );
            return true;
        }
        public function process_step_17() {
            dt_write_log( __METHOD__ );
            $dir = wp_upload_dir();
            $uploads_dir = trailingslashit( $dir['basedir'] );
            if ( file_exists( $uploads_dir . 'location_grid_download' ) ) {
                $scan = array_diff( scandir( $uploads_dir . 'location_grid_download' ), array( '.', '..' ) );
                foreach ( $scan as $f ) {
                    if ( is_dir( $uploads_dir . 'location_grid_download/' . $f ) ) {
                        rmdir( $uploads_dir . 'location_grid_download/' . $f );
                    } else {
                        unlink( $uploads_dir . 'location_grid_download/' . $f );
                    }
                }
            }
            if ( file_exists( $uploads_dir . 'location_grid_download' ) ) {
                rmdir( $uploads_dir . 'location_grid_download' );
            }
            return true;
        }

        public function install_upgrade_db_file( $file ) {
            global $wpdb;
            if ( is_wp_error( $file ) ) {
                return $file;
            }
            $fp = fopen( $file, 'r' );
            $row_count = 0;

            $query = "INSERT IGNORE INTO `{$wpdb->prefix}dt_location_grid_upgrade` VALUES ";

            $count = 0;
            while ( ! feof( $fp ) ) {
                $line = fgets( $fp, 2048 );
                $count++;

                $data = str_getcsv( $line, "\t" );

                $data_sql = $this->dt_array_to_sql( $data );

                if ( isset( $data[24] ) ) {
                    $row_count++;
                    $query .= " ( $data_sql ), ";
                }
                if ( $count === 500 ) {
                    $query .= ';';
                    $query = str_replace( ', ;', ';', $query ); //remove last comma
                    $result = $wpdb->query( $query );  //phpcs:ignore
                    if ( $result === false ) {
                        return new WP_Error( __METHOD__ . ': Inside 500 Count', 'Failed query', [ 'error', $result ] );
                    }
                    $query = "INSERT IGNORE INTO `{$wpdb->prefix}dt_location_grid_upgrade` VALUES ";
                    $count = 0;
                }
            }
            if ( strpos( $query, '(' ) !== false ) {
                //add the last queries
                $query .= ';';
                $query = str_replace( ', ;', ';', $query ); //remove last comma
                $result = $wpdb->query( $query );  //phpcs:ignore
                if ( $result === false ) {
                    return new WP_Error( __METHOD__, 'Failed query 2', [ 'error', $result ] );
                }
            }
            if ( $row_count === 0 ) {
                return new WP_Error( __METHOD__, 'No locations found in the downloaded file' );
            }

            return true;
        }

        public function dt_array_to_sql( $values ) {
            if ( empty( $values ) ) {
                return 'NULL';
            }
            foreach ( $values as &$val ) {
                if ( '\N' === $val || empty( $val ) ) {
                    $val = 'NULL';
                } else {
                    $val = "'" . esc_sql( trim( $val ) ) . "'";
                }
            }
            return implode( ',', $values );
        }

        public function box_population_division() {
            // process post action
            if ( isset( $_POST['population_division'] )
                && ( isset( $_POST['_wpnonce'] )
                    && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'population_division' . get_current_user_id() ) ) ) {
                $new = (int) sanitize_text_field( wp_unslash( $_POST['population_division'] ) );
                update_option( 'dt_mapping_module_population', $new, false );
            }
            $population_division = get_option( 'dt_mapping_module_population' );
            if ( empty( $population_division ) ) {
                update_option( 'dt_mapping_module_population', 5000, false );
                $population_division = 5000;
            }
            ?>
            <!-- Box -->
            <form method="post">
                <table class="widefat striped">
                    <thead>
                    <tr><th>Groups Per Population</th></tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            <?php wp_nonce_field( 'population_division' . get_current_user_id() ); ?>
                            <label for="population_division">Size of population for each group: </label>
                            <input type="number" class="text" id="population_division" name="population_division"
                                   value="<?php echo esc_attr( $population_division ); ?>"/>
                            <button type="submit" class="button">Update</button>
                            <p><em>Default is a population of 5,000 for each group. This must be a number and must not
                                    be blank. </em></p>

                        </td>
                    </tr>
                    </tbody>
                </table>
            </form>
            <br>
            <!-- End Box -->
            <?php
        }

        public function box_location_grids() {
            global $dt_mapping;
            ?>
            <table class="widefat striped">
                <thead>
                    <tr><th>Select a location to Edit</th></tr>
                </thead>
                <tbody>
                <tr>
                    <td id="location_grids"><img id="spinner" src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" /></td>
                </tr>
                </tbody>
            </table>

            <div style="display: none" id="location-data">
                <h4>Update <span class="location-name-title"></span>
                    <img id="update-location-spinner" src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="20px" style="display: none" />
                </h4>
                <table  class="widefat striped" style="width: min-content">
                    <tr>
                        <td>Name</td>
                        <td><input type="text" id="location-name" value=""></td>
                        <td><a class="button update-button" data-field="name">Update</a></td>
                        <td><a class="button reset-button" data-field="name">Reset</a></td>
                    </tr>
                    <tr>
                        <td>Population</td>
                        <td><input type="text" id="location-population" value=""></td>
                        <td><a class="button update-button" data-field="population">Update</a></td>
                        <td><a class="button reset-button" data-field="population">Reset</a></td>
                    </tr>
                    <tr>
                        <td>Latitude</td>
                        <td><input type="text" id="location-latitude" value=""></td>
                        <td><a class="button update-button" data-field="latitude">Update</a></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Longitude</td>
                        <td><input type="text" id="location-longitude" value=""></td>
                        <td><a class="button update-button" data-field="longitude">Update</a></td>
                        <td></td>
                    </tr>
                </table>
            </div>
            <br>
            <h4>Locations Under <span class="location-name-title"></h4>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Population</th>
                        <th>ID</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="list_results">
                </tbody>
            </table>
            <div id="add-new-location-section">
                <h4>Add New Location Under <span class="location-name-title"></span>
                    <img id="new-location-spinner" src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="20px" style="display: none" />
                </h4>
                <table class="widefat striped new_location_table">
                    <tr>
                        <td style="width:150px;">Name</td>
                        <td><input id="new_name" value="" /></td>
                    </tr>
                    <tr>
                        <td>Population (optional)</td>
                        <td><input id="new_population" value="" /></td>
                    </tr>
                    <tr>
                        <td>Latitude (optional)</td>
                        <td><input id="new_latitude" value="" /></td>
                    </tr>
                    <tr>
                        <td>Longitude (optional)</td>
                        <td><input id="new_longitude" value="" /></td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <button type="button" id="save-sub-location-button" class="button" >Save</button>
                        </td>
                    </tr>
                </table>
            </div>


            <script>
                let current = {}
                window.DRILLDOWN.location_grids = function (grid_id, a, selection) {
                    current = selection
                    let list_results = jQuery('#list_results')

                    list_results.empty()

                    jQuery.each( selection.list, function (i, v) {
                        var row =
                        `<tr>
                            <td>
                                <a class="open_next_drilldown"
                                    data-parent="${window.lodash.escape( v.parent_id )}"
                                    data-grid_id="${window.lodash.escape( v.grid_id )}"
                                    style="cursor: pointer;">${window.lodash.escape( v.name )}
                                </a>
                            </td>
                            <td>${window.lodash.escape( v.population_formatted )}</td>
                            <td>${window.lodash.escape( v.grid_id )}</td>
                            <td>`;
                            if( v.is_custom_location === "1" ) {
                                row += `<a class="button delete-button" data-grid_id="${window.lodash.escape( v.grid_id ) }">Delete</a>`;
                            }
                        row += `</td>
                            </tr>`;
                        list_results.append( row );
                    })

                    function delete_sublocation( grid_id ) {
                            let options = {
                            type: 'POST',
                            contentType: 'application/json; charset=utf-8',
                            dataType: 'json',
                            url: `<?php echo esc_url_raw( rest_url() )  ?>dt/v1/mapping_module/delete_sublocation`,
                            beforeSend: xhr => {
                                xhr.setRequestHeader('X-WP-Nonce', '<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ) ?>');
                            }
                        }
                        if ( grid_id ) {
                            options.data = JSON.stringify( { grid_id } );
                        }
                        return jQuery.ajax(options);
                    }

                    jQuery(".delete-button").on("click", function () {
                        jQuery('#update-location-spinner').show()
                        let grid_id = jQuery( this ).data( 'grid_id' ).toString();
                        let current_id = current.selected
                        let del_sublocation = delete_sublocation( grid_id );
                        del_sublocation.done( function ( data ) {
                            DRILLDOWN.get_drill_down( 'location_grids', current_id, false );
                            jQuery('#update-location-spinner').hide();
                        }).fail( () => {
                            jQuery('#update-location-spinner').hide();
                        })
                    });

                    jQuery('.location-name-title').html(selection.selected_name)
                    if ( selection.self ){
                        jQuery('#location-data').show()
                        jQuery('#location-name').val(selection.self.name)
                        jQuery('#location-population').val(selection.self.population)
                        jQuery('#location-longitude').val(selection.self.longitude)
                        jQuery('#location-latitude').val(selection.self.latitude)
                    } else {
                        jQuery('#location-data').hide()
                    }
                    if (selection.selected !== 1 || selection.selected !== "1") {
                      jQuery('#add-new-location-section').show()
                    } else  {
                      jQuery('#add-new-location-section').hide()
                    }

                }

                jQuery(".update-button").on("click", function () {
                  jQuery('#update-location-spinner').show()
                  let field = jQuery(this).data('field')
                  let value = jQuery(`#location-${field}`).val()
                  //udate location
                  let grid_id = current.selected
                  let update = send_update({key: field, value: value, grid_id: grid_id})

                  update.done(function (data) {
                    jQuery('.location-name-title').html(value)
                    jQuery('button.geocode-link').not('.hollow')[0].innerHTML = value
                    jQuery('#update-location-spinner').hide()
                  }).fail(()=>{
                    jQuery('#update-location-spinner').hide()
                  })
                })

                jQuery(".reset-button").on("click", function () {
                  jQuery('#update-location-spinner').show()
                  let field = jQuery(this).data('field')
                  let grid_id = current.selected
                  //reset location
                  let update = send_update({key: field, reset: true, grid_id: grid_id})

                  update.done(function (data) {
                    jQuery('#update-location-spinner').hide()
                    if (data) {
                    let value = data.value
                    jQuery('.location-name-title').html(value)
                    jQuery("button[id='world']")[1].innerHTML = value
                      jQuery(`#location-${field}`).val(data.value)
                    }
                  }).fail(()=>{
                    jQuery('#update-location-spinner').hide()
                  })
                })
                jQuery(document).on('click', '.open_next_drilldown', function(){
                  let gnid = jQuery(this).data('grid_id')
                  DRILLDOWN.get_drill_down( 'location_grids', gnid, false );
                })

                jQuery('#save-sub-location-button').on('click', function () {
                    jQuery('#new-location-spinner').show()
                    let data = {}
                    data.key = 'sub_location'
                    data.grid_id = current.selected
                    data.value = {}
                    data.value.name = jQuery('#new_name').val()
                    data.value.population = jQuery('#new_population').val()
                    data.value.longitude = jQuery('#new_longitude').val()
                    data.value.latitude = jQuery('#new_latitude').val()

                    let update = send_update(data)
                    update.done(function (data) {
                      jQuery('#new-location-spinner').hide()
                      DRILLDOWN.get_drill_down( 'location_grids', current.selected, false );
                      jQuery('.new_location_table input').val('')
                    }).fail(()=>{
                      jQuery('#new-location-spinner').hide()
                    })
                })

                window.DRILLDOWN.get_drill_down('location_grids', false )
            </script>

            <?php
        }

        public function box_ipstack() {
            if ( ! class_exists( 'DT_Ipstack_API' ) ) {
                require_once( 'geocode-api/ipstack-api.php' );
            }
            DT_Ipstack_API::metabox_for_admin();
        }

        public function box_mapbox() {
            if ( ! class_exists( 'DT_Mapbox_API' ) ) {
                require_once( 'geocode-api/mapbox-api.php' );
            }
            DT_Mapbox_API::metabox_for_admin();
        }

        public function box_google_maps() {
            if ( ! class_exists( 'Disciple_Tools_Google_Geocode_API' ) ) {
                require_once( 'geocode-api/google-api.php' );
            }
            Disciple_Tools_Google_Geocode_API::metabox_for_admin();
        }

        public function get_record_count_with_no_location_meta(){
            global $wpdb;
            return $wpdb->get_var( "
                SELECT COUNT(*)
                FROM $wpdb->postmeta
                WHERE meta_key = 'location_grid'
                  AND meta_id NOT IN (
                    SELECT DISTINCT( postmeta_id_location_grid )
                    FROM $wpdb->dt_location_grid_meta
                  )
                  AND meta_value >= 100000000
                "
            );
        }
        public function get_user_count_with_no_location_meta(){
            global $wpdb;
            return $wpdb->get_var( $wpdb->prepare( "
                SELECT count(*)
                FROM $wpdb->usermeta pm
                INNER JOIN $wpdb->dt_location_grid as lg ON ( pm.meta_value = lg.grid_id )
                WHERE meta_key = %s
                AND umeta_id NOT IN (
                    SELECT DISTINCT( postmeta_id_location_grid )
                    FROM $wpdb->dt_location_grid_meta ) AND meta_value >= 100000000",
            $wpdb->prefix . 'location_grid' ) );
        }

        public function upgrade_records_with_mapbox_meta_query(){
            // Insert processing with offset
            global $wpdb;
            $geocoder = new Location_Grid_Geocoder();
            $query = $wpdb->get_results( $wpdb->prepare( "
                SELECT *
                FROM $wpdb->postmeta
                WHERE meta_key = 'location_grid'
                  AND meta_id NOT IN (
                    SELECT DISTINCT( postmeta_id_location_grid )
                    FROM $wpdb->dt_location_grid_meta
                  )
                  AND meta_value >= 100000000
                LIMIT %d",
                100
            ), ARRAY_A);

            if ( ! empty( $query ) ) {
                foreach ( $query as $row ) {
                    $grid = $geocoder->query_by_grid_id( $row['meta_value'] );
                    if ( $grid ) {
                        $location_meta_grid = [];

                        Location_Grid_Meta::validate_location_grid_meta( $location_meta_grid );
                        $location_meta_grid['post_id'] = $row['post_id'];
                        $location_meta_grid['post_type'] = get_post_type( $row['post_id'] );
                        $location_meta_grid['grid_id'] = $row['meta_value'];
                        $location_meta_grid['lng'] = $grid['longitude'];
                        $location_meta_grid['lat'] = $grid['latitude'];
                        $location_meta_grid['level'] = $grid['level_name'];
                        $location_meta_grid['label'] = $geocoder->_format_full_name( $grid );

                        $potential_error = Location_Grid_Meta::add_location_grid_meta( $row['post_id'], $location_meta_grid, $row['meta_id'] );

                        echo esc_html( $location_meta_grid['label'] ) . '<br>';
                    }
                }
            }
        }

        public function box_mapbox_post_upgrade() {
            $location_wo_meta = $this->get_record_count_with_no_location_meta()
            ?>
            <table class="widefat striped">
            <thead>
            <tr>
                <th>
                    Upgrade Contacts and Groups and Other Types (<?php echo esc_attr( $location_wo_meta ) ?>)
                    <?php if ( !empty( $location_wo_meta ) ) : ?>
                        <img class="dt-icon" src="<?php echo esc_html( get_template_directory_uri() . '/dt-assets/images/broken.svg' ) ?>"/>
                    <?php endif; ?>
                </th>
            </tr>

            </thead>
            <tbody>
            <tr>
                <td>
                    <form method="GET" action="">
                        <input type="hidden" name="page" value="<?php echo esc_attr( $this->token )  ?>" />
                        <input type="hidden" name="loop" value="1" />
                        <input type="hidden" name="tab" value="geocoding" />
                        <?php wp_nonce_field( 'upgrade_database'.get_current_user_id(), 'upgrade_database', false ) ?>
                        <p>Upgrading the non-Mapbox locations lets D.T display them in maps. Please stay on this page until the process is complete. It may take a while if you have many contacts and groups.</p>
                        <button class="button" type="submit" >Upgrade Non-Mapbox Locations</button>
                    </form>
                </td>
            </tr>

            <?php
            $loop_again = '0';
            $count = -1;
            if ( isset( $_GET['upgrade_database'] )
                && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['upgrade_database'] ) ), 'upgrade_database' . get_current_user_id() )
                && isset( $_GET['loop'] ) ) {

                $loop_again = sanitize_text_field( wp_unslash( $_GET['loop'] ) );
                $count = $location_wo_meta;

            }
            $greater_than_limit = ( $count >= 100 );

            ?>

            <?php if ( $loop_again === '1' ) : ?>
                <tr>
                    <td>
                        <strong>Processing ( <?php echo esc_attr( $count ) ?> ) </strong><br>
                        <span><img src="<?php echo esc_url( trailingslashit( get_stylesheet_directory_uri() ) ) ?>spinner.svg" width="22px" alt="spinner "/></span><br>
                        <?php

                        $this->upgrade_records_with_mapbox_meta_query();


                        ?>
                        <script type="text/javascript">
                            function nextpage() {
                                location.href = "<?php echo esc_url( admin_url() ) ?>admin.php?page=dt_mapping_module&tab=geocoding&upgrade_database=<?php echo esc_attr( wp_create_nonce( 'upgrade_database'. get_current_user_id() ) ) ?>&loop=<?php echo esc_attr( $greater_than_limit ) ?>";
                            }
                            setTimeout( "nextpage()", 1500 );
                        </script>
                    <td>
                <tr>
            <?php endif; // loop_again ?>

            </tbody>
            </table>
            <?php
        }


        public function upgrade_users_with_mapbox_meta_query(){
            // Insert processing with offset
            global $wpdb;
            $geocoder = new Location_Grid_Geocoder();
            $query = $wpdb->get_results( $wpdb->prepare( "
                SELECT *
                FROM $wpdb->usermeta
                WHERE meta_key = %s
                AND umeta_id NOT IN (
                    SELECT DISTINCT( postmeta_id_location_grid )
                    FROM $wpdb->dt_location_grid_meta)
                AND meta_value >= 100000000
                LIMIT %d",
                $wpdb->prefix . 'location_grid',
                100
            ), ARRAY_A);
            if ( ! empty( $query ) ) {
                foreach ( $query as $row ) {
                    $grid = $geocoder->query_by_grid_id( $row['meta_value'] );
                    if ( $grid ) {
                        $location_meta_grid = [];

                        Location_Grid_Meta::validate_location_grid_meta( $location_meta_grid );
                        $location_meta_grid['post_id'] = $row['user_id'];
                        $location_meta_grid['post_type'] = 'users';
                        $location_meta_grid['grid_id'] = $row['meta_value'];
                        $location_meta_grid['lng'] = $grid['longitude'];
                        $location_meta_grid['lat'] = $grid['latitude'];
                        $location_meta_grid['level'] = $grid['level_name'];
                        $location_meta_grid['label'] = $geocoder->_format_full_name( $grid );

                        $potential_error = Location_Grid_Meta::add_user_location_grid_meta( $row['user_id'], $location_meta_grid, $row['umeta_id'] );

                        echo esc_html( $location_meta_grid['label'] ) . '<br>';
                    }
                }
            }
        }

        public function box_mapbox_user_upgrade() {
            $location_wo_meta = $this->get_user_count_with_no_location_meta();
            ?>
            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Upgrade Users (<?php echo esc_attr( $location_wo_meta ) ?>)
                        <?php if ( !empty( $location_wo_meta ) ) : ?>
                            <img class="dt-icon" src="<?php echo esc_html( get_template_directory_uri() . '/dt-assets/images/broken.svg' ) ?>"/>
                        <?php endif; ?>
                    </th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <form method="GET" action="">
                            <input type="hidden" name="page" value="<?php echo esc_attr( $this->token )  ?>" />
                            <input type="hidden" name="user-loop" value="true" />
                            <input type="hidden" name="tab" value="geocoding" />
                            <?php wp_nonce_field( 'upgrade_database'.get_current_user_id(), 'upgrade_user_database', false ) ?>
                            <p>Upgrading the non-Mapbox locations lets D.T display them in maps. Please stay on this page until the process is complete. It may take a while if you have many Users.</p>
                            <button class="button" type="submit" >Upgrade Non-Mapbox User Locations</button>
                        </form>
                    </td>
                </tr>

                <?php
                $loop_again = false;
                $count = -1;
                if ( isset( $_GET['upgrade_user_database'] )
                    && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['upgrade_user_database'] ) ), 'upgrade_database' . get_current_user_id() )
                    && isset( $_GET['user-loop'] ) ) {

                    $loop_again = sanitize_text_field( wp_unslash( $_GET['user-loop'] ) );
                    $count = $location_wo_meta;
                }
                ?>

                <?php if ( $loop_again === 'true' ) : ?>
                <tr><td>
                        <strong>Processing ( <?php echo esc_attr( $count ) ?> ) </strong><br>
                        <span><img src="<?php echo esc_url( trailingslashit( get_stylesheet_directory_uri() ) ) ?>spinner.svg" width="22px" alt="spinner "/></span><br>
                        <?php

                        $this->upgrade_users_with_mapbox_meta_query();

                        $loop_again = ( $count >= 100 );
                        ?>
                        <script type="text/javascript">
                            function nextpage() {
                                location.href = "<?php echo esc_url( admin_url() ) ?>admin.php?page=dt_mapping_module&tab=geocoding&upgrade_database=<?php echo esc_attr( wp_create_nonce( 'upgrade_database'. get_current_user_id() ) ) ?>&user-loop=<?php echo esc_html( ( $loop_again ) ) ?>";
                            }
                            setTimeout( "nextpage()", 1500 );
                        </script>
                <tr><td>
                        <?php endif; // loop_again ?>

                </tbody>
            </table>
            <?php
        }

        public function box_mapbox_address_upgrade() {
            ?>
            <table class="widefat striped">
                <thead>
                <tr><th>Upgrade Addresses</th></tr>
                </thead>
                <tbody>
                <tr><td><?php

                if ( ! class_exists( 'DT_Mapbox_API' ) ) {
                    require_once( 'geocode-api/mapbox-api.php' );
                }

                        global $wpdb;
                        $address_wo_meta = $wpdb->get_var( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key LIKE 'contact_address%' AND meta_key NOT LIKE '%details' AND meta_id NOT IN (SELECT DISTINCT( postmeta_id_location_grid ) FROM $wpdb->dt_location_grid_meta)" );
                        echo '('. esc_attr( $address_wo_meta ) . ') Addresses without Location Grid Meta <br>';

                        echo '<hr><br>';

                if ( $address_wo_meta ) {
                    $address_wo_meta = $wpdb->get_col( "SELECT meta_value FROM $wpdb->postmeta WHERE meta_key LIKE 'contact_address%' AND meta_key NOT LIKE '%details' AND meta_id NOT IN (SELECT DISTINCT( postmeta_id_location_grid ) FROM $wpdb->dt_location_grid_meta WHERE post_type = 'contacts')" );
                    foreach ( $address_wo_meta as $address ) {
                        echo '<tr><td>'. esc_html( $address ).'</td></tr>';
                    }
                    echo '</table>';
                }

                ?></td></tr>
                </tbody>
            </table>
            <?php
        }


        public function dt_recursive_sanitize_array( array $array ) : array {
            foreach ( $array as $key => &$value ) {
                if ( is_array( $value ) ) {
                    $value = dt_recursive_sanitize_array( $value );
                }
                else {
                    $value = sanitize_text_field( wp_unslash( $value ) );
                }
            }
            return $array;
        }

        public function box_migration_from_locations( $return = false ){
            global $wpdb;
            if ( isset( $_POST['location_migrate_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['location_migrate_nonce'] ), 'save' ) ) {
                if ( isset( $_POST['run-migration'], $_POST['selected_location_grid'] ) ){
                    $select_location_grid = $this->dt_recursive_sanitize_array( $_POST["selected_location_grid"] ); //phpcs:ignore
                    $saved_for_migration = get_option( 'dt_mapping_migration_list', [] );
                    foreach ( $select_location_grid as $location_id => $migration_values ){
                        if ( !empty( $location_id ) && !empty( $migration_values['migration_type'] ) ) {
                            $location_id = sanitize_text_field( wp_unslash( $location_id ) );
                            $selected_location_grid = sanitize_text_field( wp_unslash( $migration_values['geoid'] ) );
                            $migration_type = sanitize_text_field( wp_unslash( $migration_values['migration_type'] ) );
                            $location = get_post( $location_id );
                            if ( empty( $selected_location_grid ) ){
                                $selected_location_grid = '1';
                            }
                            $location_grid = Disciple_Tools_Mapping_Queries::get_by_grid_id( $selected_location_grid );
                            if ( $migration_type === 'sublocation' ){
                                $selected_location_grid = $this->add_sublocation_under_location_grid( $selected_location_grid, $location->post_title, 0 );
                            }
                            $this->convert_location_to_location_grid( $location_id, $selected_location_grid );

                            $message = $migration_type === 'convert' ?
                                "Converted $location->post_title to " . $location_grid['name'] :
                                "Created $location->post_title as sub-location under " . $location_grid['name'];
                            ?>
                            <div class="notice notice-success is-dismissible">
                                <p>Successfully ran action: <?php echo esc_html( $message )?></p>
                            </div>
                            <?php
                            $saved_for_migration[$location_id] = [
                                'message' => $message,
                                'migration_type' => $migration_type,
                                'location_id' => $location_id,
                                'selected_location_grid' => $selected_location_grid
                            ];
                        }
                    }
                    update_option( 'dt_mapping_migration_list', $saved_for_migration, false );
                }
                if ( isset( $_POST['convert_geoname'], $_POST['selected_location_grid'] ) ) {
                    $selected_geoname = sanitize_text_field( wp_unslash( $_POST['convert_geoname'] ) );
                    if ( isset( $_POST['selected_location_grid'][ $selected_geoname ] ) && !empty( $_POST['selected_location_grid'][ $selected_geoname ] ) ) {
                        $location_grid_id = sanitize_text_field( wp_unslash( $_POST['selected_location_grid'][ $selected_geoname ] ) );

                        $wpdb->query( $wpdb->prepare( "
                            UPDATE $wpdb->postmeta
                            SET meta_key = 'location_grid',
                                meta_value = %s
                            WHERE meta_key = 'geonames' and meta_value = %s
                            ", $location_grid_id, $selected_geoname
                        ) );
                        $wpdb->query( $wpdb->prepare( "
                            UPDATE $wpdb->dt_activity_log
                            SET meta_key = 'location_grid',
                                meta_value = %s
                            WHERE meta_key = 'geonames' and meta_value = %s
                            ", $location_grid_id, $selected_geoname
                        ) );
                    }
                }


                if ( isset( $_POST['finish-migration'] ) ){
                    $migration_done = get_option( 'dt_locations_migrated_to_location_grid', false );
                    if ( !$migration_done ){
                        $this->migrate_user_filters_to_location_grid();
                        update_option( 'dt_locations_migrated_to_location_grid', true );
                    }
                }
            }

            $locations_with_records = $wpdb->get_results( "
                SELECT DISTINCT( posts.ID ), post_title, post_parent, COUNT( p2p.p2p_from ) as count
                FROM $wpdb->posts as posts
                LEFT JOIN $wpdb->p2p as p2p on (p2p.p2p_to = posts.ID)
                WHERE posts.post_type = 'locations'
                AND posts.post_status != 'trash'
                GROUP BY posts.ID
            ", ARRAY_A );
            $saved_for_migration = get_option( 'dt_mapping_migration_list', [] );

            if ( $return ) {
                return [
                    'locations_with_records' => $locations_with_records ?: [],
                    'saved_for_migration' => $saved_for_migration ?: [],
                ];
            }


            if ( sizeof( $locations_with_records ) === 0 ) {
                $migration_done = get_option( 'dt_locations_migrated_to_location_grid', false );
                if ( !$migration_done ){
                    $this->migrate_user_filters_to_location_grid();
                    update_option( 'dt_locations_migrated_to_location_grid', true );
                }
            } else {
                ?>

                <!-- Migration Utility -->
                <span id="locations-remaining" name="locations-remaining"></span>
                    <div>
                        <h1>Locations Migration</h1>
                        <p>Thank you for completing this important step in using D.T.</p>
                        <p>This tool is to help you migrate from the old locations system, to the new one that uses the <a target="_blank" href="https://github.com/DiscipleTools/location-grid-project">LOCATION GRID PROJECT</a> as it's base.</p>
                        <p>You may wish to select a <a href="<?php echo esc_html( admin_url( 'admin.php?page=dt_mapping_module&tab=focus' ) ) ?>">mapping focus</a> to narrow the options given.</p>
                        <p>Click <a target="_blank" href="https://disciple.tools/docs/major-concepts-and-tricky-terminology/#6-toc-title">here</a> for a detailed explanation on the locations system and instructions on how to use this tool</p>
                        <h1>Instructions</h1>
                        <p>1. Select the corresponding Grid Location for the old location. If you choose a wrong location, click "World" to undo it.</p>
                        <p>2. Then click click one of the two options:</p>
                        <ul style="list-style: disc; padding-inline-start: 40px">
                            <li><strong style="color: green;" >Convert (recommended)</strong> means the selected new location is the same as the old location.</li>
                            <li><strong style="color: orange;">Create as a sub-location</strong> means that the old location is found within the selected new location.</li>
                        </ul>
                        <p>3. Click the "Run migration" button. Hint: You can select a few location and run the migration.</p>
                    </div>
                    <form method="post" action="">
                        <?php wp_nonce_field( 'save', 'location_migrate_nonce', true, true ) ?>
                        <h3>Remaining Locations to Migrate ( <?php echo esc_html( sizeof( $locations_with_records ) ) ?> )</h3>

                        <p>
                            <button style="background-color: red; color: white; border-radius: 5px;" type="submit" class="button" name="run-migration">
                                <strong>Run migration</strong>
                            </button>
                            <strong>Careful, this cannot be undone.</strong>
                        </p>

                        <table class="widefat striped">
                            <thead>
                            <tr>
                                <th>Old Location Name</th>
                                <th>Select a Location</th>
                                <th>Select option</th>
                                <th>Selected Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ( $locations_with_records as $location ) : ?>
                                <tr>
                                    <td> <?php echo esc_html( $location['post_title'] ) ?>
                                        ( <?php echo esc_html( $location['count'] ) ?> )
                                    </td>
                                    <td id="<?php echo esc_html( $location['ID'] ) ?>_sublocation" class="to-location">
                                        <input name="selected_location_grid[<?php echo esc_html( $location['ID'] ) ?>][geoid]" class="convert-input" type="hidden">
                                        <div class="drilldown">
                                            <?php DT_Mapping_Module::instance()->drill_down_widget( esc_html( $location['ID'] ) . '_sublocation .drilldown' ) ?>
                                        </div>
                                    </td>
                                    <td id="<?php echo esc_html( $location['ID'] ) ?>_buttons">
                                        <select name="selected_location_grid[<?php echo esc_html( $location['ID'] ) ?>][migration_type]" data-location_id="<?php echo esc_html( $location['ID'] ) ?>" class="migration-type">
                                            <option></option>
                                            <option value="convert">Convert (recommended) </option>
                                            <option value="sublocation">Create as a sub-location</option>
                                        </select>
                                    </td>
                                    <td id="<?php echo esc_html( $location['ID'] ) ?>_actions">
                                        <span class="convert" style="display: none;"><strong style="color: green;">Convert</strong> <?php echo esc_html( $location['post_title'] ) ?> to <span class="selected-location_grid-label">World</span></span>
                                        <span class="sublocation" style="display: none;"><strong style="color: orange">Create</strong> <?php echo esc_html( $location['post_title'] ) ?> <strong style="color: orange">as a sub-location</strong> under <span class="selected-location_grid-label">World</span></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p>
                            <button style="background-color: red; color: white; border-radius: 5px;" type="submit" class="button" name="run-migration">
                                <strong>Run migration</strong>
                            </button>
                            <strong>Careful, this cannot be undone.</strong>
                        </p>
                        <h3>Finished?</h3>
                        <p>
                            <strong>Click this if there are still locations to migrate but you want to discard them.</strong><br>
                            This will leave this page here but will remove the notification about using the migration tool.<br>
                            <button style="background-color: orange; color: white" class="button" name="finish-migration">Discard all and finish</button>
                        </p>
                    </form>

                <script>
                    jQuery(".to-location").each((a, b)=>{
                        let id = jQuery(b).attr('id')
                        window.DRILLDOWN[`${ id } .drilldown`] = function (grid_id, label) {
                            jQuery(`#${id} .convert-input`).val(grid_id)
                            jQuery(`#${id.replace("sublocation", "actions")} .selected-location_grid-label`).text(label)
                        }
                    })
                    jQuery('.migration-type').on( "change", function () {
                        let val = this.value
                        let location_id = jQuery(this).data('location_id')
                        jQuery(`#${location_id}_actions .${ val === 'convert' ? 'sublocation' : 'convert' }`).hide()
                        jQuery(`#${location_id}_actions .${val}`).show()
                    })
                </script>
            <?php }
            $saved_for_migration = get_option( 'dt_mapping_migration_list', [] );
            ?>


            <?php
            $remaining_geonames = $wpdb->get_results( "
                SELECT DISTINCT( pm.meta_value ), COUNT( pm.meta_value ) as count
                FROM $wpdb->postmeta as pm
                WHERE pm.meta_key = 'geonames'
                GROUP BY pm.meta_value
            ", ARRAY_A );
            $test = '';
            if ( sizeof( $remaining_geonames ) > 0 ) { ?>

            <br>
            <br>
            <h3>Migrate geonames</h3>
            <p>These are the geonames that were not automatically migrated.</p>
            <form method="post" action="">
                <?php wp_nonce_field( 'save', 'location_migrate_nonce', true, true ) ?>
                <table class="widefat striped">
                    <thead>
                    <tr>
                        <th>Occurrences</th>
                        <th>ID</th>
                        <th>Geoname</th>
                        <th>Convert To</th>
                        <th>Update</th>
                    </tr>
                    </thead>
                    <?php foreach ( $remaining_geonames as $geo ): ?>
                    <tr>
                        <td><?php echo esc_html( $geo['count'] ) ?></td>
                        <td><?php echo esc_html( $geo['meta_value'] ) ?></td>
                        <td>Name not available.
                            <?php if ( $geo['meta_value'] < 1000000000 ) : ?>
                            <a target="_blank" href="https://www.geonames.org/<?php echo esc_html( $geo['meta_value'] ) ?>">Lookup
                                geoname</a>
                            <?php endif; ?>
                        </td>
                        <td id="<?php echo esc_html( $geo['meta_value'] ) ?>_sublocation" class="to-location_grid">
                            <input name="selected_location_grid[<?php echo esc_html( $geo['meta_value'] ) ?>]" class="convert-input" type="hidden">
                            <div class="drilldown">
                                <?php DT_Mapping_Module::instance()->drill_down_widget( esc_html( $geo['meta_value'] ) . '_sublocation .drilldown' ) ?>
                            </div>
                        </td>
                        <td colspan="">
                            <button class="button" type="submit" name="convert_geoname" value="<?php echo esc_html( $geo['meta_value'] ) ?>">Save</button>
                        </td>

                    </tr>


                    <?php endforeach; ?>
                </table>
            </form>
            <script>
              jQuery(".to-location_grid").each((a, b)=>{
                let id = jQuery(b).attr('id')
                window.DRILLDOWN[`${ id } .drilldown`] = function (grid_id, label, c) {
                  jQuery(`#${id} .convert-input`).val(grid_id)
                  jQuery(`#${id.replace("sublocation", "actions")} .selected-location_grid-label`).text(label)
                }
              })
            </script>



            <?php } ?>




            <br>
            <br>
            <!-- Conversion Report -->
            <table class="widefat striped" name="locations-completed">
                <thead>
                <tr>
                    <th>Migrated Locations ( <?php echo esc_html( sizeof( $saved_for_migration ) ) ?>)</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <ul style="list-style: disc">
                            <?php foreach ( $saved_for_migration as $location_id => $migration_values ) : ?>
                                <li style="margin-inline-start: 40px"><?php echo esc_html( $migration_values['message'] ) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                </tr>
                </tbody>
                <tr></tr>
            </table>


            <?php
        }

        public function box_migration_rebuild_location() {
            if ( isset( $_POST['reset_location_grid'] )
                 && ( isset( $_POST['_wpnonce'] )
                      && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'rebuild_location_grid' . get_current_user_id() ) ) ) {

                $this->migrations_reset_and_rerun();
            }
            ?>
            <!-- Box -->
            <form method="post">
                <?php wp_nonce_field( 'rebuild_location_grid' . get_current_user_id() ); ?>
                <table class="widefat striped">
                    <thead>
                    <tr><th>Clean and Reinstall Mapping Resources (does not effect Contacts or Group data.)</th></tr>
                    </thead>
                    <tbody>

                    <tr>
                        <td>
                            <p>
                                <button type="button" class="button"
                                        onclick="jQuery('#reset_location_grid').show();jQuery(this).prop('disabled', 'disabled')">
                                    Reset Location Grid Table and Install Location Grid
                                </button>
                            </p>
                            <span id="reset_location_grid" style="display:none;">
                                <button type="submit" class="button" name="reset_location_grid" value="1">Are you sure you want to empty the table and to add location_grid?</button>
                            </span>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </form>
            <?php
        }

        public function box_migration_status() {

            if ( isset( $_POST['unlock'] )
                 && ( isset( $_POST['_wpnonce'] )
                      && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'migration_status' . get_current_user_id() ) ) ) {

                delete_option( 'dt_mapping_module_migration_number' );
                delete_option( 'dt_mapping_module_migration_lock' );
                delete_option( 'dt_mapping_module_migrate_last_error' );
            }

            ?>
            <!-- Box -->
            <form method="post">
                <?php wp_nonce_field( 'migration_status' . get_current_user_id() ); ?>
                <table class="widefat striped">
                    <thead>
                    <tr><th>Migration Status</th></tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>
                            Migrations
                            Available: <?php echo esc_attr( DT_Mapping_Module_Migration_Engine::$migration_number ) ?>
                            <br>
                            Current
                            Migration: <?php echo esc_attr( get_option( 'dt_mapping_module_migration_number', true ) ) ?>
                            <br>
                            Locked Status: <?php
                            if ( !empty( get_transient( 'dt_mapping_module_migration_lock' ) ) ){
                                ?>
                                Locked!
                                <a onclick="jQuery('#error-message-raw').toggle();" class="alert">Show error message</a>
                                <div style="display:none;" id="error-message-raw">
                                    <hr>
                                    <?php echo '<pre>';
                                    print_r( get_option( 'dt_mapping_module_migrate_last_error', true ) );
                                    echo '</pre>'; ?>
                                </div>
                                <hr>
                                <p>
                                    <button type="submit" name="unlock" value="1">Unlock and Rerun Migrations</button>
                                </p>
                                <?php
                            } else {
                                echo 'Not Locked';
                            }
                            ?><br>
                            Current Location Grid  Records: <?php echo esc_attr( Disciple_Tools_Mapping_Queries::get_total_record_count_in_location_grid_database() ) ?>
                        </td>
                    </tr>
                    <!-- Migration -->
                    <?php
                    $migration = $this->box_migration_from_locations( $return = true )
                    ?>
                    <tr>
                        <td>
                            Location System Migration: <a href="#locations-remaining">Remaining Locations to Migrate (
                                <?php echo esc_html( sizeof( $migration['locations_with_records'] ) ) ?> )</a> |
                            <a href="#locations-migrated">Migrated Locations ( <?php echo esc_html( sizeof( $migration['saved_for_migration'] ) ) ?> )</a>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </form>
            <?php
        }

        public function box_credits() {
            global $dt_mapping;
            ?>
            <div class="wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder columns-1">
                        <div id="post-body-content">

                            <!-- Main Column -->
                            <table class="widefat striped">
                                <thead>
                                <tr><th>Mapping Data Credits</th></tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td>
                                        <p><strong><a href="https://github.com/DiscipleTools/location-grid-project">Location Grid Project</a></strong></p>
                                        <p>
                                            The Location Grid Project hopes to offer a cross-referenced grid for reporting on movement progress across the planet,
                                            while at the same time is location sensitive for activity in dangerous or anti-christian locations and compliance with
                                            increasing privacy laws like GDPR.</p>
                                        <p>
                                            The project serves to support the vision of consistently tracking church planting movement efforts globally in a way
                                            that allows networks and different organizations to share location sensitive reports to visualize and respond to
                                            areas of disciple making movement and areas where there is no disciple making movement.
                                        </p>
                                        <p>
                                            The project offers a global grid of unique location ids for countries, states, and counties,
                                            longitude/latitude, populations for those administrative areas, and the supporting geojson polygon files for
                                            lightweight application display.
                                        </p>
                                        <p><em>This is an open source project, so if something is missing that matters to you, help us add it!</em></p>
<!--                                        <p>-->
<!--                                            <a onclick="show_totals()">Show Grid Totals</a><br>-->
<!--                                            <a onclick="show_list()">Show Grid Hierarchy</a><br>-->
<!--                                            <a onclick="show_license()">Show Grid License</a><br>-->
<!--                                        </p>-->

                                        <div id="hierarchy_list" style="display:none; padding: 15px; border: solid 2px #ccc;">
                                            <img src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" />
                                        </div>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                            <!-- End Main Column -->

                            <div id="hierarchy_list" style="display:none; padding: 15px; border: solid 2px #ccc;">
                                <img src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" />
                            </div>

                        </div><!-- end post-body-content -->
                    </div><!-- post-body meta box container -->
                </div><!--poststuff end -->
            </div><!-- wrap end -->

            <script>
                function show_license() {
                    let hl = jQuery("#hierarchy_list")
                    hl.show().empty().html('<img src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" />')
                    jQuery.ajax({
                        url: "https://raw.githubusercontent.com/DiscipleTools/location-grid-project/master/LICENSE",
                        dataType: "text",
                        success: function( data ) {
                            hl.html( '<br clear="all"><pre>\n' + data + '</pre>')
                        }
                    })
                }
                function show_list() {
                    let hl = jQuery("#hierarchy_list")
                    hl.show().empty().html('<img src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" />')
                    jQuery.ajax({
                        url: "https://raw.githubusercontent.com/DiscipleTools/location-grid-project/master/hierarchy.txt",
                        dataType: "text",
                        success: function( data ) {
                            hl.html( '<br clear="all"><pre>\n' + data + '</pre>')
                        }
                    })
                }
                function show_totals() {
                    let hl = jQuery("#hierarchy_list")
                    hl.show().empty().html('<img src="<?php echo esc_html( $dt_mapping['spinner'] ) ?>" width="30px" />')
                    jQuery.ajax({
                        url: "https://raw.githubusercontent.com/DiscipleTools/location-grid-project/master/totals.txt",
                        dataType: "text",
                        success: function( data ) {
                            hl.html( '<br clear="all"><pre>\n' + data + '</pre>')
                        }
                    })
                }
            </script>

            <?php
        }

        public function warning_handler( $errno, $errstr ) {
            ?>
            <div class="notice notice-error notice-dt-mapping-source" data-notice="dt-demo">
                <p><?php echo 'MIRROR SOURCE NOT AVAILABLE' ?></p>
                <p><?php echo 'Error Message: ' . esc_attr( $errstr ) ?></p>
            </div>
            <?php
        }

        public function install_additional_levels( $admin0_code ) {
            global $wpdb;

            // get uploads director
            $dir = wp_upload_dir();
            $uploads_dir = trailingslashit( $dir['basedir'] );

            // make folder
            if ( ! file_exists( $uploads_dir . 'location_grid_download' ) ) {
                mkdir( $uploads_dir . 'location_grid_download' );
            }
            if ( file_exists( $uploads_dir . "location_grid_download/'.$admin0_code.'.tsv.zip" ) ) {
                unlink( $uploads_dir . "location_grid_download/'.$admin0_code.'.tsv.zip" );
            }
            if ( file_exists( $uploads_dir . "location_grid_download/'.$admin0_code.'.tsv" ) ) {
                unlink( $uploads_dir . "location_grid_download/'.$admin0_code.'.tsv" );
            }

            // get mirror source file url
//            require_once( get_template_directory() . '/dt-core/global-functions.php' );
            $mirror_source = dt_get_theme_data_url();

            $gn_source_url = $mirror_source . 'location_grid/'.$admin0_code.'.tsv.zip';

            $zip_file = $uploads_dir . "location_grid_download/'.$admin0_code.'.tsv.zip";


            $zip_resource = fopen( $zip_file, 'w' );

            $ch_start = curl_init();
            curl_setopt( $ch_start, CURLOPT_URL, $gn_source_url );
            curl_setopt( $ch_start, CURLOPT_FAILONERROR, true );
            curl_setopt( $ch_start, CURLOPT_HEADER, 0 );
            curl_setopt( $ch_start, CURLOPT_FOLLOWLOCATION, true );
            curl_setopt( $ch_start, CURLOPT_AUTOREFERER, true );
            curl_setopt( $ch_start, CURLOPT_BINARYTRANSFER, true );
            curl_setopt( $ch_start, CURLOPT_TIMEOUT, 30 );
            curl_setopt( $ch_start, CURLOPT_SSL_VERIFYHOST, 0 );
            curl_setopt( $ch_start, CURLOPT_SSL_VERIFYPEER, 0 );
            curl_setopt( $ch_start, CURLOPT_FILE, $zip_resource );
            $page = curl_exec( $ch_start );
            if ( !$page )
            {
                error_log( 'Error :- '.curl_error( $ch_start ) );
            }
            curl_close( $ch_start );

            if ( !class_exists( 'ZipArchive' ) ){
                error_log( 'PHP ZipArchive is not installed or enabled.' );
                return;
            }
            $zip = new ZipArchive();
            $extract_path = $uploads_dir . 'location_grid_download';
            if ( $zip->open( $zip_file ) != 'true' )
            {
                error_log( 'Error :- Unable to open the Zip File' );
            }

            $zip->extractTo( $extract_path );
            $zip->close();


            // TEST for presence of source files
            $file = $admin0_code . '.tsv';
            if ( ! file_exists( $uploads_dir . 'location_grid_download/' . $file ) ) {
                error_log( 'Failed to find ' . $file );
                return;
            }

            $file_location = $uploads_dir . 'location_grid_download/' . $file;

            // LOAD location_grid data
            $fp = fopen( $file_location, 'r' );

            $query = "INSERT IGNORE INTO $wpdb->dt_location_grid VALUES ";

            $count = 0;
            while ( ! feof( $fp ) ) {
                $line = fgets( $fp, 2048 );
                $count++;

                $data = str_getcsv( $line, "\t" );

                $data_sql = dt_array_to_sql( $data );

                if ( isset( $data[24] ) ) {
                    $query .= " ( $data_sql ), ";
                }
                if ( $count === 500 ) {
                    $query .= ';';
                    $query = str_replace( ', ;', ';', $query ); //remove last comma

                    $wpdb->query( $query );  //phpcs:ignore
                    $query = "INSERT IGNORE INTO $wpdb->dt_location_grid VALUES ";
                    $count = 0;
                }
            }
            //add the last queries
            $query .= ';';
            $query = str_replace( ', ;', ';', $query ); //remove last comma
            $wpdb->query( $query );  //phpcs:ignore
        }

        public function remove_additional_levels( $admin0_code, $level ) {
            global $wpdb;
            // drop tables
            $result = $wpdb->query( $wpdb->prepare( "
                DELETE FROM $wpdb->dt_location_grid WHERE admin0_code = %s AND level >= %d
            ",
                $admin0_code,
            $level ) );
            dt_write_log( $result );
             return $result;
        }

        public function migrations_reset_and_rerun() {
            global $wpdb;
            // drop tables
            $wpdb->dt_location_grid = apply_filters( 'dt_location_grid_table', $wpdb->prefix . 'dt_location_grid' );
            if ( self::can_change_grid() ) {
                $wpdb->query( "DROP TABLE IF EXISTS $wpdb->dt_location_grid" );
            }

            // delete
            delete_option( 'dt_mapping_module_migration_lock' );
            delete_option( 'dt_mapping_module_migrate_last_error' );
            delete_option( 'dt_mapping_module_migration_number' );

            // delete folder and downloads
            $dir = wp_upload_dir();
            $uploads_dir = trailingslashit( $dir['basedir'] );
            if ( file_exists( $uploads_dir . 'location_grid/location_grid.tsv.zip' ) ) {
                unlink( $uploads_dir . 'location_grid/location_grid.tsv.zip' );
            }
            if ( file_exists( $uploads_dir . 'location_grid/location_grid.tsv' ) ) {
                unlink( $uploads_dir . 'location_grid/location_grid.tsv' );
            }

            // trigger migration engine
            require_once( 'class-migration-engine.php' );
            try {
                DT_Mapping_Module_Migration_Engine::migrate( DT_Mapping_Module_Migration_Engine::$migration_number );
            } catch ( Throwable $e ) {
                $migration_error = new WP_Error( 'migration_error', 'Migration engine for mapping module failed to migrate.', [ 'error' => $e ] );
                dt_write_log( $migration_error );
            }
        }

        public function rebuild_location_grid( $reset = false ) {
            global $wpdb, $dt_mapping;

            // clear previous installation
            $dir = wp_upload_dir();
            $uploads_dir = trailingslashit( $dir['basedir'] );
            $file = 'location_grid.tsv';
            $file_location = $uploads_dir . 'location_grid/' . $file;

            // TEST for presence of source files
            if ( ! file_exists( $uploads_dir . 'location_grid/' . $file ) ) {
                require_once( $dt_mapping['path'] . 'migrations/0001-prepare-location_grid-data.php' );
                $download = new DT_Mapping_Module_Migration_0001();
                $download->up();

                if ( ! file_exists( $uploads_dir . 'location_grid/' . $file ) ) {
                    error_log( 'Failed to find ' . $file );

                    return;
                }
            }

            // TEST for expected tables and clear it
            $wpdb->query( "SHOW TABLES LIKE '$wpdb->dt_location_grid'" );
            if ( $wpdb->num_rows < 1 ) {
                require_once( $dt_mapping['path'] . 'migrations/0000-initial.php' );
                $download = new DT_Mapping_Module_Migration_0000();
                $download->up();

                $wpdb->query( "SHOW TABLES LIKE '$wpdb->dt_location_grid'" );
                if ( $wpdb->num_rows < 1 ) {
                    error_log( 'Failed to find ' . $wpdb->dt_location_grid );
                    dt_write_log( $wpdb->num_rows );
                    dt_write_log( $wpdb );

                    return;
                }
            }
            if ( $reset ) {
                $wpdb->query( "TRUNCATE $wpdb->dt_location_grid" );
            }

            // LOAD location_grid data
            dt_write_log( 'begin location_grid install: ' . microtime() );

            $fp = fopen( $file_location, 'r' );

            $query = "INSERT IGNORE INTO $wpdb->dt_location_grid VALUES";
            $count = 0;
            while ( ! feof( $fp ) ) {
                $line = fgets( $fp, 2048 );
                $count++;

                $data = str_getcsv( $line, "\t" );

                $data_sql = dt_array_to_sql( $data );

                if ( isset( $data[24] ) ) {
                    $query .= " ( $data_sql ), ";
                }
                if ( $count === 500 ) {
                    $query .= ';';
                    $query = str_replace( ', ;', ';', $query ); //remove last comma

                    $wpdb->query( $query );  //phpcs:ignore
                    $query = "INSERT IGNORE INTO $wpdb->dt_location_grid VALUES ";
                    $count = 0;
                }
            }
            //add the last queries
            $query .= ';';
            $query = str_replace( ', ;', ';', $query ); //remove last comma
            $wpdb->query( $query );  //phpcs:ignore

            dt_write_log( 'end location_grid install: ' . microtime() );

            fclose( $fp );
        }

        /**
         * Add a sublocation under a location_grid (or other sublocation) parent
         */

        /**
         * @param $parent_location_grid_id
         * @param $name
         * @param $population
         * @param null $longitude
         * @param null $latitude
         *
         * @return int|WP_Error, the id of the new sublocation
         */
        public function add_sublocation_under_location_grid( $parent_location_grid_id, $name, $population, $longitude = null, $latitude = null ){
            global $wpdb;
            $parent_grid_id = $wpdb->get_row( $wpdb->prepare( "
                SELECT * FROM $wpdb->dt_location_grid WHERE grid_id = %d
            ", $parent_location_grid_id ), ARRAY_A );
            if ( empty( $parent_grid_id ) ) {
                return new WP_Error( 'missing_param', 'Missing or incorrect location_grid parent.' );
            }

            $max_id = (int) $wpdb->get_var( "SELECT MAX(grid_id) FROM $wpdb->dt_location_grid" );
            $max_id = max( $max_id, 1000000000 );
            $custom_grid_id = $max_id + 1;

            // get level
            $parent_level = isset( $parent_grid_id['level'] ) ? (int) $parent_grid_id['level'] : 9;
            $level = max( $parent_level + 1, 10 );
            $level_name = 'place';

            // save new record
            $result = $wpdb->insert(
                $wpdb->dt_location_grid,
                [
                    'grid_id' => $custom_grid_id,
                    'name' => $name,
                    'level' => $level,
                    'level_name' => $level_name,
                    'country_code' => $parent_grid_id['country_code'],
                    'admin0_code' => $parent_grid_id['admin0_code'],
                    'parent_id' => $parent_location_grid_id,
                    'admin0_grid_id' => $parent_grid_id['admin0_grid_id'],
                    'admin1_grid_id' => $parent_grid_id['admin1_grid_id'],
                    'admin2_grid_id' => $parent_grid_id['admin2_grid_id'],
                    'admin3_grid_id' => $parent_grid_id['admin3_grid_id'],
                    'admin4_grid_id' => $parent_grid_id['admin4_grid_id'],
                    'admin5_grid_id' => $parent_grid_id['admin5_grid_id'],
                    'longitude' => $longitude ?? $parent_grid_id['longitude'],
                    'latitude' => $latitude ?? $parent_grid_id['latitude'],
                    'population' => $population,
                    'modification_date' => current_time( 'mysql' ),
                    'alt_name' => $name,
                    'alt_population' => $population,
                    'is_custom_location' => 1,
                ],
                [
                    '%d', // grid_id
                    '%s', // name
                    '%s', // level
                    '%s', // level_name
                    '%s', // country code
                    '%s', // admin0_code
                    '%d', // parent_id
                    '%d', // admin0_grid_id
                    '%d', // admin1_grid_id
                    '%d', // admin2_grid_id
                    '%d', // admin3_grid_id
                    '%d', // admin4_grid_id
                    '%d', // admin5_grid_id
                    '%s', // longitude
                    '%s', // latitude
                    '%d', // population
                    '%s', // modification_date
                    '%s', // alt_name
                    '%d', // alt_population
                    '%d' //is custom location
                ]
            );
            if ( ! $result ){
                dt_write_log( $wpdb->last_error );
                dt_write_log( $wpdb->last_query );
                return new WP_Error( __FUNCTION__, 'Error creating sublocation' );
            } else {
                return $custom_grid_id;
            }
        }

        public function convert_location_to_location_grid( $location_id, $location_grid_id ){

            global $wpdb;
            $wpdb->query( $wpdb->prepare(
                "INSERT INTO $wpdb->postmeta
                (
                    post_id,
                    meta_key,
                    meta_value
                )
                SELECT p2p_from, 'location_grid', %s
                FROM $wpdb->p2p as p2p
                WHERE p2p_to = %s
                ",
                esc_sql( $location_grid_id ),
                esc_sql( $location_id )
            ));
            // delete location connections
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM $wpdb->p2p
                  WHERE p2p_to = %s
            ", esc_sql( $location_id ) ) );

            wp_trash_post( $location_id );


            $wpdb->query(  $wpdb->prepare("
                UPDATE $wpdb->dt_activity_log
                SET
                    action = 'field_update',
                    object_subtype = 'location_grid',
                    meta_key = 'location_grid',
                    meta_value = %s,
                    field_type = 'location'
                WHERE ( meta_key = 'contacts_to_locations' OR meta_key = 'groups_to_locations' )
                AND meta_value = %s
                ",
                $location_grid_id,
                $location_id
            ));
        }

        public function migrate_user_filters_to_location_grid(){
            //get migrations
            $migrated = get_option( 'dt_mapping_migration_list', [] );
//            get users with that have filters
//            check for locations
//            try converting to location_grid
            global $wpdb;

            $dir = wp_upload_dir();
            $uploads_dir = trailingslashit( $dir['basedir'] );
            // load list to array, make geonameid key
            $geonames_ref = [];
            $geonmes_ref_raw = array_map( function( $v ){return str_getcsv( $v, "\t" );
            }, file( $uploads_dir . 'location_grid_download/geonames_ref_table.tsv' ) );
            if ( empty( $geonmes_ref_raw ) ) {
                throw new Exception( 'Failed to build array from remote file.' );
            }
            foreach ( $geonmes_ref_raw as $value ) {
                $geonames_ref[$value[1]] = [
                    'grid_id' => $value[0],
                    'geonameid' => $value[1],
                ];
            }


            $users = get_users( [ 'meta_key' => $wpdb->get_blog_prefix() . 'saved_filters' ] );
            foreach ( $users as $user ){
                $save_filters = get_user_option( 'saved_filters', $user->ID );
                foreach ( $save_filters as $post_type => &$filters ){
                    foreach ( $filters as &$filter ){
                        if ( !empty( $filter['query']['locations'] ) ){
                            $location_grid = [];
                            foreach ( $filter['query']['locations'] as $location ){
                                if ( isset( $migrated[$location]['selected_location_grid'] ) ){
                                    $location_grid[] = $migrated[$location]['selected_location_grid'];
                                }
                            }
                            $filter['query']['location_grid'] = $location_grid;
                            unset( $filter['query']['locations'] );
                            foreach ( $filter['labels'] as &$label ){
                                if ( $label['field'] === 'locations' ){
                                    if ( isset( $migrated[$label['id']]['selected_location_grid'] ) ){
                                        $label['field'] = 'location_grid';
                                        $label['id'] = $migrated[$label['id']]['selected_location_grid'];
                                    }
                                }
                            }
                        }
                        if ( !empty( $filter['query']['geonames'] ) ){
                            $location_grid_ids = [];
                            foreach ( $filter['query']['geonames'] as $geoname ){
                                if ( isset( $geonames_ref[ $geoname ] ) ) {
                                    $location_grid_ids[] = $geonames_ref[$geoname ]['grid_id'];
                                }
                            }
                            $filter['query']['location_grid'] = $location_grid_ids;
                            unset( $filter['query']['locations'] );
                            unset( $filter['query']['geonames'] );
                            foreach ( $filter['labels'] as &$label ){
                                if ( $label['field'] === 'geonames' ) {
                                    if ( isset( $geonames_ref[ $label['id']] ) ){
                                        $label['field'] = 'location_grid';
                                        $label['id'] = $geonames_ref[ $label['id']]['grid_id'];
                                    }
                                }
                            }
                        }
                    }
                }
                update_user_option( $user->ID, 'saved_filters', $save_filters );
            }
        }

        public function dt_locations_migration_admin_notice() {
            $current_migration_number = get_option( 'dt_mapping_module_migration_number' );
            if ( $current_migration_number < 3 ){ ?>
                <div class="notice notice-error notice-dt-locations-migration is-dismissible" data-notice="dt-locations-migration">
                    <p>We tried upgrading the locations system to the new version, but something went wrong. Please contact your system administrator</p>
                </div>
            <?php }
            if ( ! get_option( 'dt_locations_migrated_to_location_grid', false ) ) {
                global $wpdb;
                $locations_with_records = $wpdb->get_results( "
                    SELECT DISTINCT( posts.ID ), post_title, post_parent, COUNT( p2p.p2p_from ) as count
                    FROM $wpdb->posts as posts
                    JOIN $wpdb->p2p as p2p on (p2p.p2p_to = posts.ID)
                    WHERE posts.post_type = 'locations'
                    GROUP BY posts.ID
                ", ARRAY_A );
                if ( sizeof( $locations_with_records ) === 0 ) {
                    update_option( 'dt_locations_migrated_to_location_grid', true );
                } else { ?>
                    <div class="notice notice-error notice-dt-locations-migration is-dismissible" data-notice="dt-locations-migration">
                        <p>We have updated Disciple.Tools locations system. Please use the migration tool to make sure all you locations are carried over:
                            <a href="<?php echo esc_html( admin_url( 'admin.php?page=dt_mapping_module&tab=migration' ) ) ?>">Migration Tool</a></p>
                    </div>
                <?php }
            }
        }
    }

    DT_Mapping_Module_Admin::instance();
}
