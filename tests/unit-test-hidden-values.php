<?php
/**
 * Values a user may not see or set, reached through search, files, comments, reverts, maps and settings.
 */
class Hidden_Values_Test extends WP_UnitTestCase {

    private $owner;
    private $viewer;

    public function set_up() {
        parent::set_up();
        add_filter( 'dt_custom_fields_settings', [ $this, 'fields' ], 99, 2 );
        add_filter( 'dt_magic_url_register_types', [ $this, 'apps' ] );
        wp_cache_flush();
        $this->owner = self::factory()->user->create( [ 'role' => 'multiplier' ] );
        $this->viewer = self::factory()->user->create( [ 'role' => 'dispatcher' ] );
        $viewer = get_user_by( 'id', $this->viewer );
        foreach ( [ 'access_contacts', 'create_contacts', 'dt_all_access_contacts', 'view_project_metrics', 'list_users' ] as $cap ) {
            $viewer->add_cap( $cap );
        }
        foreach ( [ 'access_contacts', 'create_contacts' ] as $cap ) {
            get_user_by( 'id', $this->owner )->add_cap( $cap );
        }
    }

    public function tear_down() {
        remove_filter( 'dt_custom_fields_settings', [ $this, 'fields' ], 99 );
        remove_filter( 'dt_magic_url_register_types', [ $this, 'apps' ] );
        wp_cache_flush();
        parent::tear_down();
    }

    public function fields( $fields, $post_type ) {
        if ( $post_type === 'contacts' ) {
            $fields['test_files'] = [ 'name' => 'Files', 'type' => 'file_upload', 'tile' => 'other' ];
        }
        return $fields;
    }

    public function apps( $types ) {
        $types['test_app']['contact'] = [ 'root' => 'test_app', 'type' => 'contact', 'meta_key' => 'test_app_contact_magic_key', 'post_type' => 'contacts', 'name' => 'App', 'actions' => [] ];
        return $types;
    }

    private function contact( int $user_id, array $fields = [] ): int {
        wp_set_current_user( $user_id );
        $contact = DT_Posts::create_post( 'contacts', $fields + [ 'title' => 'Test', 'type' => 'access' ], true, false );
        $this->assertNotWPError( $contact );
        return $contact['ID'];
    }

    private function user_contact(): int {
        $contact_id = $this->contact( $this->owner, [ 'type' => 'user', 'nickname' => 'abcnick' ] );
        update_post_meta( $contact_id, 'corresponds_to_user', $this->owner );
        update_post_meta( $contact_id, 'test_app_contact_magic_key', 'abc123' );
        update_post_meta( $contact_id, 'personal_migration_app_export', 'abc456' );
        return $contact_id;
    }

    private function found( array $query ): array {
        $result = DT_Posts::list_posts( 'contacts', $query );
        $this->assertNotWPError( $result );
        return array_map( 'intval', array_column( $result['posts'], 'ID' ) );
    }

    public function test_search_does_not_match_app_link_keys() {
        $contact_id = $this->user_contact();
        wp_set_current_user( $this->viewer );
        foreach ( [ 'test_app_contact_magic_key', 'personal_migration_app_export', '%magic%', 'all' ] as $field ) {
            foreach ( [ 'c123', 'c456' ] as $text ) {
                $this->assertNotContains( $contact_id, $this->found( [ 'text' => $text, 'fields_to_search' => [ $field ] ] ), "$field $text" );
            }
        }
        $this->assertContains( $contact_id, $this->found( [ 'text' => 'cnick', 'fields_to_search' => [ 'nickname' ] ] ) );
        $this->assertContains( $contact_id, $this->found( [ 'text' => 'cnick', 'fields_to_search' => [ 'all' ] ] ) );
    }

    public function test_declared_app_keys_are_treated_as_link_keys() {
        $contact_id = $this->user_contact();
        wp_set_current_user( $this->viewer );
        $post = DT_Magic_URL::remove_hidden_link_keys( [ 'ID' => $contact_id, 'personal_migration_app_export' => 'abc456', 'name' => 'x' ] );
        $this->assertSame( [ 'ID' => $contact_id, 'name' => 'x' ], $post );
    }

    /**
     * @dataProvider foreign_files
     */
    public function test_file_keys_of_other_records_are_refused( $value ) {
        $contact_id = $this->contact( $this->owner );
        update_post_meta( $contact_id, 'test_files', [ [ 'key' => 'own.png', 'name' => 'own' ], [ 'name' => 'no key' ] ] );
        $this->assertWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_files' => $value ], true ) );
        $this->assertSame( 'own.png', get_post_meta( $contact_id, 'test_files', true )[0]['key'] );
    }

    public function foreign_files(): array {
        return [
            'list' => [ [ 'other.png' ] ],
            'named index' => [ [ 'a' => 'other.png' ] ],
            'file with key' => [ [ 'a' => [ 'key' => 'other.png' ] ] ],
            'thumbnail' => [ [ [ 'key' => 'own.png', 'thumbnail_key' => 'other.png' ] ] ],
            'values' => [ [ 'values' => [ [ 'value' => 'other.png' ] ] ] ],
            'beside empty values' => [ [ 'values' => [], 'a' => 'other.png' ] ],
            'beside own values' => [ [ 'values' => [ [ 'value' => 'own.png' ] ], 'a' => 'other.png' ] ],
            'force_values' => [ [ 'force_values' => 'other.png' ] ],
            'nested list' => [ [ [ [ 'key' => 'other.png' ] ] ] ],
            'nested key' => [ [ [ 'key' => [ 'other.png' ] ] ] ],
            'text' => [ 'other.png' ],
        ];
    }

    public function test_own_files_can_be_changed() {
        $contact_id = $this->contact( $this->owner );
        update_post_meta( $contact_id, 'test_files', [ [ 'key' => 'one.png', 'name' => 'one' ], [ 'key' => 'two.png', 'name' => 'two' ] ] );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_files' => [ [ 'key' => 'two.png', 'name' => 'renamed' ] ] ], true ) );
        $this->assertSame( 'renamed', get_post_meta( $contact_id, 'test_files', true )[0]['name'] );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_files' => [] ], true ) );
    }

    public function test_comment_requests_cannot_set_storage_keys() {
        $this->assertSame( [ 'note' => 'x' ], DT_Posts::remove_comment_storage_keys( [ 'image_url' => 'other.png', 'audio_url' => 'other.mp3', 'note' => 'x' ] ) );
        $this->assertSame( [], DT_Posts::remove_comment_storage_keys( [ 'image\\_url' => 'other.png', 'IMAGE_URL' => 'other.png', ' audio_url ' => 'other.mp3' ] ) );
        $this->assertSame( [], DT_Posts::remove_comment_storage_keys( 'image_url' ) );
    }

    public function test_revert_does_not_unlink_a_user() {
        $contact_id = $this->user_contact();
        DT_Posts::update_post( 'contacts', $contact_id, [ 'nickname' => 'second' ], true, false );
        global $wpdb;
        $wpdb->insert( $wpdb->dt_activity_log, [
            'action' => 'field_update',
            'object_type' => 'contacts',
            'object_id' => $contact_id,
            'object_name' => 'Test',
            'meta_key' => 'corresponds_to_user',
            'meta_value' => (string) $this->owner,
            'old_value' => '',
            'field_type' => 'number',
            'hist_time' => time(),
        ] );
        $activity_id = $wpdb->insert_id;
        wp_set_current_user( $this->viewer );
        $request = new WP_REST_Request( 'GET', '/' );
        $request->set_param( 'id', $contact_id );
        $request->set_param( 'activity_id', $activity_id );
        $this->assertWPError( ( new ReflectionClass( 'DT_Contacts_Base' ) )->newInstanceWithoutConstructor()->revert_activity( $request ) );
        DT_Posts::revert_post_activity_history( 'contacts', $contact_id, [ 'ts_start' => 0, 'ts_end' => time() + 10 ] );
        $this->assertSame( $this->owner, (int) get_post_meta( $contact_id, 'corresponds_to_user', true ) );
        $this->assertSame( $this->viewer, get_current_user_id() );
    }

    public function test_revert_only_restores_connections_the_user_may_add() {
        $private = $this->contact( $this->viewer, [ 'title' => 'Private', 'type' => 'personal' ] );
        $open = $this->contact( $this->owner, [ 'title' => 'Open' ] );
        $contact_id = $this->contact( $this->owner );
        $link = function ( $extra ) use ( $private, $open ) {
            return [ 'relation' => [ 'values' => [ [ 'value' => $private ] + $extra, [ 'value' => $open ] + $extra ] ] ];
        };
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, $link( [] ), true, false ) );
        global $wpdb;
        $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->dt_activity_log SET hist_time = hist_time - 100 WHERE object_id = %d", $contact_id ) );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, $link( [ 'delete' => true ] ), true, false ) );
        $this->assertNotWPError( DT_Posts::revert_post_activity_history( 'contacts', $contact_id, [ 'ts_start' => time() - 50, 'ts_end' => time() + 10 ] ) );
        wp_cache_flush();
        $contact = DT_Posts::get_post( 'contacts', $contact_id, false, false );
        $this->assertSame( [ $open ], array_map( 'intval', array_column( $contact['relation'] ?? [], 'ID' ) ) );
    }

    public function test_private_contacts_are_left_out_of_project_maps() {
        global $wpdb;
        $private = $this->contact( $this->owner, [ 'title' => 'Private', 'type' => 'personal' ] );
        $open = $this->contact( $this->owner, [ 'title' => 'Open' ] );
        foreach ( [ $private, $open ] as $id ) {
            $wpdb->insert( $wpdb->dt_location_grid_meta, [ 'post_id' => $id, 'post_type' => 'contacts', 'postmeta_id_location_grid' => 0, 'grid_id' => 1, 'lng' => 1, 'lat' => 1, 'level' => 'admin0', 'source' => 'user', 'label' => 'x' ] );
        }
        wp_set_current_user( $this->viewer );
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/records/dynamic-records-map.php';
        $method = new ReflectionMethod( 'DT_Metrics_Dynamic_Records_Map', 'remove_hidden_contacts' );
        $map = ( new ReflectionClass( 'DT_Metrics_Dynamic_Records_Map' ) )->newInstanceWithoutConstructor();
        $result = $method->invoke( $map, Disciple_Tools_Mapping_Queries::points_geojson( 'contacts' ) );
        $this->assertSame( [ 'Open' ], array_column( array_column( $result['features'], 'properties' ), 'name' ) );
        $rows = $method->invoke( $map, [ [ 'post_id' => $private, 'post_title' => 'Private' ], [ 'post_id' => $open, 'post_title' => 'Open' ] ] );
        $this->assertSame( [ 'Open' ], array_column( $rows, 'post_title' ) );

        $names = [];
        $pages = 0;
        do {
            $request = new WP_REST_Request( 'POST', '/' );
            $request->set_body_params( [ 'post_type' => 'contacts', 'slug' => 'records', 'limit' => 1, 'offset' => $pages ] );
            $page = $map->post_type_geojson( $request );
            $names = array_merge( $names, array_column( array_column( $page['response']['features'], 'properties' ), 'name' ) );
            $pages++;
        } while ( $page['has_more'] && $pages < 5 );
        $this->assertSame( [ 'Open' ], $names );
        $this->assertSame( 3, $pages );
    }

    public function test_baptism_highlights_keep_baptizer_and_baptized_apart() {
        $mine = $this->contact( $this->owner, [ 'title' => 'Baptized', 'assigned_to' => $this->owner ] );
        $baptizer = $this->contact( $this->owner, [ 'title' => 'Baptizer' ] );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $mine, [
            'baptism_date' => '2026-01-05',
            'baptized_by' => [ 'values' => [ [ 'value' => $baptizer ] ] ],
        ], true, false ) );
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/personal/activity-highlights.php';
        $method = new ReflectionMethod( 'Disciple_Tools_Metrics_Personal_Activity_Highlights', 'get_baptisms_by_others' );
        $rows = $method->invoke( null, null, null );
        $this->assertNotEmpty( $rows );
        foreach ( $rows as $row ) {
            $baptizer_is_from = $row['connection_direction'] === 'connection to';
            $this->assertSame( 'Baptizer', $baptizer_is_from ? $row['from_name'] : $row['to_name'] );
            $this->assertSame( 'Baptized', $baptizer_is_from ? $row['to_name'] : $row['from_name'] );
        }
    }

    public function test_generation_map_hides_private_contacts() {
        $child = $this->contact( $this->owner, [ 'title' => 'Open child' ] );
        $private = $this->contact( $this->owner, [ 'title' => 'Private parent', 'type' => 'personal', 'coaching' => [ 'values' => [ [ 'value' => $child ] ] ] ] );
        wp_set_current_user( $this->viewer );
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/records/genmap.php';
        $field = DT_Posts::get_post_field_settings( 'contacts' )['coaching'];
        $request = new WP_REST_Request( 'POST', '/' );
        foreach ( [ 'p2p_type' => $field['p2p_key'], 'p2p_direction' => $field['p2p_direction'], 'post_type' => 'contacts', 'slug' => 'records', 'gen_depth_limit' => 100, 'show_archived' => true, 'data_layers' => [ 'color' => 'default-node-color', 'layers' => [ 'type' ] ] ] as $key => $value ) {
            $request->set_param( $key, $value );
        }
        $result = ( new ReflectionClass( 'DT_Metrics_Groups_Genmap' ) )->newInstanceWithoutConstructor()->tree( $request );
        $this->assertNotWPError( $result );
        $json = wp_json_encode( $result );
        $this->assertStringNotContainsString( 'Private parent', $json );
        $this->assertStringContainsString( 'Open child', $json );
        $this->assertStringNotContainsString( 'personal', $json );
        $this->assertNotContains( $private, array_map( 'intval', array_keys( $result['data_layers'] ) ) );
    }

    public function test_stored_text_never_becomes_an_object() {
        $contact_id = $this->contact( $this->owner );
        $object = 'O:8:"stdClass":1:{s:8:"override";a:0:{}}';
        foreach ( [
            $object => [ 5 ],
            'a:1:{s:8:"override";' . $object . '}' => [ 5 ],
            'a:2:{s:8:"override";a:2:{i:0;i:7;i:1;' . $object . '}s:1:"x";' . $object . '}' => [ 7, 5 ],
        ] as $stored => $expected ) {
            update_post_meta( $contact_id, 'duplicate_data', $stored );
            wp_cache_flush();
            $result = DT_Duplicate_Checker_And_Merging::dismiss_duplicate( 'contacts', $contact_id, 5 );
            $this->assertSame( [ 'override' => $expected ], $result );
            $this->assertSame( [ 'override' => $expected ], get_post_meta( $contact_id, 'duplicate_data', true ) );
        }
        $this->assertSame( [ 'a' => [ 'b' => '' ] ], DT_Posts::unserialize_without_objects( 'a:1:{s:1:"a";a:1:{s:1:"b";' . $object . '}}' ) );
        $this->assertIsArray( DT_Posts::unserialize_without_objects( 'a:1:{i:0;R:1;}' ) );
    }

    public function test_error_logs_cannot_be_added_through_the_activity_endpoint() {
        wp_set_current_user( $this->owner );
        $request = new WP_REST_Request( 'POST', '/dt-core/v1/activity' );
        $request->set_param( 'action', 'error_log' );
        $this->assertSame( 400, rest_do_request( $request )->get_status() );
    }

    public function test_users_of_other_sites_cannot_be_managed() {
        if ( !is_multisite() ) {
            $this->markTestSkipped( 'Multisite only.' );
        }
        $outsider = self::factory()->user->create();
        remove_user_from_blog( $outsider, get_current_blog_id() );
        wp_set_current_user( $this->viewer );
        $this->assertFalse( Disciple_Tools_Users::can_update( $outsider ) );
        $this->assertTrue( Disciple_Tools_Users::can_update( $this->owner ) );
        $this->assertWPError( Disciple_Tools_Users::update_settings_on_user( $outsider, [ 'update_display_name' => 'x' ] ) );
    }

    public function test_locations_of_former_users_can_be_removed() {
        global $wpdb;
        $former = self::factory()->user->create();
        if ( is_multisite() ) {
            remove_user_from_blog( $former, get_current_blog_id() );
        }
        $wpdb->insert( $wpdb->dt_location_grid_meta, [ 'post_id' => $former, 'post_type' => 'users', 'postmeta_id_location_grid' => 0, 'grid_id' => 1, 'lng' => 1, 'lat' => 1, 'level' => 'admin0', 'source' => 'user', 'label' => 'x' ] );
        $grid_meta_id = $wpdb->insert_id;
        $request = new WP_REST_Request( 'DELETE', '/dt/v1/users/user_location' );
        $request->set_param( 'user_id', $former );
        $request->set_param( 'user_location', [ 'location_grid_meta' => [ [ 'grid_meta_id' => $grid_meta_id ] ] ] );
        $count = function () use ( $wpdb, $grid_meta_id ) {
            return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->dt_location_grid_meta WHERE grid_meta_id = %d", $grid_meta_id ) );
        };
        wp_set_current_user( $this->owner );
        $this->assertSame( 400, rest_do_request( $request )->get_status() );
        $this->assertSame( 1, $count() );
        wp_set_current_user( $this->viewer );
        $this->assertSame( 200, rest_do_request( $request )->get_status() );
        $this->assertSame( 0, $count() );
    }

    public function test_settings_from_users_without_unfiltered_html_are_cleaned() {
        $admin = get_user_by( 'id', $this->viewer );
        $admin->add_cap( 'manage_dt' );
        wp_set_current_user( $this->viewer );
        $this->assertFalse( current_user_can( 'unfiltered_html' ) );
        $endpoints = 'Disciple_Tools_Admin_Settings_Endpoints';
        $call = function ( $method, $params ) use ( $endpoints ) {
            $request = new WP_REST_Request( 'POST', '/' );
            foreach ( $params + [ 'post_type' => 'groups', 'tile_key' => 'other' ] as $key => $value ) {
                $request->set_param( $key, $value );
            }
            return $endpoints::$method( $request );
        };
        $html = '<img src=x onerror=alert(1)>';

        $this->assertWPError( $call( 'new_field', [ 'new_field_name' => 'Notes', 'new_field_type' => $html ] ) );
        $this->assertWPError( $call( 'edit_translations', [ 'translation_type' => 'field-option-label', 'field_key' => 'group_type', 'field_option_key' => $html, 'translations' => '{}' ] ) );
        $call( 'edit_field', [ 'field_key' => 'group_type', 'custom_name' => 'Group Type', 'field_icon' => '', 'visibility' => [ 'checked_by_default' => [ 'church' => [ 'label' => $html ] ] ] ] );
        $call( 'edit_tile', [ 'tile_label' => "Tile $html" ] );
        $call( 'update_post_type', [ 'single' => "One $html", 'plural' => 'Many', 'displayed' => true ] );
        foreach ( [ 'dt_field_customizations', 'dt_custom_tiles', 'dt_custom_post_types' ] as $option ) {
            $this->assertStringNotContainsString( 'onerror', (string) wp_json_encode( get_option( $option ) ) );
        }

        $this->assertSame(
            [ 'name' => 'Age', 'icon' => 'https://a.test/x%20y.svg', 'default' => [ '<19' => [ 'label' => 'Young' ] ], 'private' => false ],
            $endpoints::sanitize_imported_settings( [ 'name' => "Age$html", 'icon' => 'https://a.test/x%20y.svg', 'default' => [ '<19' => [ 'label' => "Young$html" ], $html => [ 'label' => 'x' ] ], 'private' => false ] )
        );
    }

    public function test_imported_record_types_are_cleaned() {
        get_user_by( 'id', $this->viewer )->add_cap( 'manage_dt' );
        wp_set_current_user( $this->viewer );
        $html = '<img src=x onerror=alert(1)>';
        $labels = function ( $name ) use ( $html ) {
            return [ 'label_singular' => "$name$html", 'label_plural' => "{$name}s$html", 'label_plural_translations' => [ 'fr_FR' => "Les $name$html", $html => 'x' ] ];
        };
        $this->import( [ 'groups' => $labels( 'Group' ), 'training' => $labels( 'Training' ) ], [ 'groups' => [ 'import_meta' => true ], 'training' => [ 'import_meta' => true ] ] );
        $post_types = get_option( 'dt_custom_post_types' );
        foreach ( [ 'groups' => 'Group', 'training' => 'Training' ] as $post_type => $name ) {
            $this->assertSame( $name, $post_types[$post_type]['label_singular'] );
            $this->assertSame( "{$name}s", $post_types[$post_type]['label_plural'] );
            $this->assertSame( [ 'fr_FR' => "Les $name" ], $post_types[$post_type]['label_plural_translations'] );
        }
    }

    public function test_unsafe_tile_and_field_keys_are_refused() {
        get_user_by( 'id', $this->viewer )->add_cap( 'manage_dt' );
        wp_set_current_user( $this->viewer );
        $bad = 'x"onclick="alert(1)';
        $this->import(
            [ 'groups' => [], $bad => [ 'label_singular' => 'Bad' ] ],
            [
                'groups' => [ 'tiles' => [ $bad => [ 'import_meta' => true, 'fields' => [ $bad, 'good_field' ] ], 'good_tile' => [ 'import_meta' => true ] ] ],
                $bad => [ 'import_meta' => true ],
            ],
            [ 'groups' => [ $bad => [ 'label' => 'Bad' ], 'good_tile' => [ 'label' => 'Good' ] ] ],
            [ 'groups' => [ $bad => [ 'name' => 'Bad' ], 'good_field' => [ 'name' => 'Good', 'type' => 'text' ] ] ]
        );
        $status = function ( $route, $params ) {
            $request = new WP_REST_Request( 'POST', "/dt-admin-settings/$route" );
            $request->set_body_params( $params + [ 'post_type' => 'groups' ] );
            return rest_do_request( $request )->get_status();
        };
        $this->assertSame( 400, $status( 'edit-tile', [ 'tile_key' => $bad, 'tile_label' => 'Bad' ] ) );
        $this->assertSame( 400, $status( 'edit-translations', [ 'tile_key' => 'other', 'field_key' => $bad, 'translation_type' => 'field-label', 'translations' => '{}' ] ) );
        $this->assertSame( 400, $status( 'edit-tile', [ 'post_type' => $bad, 'tile_key' => 'other', 'tile_label' => 'Bad' ] ) );
        $this->assertSame( 200, $status( 'edit-tile', [ 'tile_key' => 'other', 'tile_label' => 'Other name' ] ) );
        $order = [ 'tile_priority' => 1, 'order' => [] ];
        $this->assertSame( 200, $status( 'update-tiles-and-fields-order', [ 'dt_custom_tiles_and_fields_ordered' => [ $bad => $order, 'other' => $order ] ] ) );

        $this->assertEqualsCanonicalizing( [ 'good_tile', 'other' ], array_keys( get_option( 'dt_custom_tiles' )['groups'] ) );
        $this->assertSame( [ 'good_field' ], array_keys( get_option( 'dt_field_customizations' )['groups'] ) );
        $this->assertArrayNotHasKey( $bad, get_option( 'dt_custom_post_types', [] ) );
    }

    private function import( array $post_types, array $selections, array $tiles = [], array $fields = [] ) {
        require_once get_template_directory() . '/dt-core/admin/menu/tabs/abstract-tabs-base.php';
        require_once get_template_directory() . '/dt-core/admin/menu/tabs/tab-imports.php';
        $settings = [
            'dt_post_types_settings' => [ 'values' => $post_types ],
            'dt_post_types_custom_settings' => [ 'values' => $post_types ],
            'dt_tiles_settings' => [ 'values' => $tiles ],
            'dt_fields_settings' => [ 'values' => $fields ],
        ];
        $_POST = wp_slash( [
            'dt_import_nonce' => wp_create_nonce( 'dt_import_nonce' ),
            'dt_import_uploaded_config' => base64_encode( wp_json_encode( [ 'dt_settings' => $settings ] ) ),
            'dt_import_selections' => wp_json_encode( $selections ),
        ] );
        ob_start();
        try {
            ( new ReflectionClass( 'Disciple_Tools_Tab_Imports' ) )->newInstanceWithoutConstructor()->content( 'imports' );
        } finally {
            ob_end_clean();
            $_POST = [];
        }
    }
}
