<?php
/**
 * Permissions, saved values and migrations that a review found gaps in.
 */
class Branch_Review_Test extends WP_UnitTestCase {

    private $owner;
    private $viewer;

    public function set_up() {
        parent::set_up();
        add_filter( 'dt_custom_fields_settings', [ $this, 'fields' ], 99, 2 );
        add_filter( 'dt_magic_url_register_types', [ $this, 'apps' ] );
        wp_cache_flush();
        $this->owner = $this->user( 'multiplier', [ 'access_contacts', 'create_contacts', 'access_groups', 'create_groups' ] );
        $this->viewer = $this->user( 'dispatcher', [ 'access_contacts', 'create_contacts', 'dt_all_access_contacts', 'view_project_metrics', 'list_users' ] );
    }

    public function tear_down() {
        remove_filter( 'dt_custom_fields_settings', [ $this, 'fields' ], 99 );
        remove_filter( 'dt_magic_url_register_types', [ $this, 'apps' ] );
        wp_cache_flush();
        parent::tear_down();
    }

    public function fields( $fields, $post_type ) {
        if ( $post_type === 'contacts' ) {
            $link = [ 'type' => 'link', 'tile' => 'other', 'default' => [ 'default' => [ 'label' => 'Link' ] ] ];
            $fields['test_files'] = [ 'name' => 'Files', 'type' => 'file_upload', 'tile' => 'other' ];
            $fields['test_links'] = [ 'name' => 'Links' ] + $link;
            $fields['test_private_links'] = [ 'name' => 'Private links', 'private' => true ] + $link;
            $fields['test_private_text'] = [ 'name' => 'Private text', 'type' => 'text', 'private' => true, 'tile' => 'other' ];
            $fields['test_tags_magic_key'] = [ 'name' => 'Private tags', 'type' => 'tags', 'private' => true, 'tile' => 'other', 'default' => [] ];
            $fields['contact_phone_work'] = [ 'name' => 'Work phone', 'type' => 'communication_channel', 'tile' => 'details' ];
        }
        return $fields;
    }

    public function apps( $types ) {
        $types['test_app']['contact'] = [ 'root' => 'test_app', 'type' => 'contact', 'meta_key' => 'test_app_contact_magic_key', 'post_type' => 'contacts', 'name' => 'App', 'actions' => [] ];
        $types['test_app']['user'] = [ 'root' => 'test_app', 'type' => 'user', 'meta_key' => 'test_app_user_magic_key', 'post_type' => 'user', 'name' => 'App', 'actions' => [] ];
        return $types;
    }

    private function user( string $role, array $caps ): int {
        $user_id = self::factory()->user->create( [ 'role' => $role ] );
        foreach ( $caps as $cap ) {
            get_user_by( 'id', $user_id )->add_cap( $cap );
        }
        return $user_id;
    }

    private function record( int $user_id, array $fields = [], string $post_type = 'contacts' ): int {
        wp_set_current_user( $user_id );
        $defaults = [ 'title' => 'Test' ] + ( $post_type === 'contacts' ? [ 'type' => 'access' ] : [] );
        $record = DT_Posts::create_post( $post_type, $fields + $defaults, true, false );
        $this->assertNotWPError( $record );
        return $record['ID'];
    }

    private function send( string $method, string $route, array $params ) {
        $request = new WP_REST_Request( $method, $route );
        foreach ( $params as $key => $value ) {
            $request->set_param( $key, $value );
        }
        return rest_do_request( $request );
    }

    private function private_method( string $class_name, string $method, ...$args ) {
        $reflection = new ReflectionMethod( $class_name, $method );
        $object = $reflection->isStatic() ? null : ( new ReflectionClass( $class_name ) )->newInstanceWithoutConstructor();
        return $reflection->invoke( $object, ...$args );
    }

    public function test_downloads_only_from_file_fields() {
        update_option( 'dt_storage_connection', [ 'enabled' => true, 'type' => 'aws', 'access_key' => 'k', 'secret_access_key' => 's', 'region' => 'r', 'bucket' => 'b', 'endpoint' => 'https://s3.test', 'id' => '1' ] );
        $contact_id = $this->record( $this->owner, [ 'nickname' => 'other.png' ] );
        $result = $this->send( 'POST', "/dt-posts/v2/contacts/$contact_id/storage_download", [ 'meta_key' => 'nickname', 'file_key' => 'other.png' ] );
        $this->assertSame( 403, $result->get_status() );
    }

    public function test_comment_meta_names() {
        $names = [ "\u{ed}mage_url", "image_url\u{200b}", 'image\\_url', 'IMAGE_URL', 'reaction_like', 'Reaction_like' ];
        $this->assertSame( [ 'note' => 'x' ], DT_Posts::remove_comment_storage_keys( array_fill_keys( $names, '1' ) + [ 'note' => 'x' ] ) );
    }

    public function test_private_tags_named_like_a_link_key() {
        $contact_id = $this->record( $this->owner, [ 'type' => 'user' ] );
        update_post_meta( $contact_id, 'corresponds_to_user', $this->owner );
        wp_set_current_user( $this->viewer );
        $result = DT_Posts::update_post( 'contacts', $contact_id, [ 'test_tags_magic_key' => [ 'values' => [ [ 'value' => 'pray' ] ] ] ] );
        $this->assertNotWPError( $result );
        $this->assertSame( [ 'pray' ], DT_Magic_URL::remove_hidden_link_keys( $result )['test_tags_magic_key'] );
        $this->assertWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_app_user_magic_key' => 'x' ] ) );
    }

    public function test_unknown_private_link_id_changes_nothing() {
        $contact_id = $this->record( $this->owner );
        $first = [ 'values' => [ [ 'value' => 'https://a.test', 'type' => 'default' ] ] ];
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_private_links' => $first ] ) );
        foreach ( [ true, false ] as $forced ) {
            $result = DT_Posts::update_post( 'contacts', $contact_id, [ 'test_private_links' => [ 'force_values' => $forced, 'values' => [ [ 'value' => 'https://b.test', 'type' => 'default', 'meta_id' => 999999 ] ] ] ] );
            $this->assertWPError( $result );
        }
        $links = DT_Posts::get_post( 'contacts', $contact_id, false )['test_private_links'];
        $this->assertSame( [ 'https://a.test' ], array_column( $links, 'value' ) );
        $gone = [ 'values' => [ [ 'meta_id' => 999999, 'delete' => true ] ] ];
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_private_links' => $gone ] ) );
    }

    public function test_private_text_never_becomes_an_object() {
        $contact_id = $this->record( $this->owner, [ 'test_private_text' => 'plain' ] );
        global $wpdb;
        $wpdb->update( $wpdb->dt_post_user_meta, [ 'meta_value' => 'O:8:"stdClass":0:{}' ], [ 'post_id' => $contact_id, 'meta_key' => 'test_private_text' ] );
        wp_cache_flush();
        $this->assertSame( '', DT_Posts::get_post( 'contacts', $contact_id, false )['test_private_text'] );
    }

    public function test_refused_channel_key_keeps_the_values() {
        $contact_id = $this->record( $this->owner, [ 'contact_phone' => [ [ 'value' => '111' ] ], 'contact_phone_work' => [ [ 'value' => '222' ] ] ] );
        $work_key = DT_Posts::get_post( 'contacts', $contact_id, false )['contact_phone_work'][0]['key'];
        foreach ( [ $work_key, 'nickname', $work_key . '_details' ] as $key ) {
            $this->assertWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'contact_phone' => [ 'force_values' => true, 'values' => [ [ 'key' => $key, 'value' => '333' ] ] ] ] ) );
        }
        $contact = DT_Posts::get_post( 'contacts', $contact_id, false );
        $this->assertSame( [ '111' ], array_column( $contact['contact_phone'], 'value' ) );
        $this->assertSame( [ '222' ], array_column( $contact['contact_phone_work'], 'value' ) );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'contact_phone_work' => [ [ 'key' => $work_key, 'value' => '444' ] ] ] ) );
    }

    public function test_file_urls_are_not_stored() {
        $contact_id = $this->record( $this->owner );
        update_post_meta( $contact_id, 'test_files', [ [ 'key' => 'own.png', 'name' => 'own' ] ] );
        $this->assertNotWPError( DT_Posts::update_post( 'contacts', $contact_id, [ 'test_files' => [ [ 'key' => 'own.png', 'name' => 'new', 'url' => 'https://bad.test', 'thumbnail_url' => 'x' ] ] ] ) );
        $this->assertSame( [ [ 'key' => 'own.png', 'name' => 'new' ] ], get_post_meta( $contact_id, 'test_files', true ) );
    }

    public function test_hidden_contacts_need_a_fixed_number_of_queries() {
        global $wpdb;
        $ids = [];
        for ( $i = 0; $i < 30; $i++ ) {
            $ids[] = $this->record( $this->owner, [ 'type' => 'personal' ] );
        }
        DT_Posts::add_shared( 'contacts', $ids[0], $this->viewer, null, false, false );
        wp_set_current_user( $this->viewer );
        $count = function ( array $list ) use ( $wpdb ) {
            wp_cache_flush();
            current_user_can( 'access_contacts' );
            $before = $wpdb->num_queries;
            $hidden = DT_Posts::get_hidden_private_contact_ids( $list );
            return [ $wpdb->num_queries - $before, $hidden ];
        };
        [ $few ] = $count( array_slice( $ids, 0, 3 ) );
        [ $many, $hidden ] = $count( $ids );
        $this->assertSame( $few, $many );
        $this->assertEqualsCanonicalizing( array_slice( $ids, 1 ), $hidden );

        $ids[] = $this->record( $this->owner );
        $ids[] = $this->record( $this->owner, [], 'groups' );
        foreach ( [ $this->owner, $this->viewer, $this->user( 'registered', [] ) ] as $user_id ) {
            wp_set_current_user( $user_id );
            $expected = array_filter( $ids, function ( $id ) {
                return DT_Posts::can_view( 'contacts', $id );
            } );
            $this->assertEqualsCanonicalizing( $expected, DT_Posts::get_viewable_ids( 'contacts', $ids ) );
        }
    }

    public function test_app_key_migration_keeps_unknown_apps_and_stops_on_errors() {
        require_once get_template_directory() . '/dt-core/migrations/abstract.php';
        require_once get_template_directory() . '/dt-core/migrations/0063-remove-user-app-key-copies.php';
        require_once get_template_directory() . '/dt-core/migrations/0064-remove-site-link-secrets-from-activity.php';
        $contact_id = $this->record( $this->owner );
        foreach ( [ 'test_app_user_magic_key' => 'abc', 'inactive_contact_app_magic_key' => 'def' ] as $key => $value ) {
            update_user_option( $this->owner, $key, $value );
            update_post_meta( $contact_id, $key, $value );
        }
        $other_id = $this->record( $this->owner );
        update_post_meta( $other_id, 'test_app_user_magic_key', 'own key' );

        $fail = function ( $query ) {
            return preg_match( '/^\s*(DELETE|UPDATE)/', $query ) ? 'BROKEN' : $query;
        };
        global $wpdb;
        $wpdb->suppress_errors( true );
        add_filter( 'query', $fail );
        $errors = 0;
        foreach ( [ 'Disciple_Tools_Migration_0063', 'Disciple_Tools_Migration_0064' ] as $class_name ) {
            try {
                ( new $class_name() )->up();
            } catch ( Exception $e ) {
                $errors++;
            }
        }
        remove_filter( 'query', $fail );
        $wpdb->suppress_errors( false );
        $this->assertSame( 2, $errors );

        ( new Disciple_Tools_Migration_0063() )->up();
        ( new Disciple_Tools_Migration_0064() )->up();
        wp_cache_flush();
        $this->assertSame( '', get_post_meta( $contact_id, 'test_app_user_magic_key', true ) );
        $this->assertSame( 'def', get_post_meta( $contact_id, 'inactive_contact_app_magic_key', true ) );
        $this->assertSame( 'own key', get_post_meta( $other_id, 'test_app_user_magic_key', true ) );
        $this->assertSame( 'abc', get_user_option( 'test_app_user_magic_key', $this->owner ) );
    }

    public function test_merge_checks_new_connections() {
        $hidden = $this->record( $this->viewer, [ 'title' => 'Hidden' ], 'groups' );
        $linked = $this->record( $this->viewer, [ 'title' => 'Linked' ], 'groups' );
        $primary = $this->record( $this->owner );
        $archived = $this->record( $this->owner );
        DT_Posts::update_post( 'contacts', $archived, [ 'groups' => [ 'values' => [ [ 'value' => $linked ] ] ] ], true, false );
        global $wpdb;
        $wpdb->delete( $wpdb->dt_share, [ 'user_id' => $this->owner, 'post_id' => $linked ] );
        wp_cache_flush();
        $merge = function ( $group_id ) use ( $primary, $archived ) {
            return DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, [ 'groups' => [ 'values' => [ [ 'value' => $group_id ] ] ] ] );
        };
        $this->assertWPError( $merge( $hidden ) );
        $this->assertFalse( DT_Posts::can_view( 'groups', $hidden ) );
        $this->assertNotWPError( $merge( $linked ) );
        $this->assertSame( [ $linked ], array_map( 'intval', array_column( DT_Posts::get_post( 'contacts', $primary, false, false )['groups'], 'ID' ) ) );
    }

    /**
     * @dataProvider merge_sources
     */
    public function test_plugins_check_a_merge_as_the_real_user( bool $copied ) {
        $group = $this->record( $this->owner, [ 'title' => 'Group' ], 'groups' );
        $connection = [ 'groups' => [ 'values' => [ [ 'value' => $group ] ] ] ];
        $primary = $this->record( $this->owner, [ 'nickname' => 'Before' ] );
        $archived = $this->record( $this->owner, $copied ? $connection : [] );
        DT_Posts::add_post_comment( 'contacts', $archived, 'Archived comment', 'comment', [], false, true );
        DT_Posts::add_shared( 'contacts', $archived, $this->viewer, null, false, false );
        $merge = function () use ( $primary, $archived, $connection, $copied ) {
            $result = DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, [ 'nickname' => 'After' ] + ( $copied ? [] : $connection ), true );
            $this->assertSame( $this->owner, get_current_user_id() );
            wp_cache_flush();
            return $result;
        };
        $state = function ( $post_id ) {
            $post = DT_Posts::get_post( 'contacts', $post_id, false, false );
            return [
                $post['nickname'] ?? '',
                array_map( 'intval', array_column( $post['groups'], 'ID' ) ),
                DT_Posts::get_post_comments( 'contacts', $post_id, false )['total'],
                array_map( 'intval', array_column( DT_Posts::get_shared_with( 'contacts', $post_id, false ), 'user_id' ) ),
                $post['overall_status']['key'],
            ];
        };
        $users = [];
        $refuse = true;
        $guard = function ( $fields, $post_type, $post_id ) use ( &$users, &$refuse, $primary ) {
            if ( $post_id === $primary && isset( $fields['groups'] ) ) {
                $users[] = get_current_user_id();
                return $refuse && get_current_user_id() ? new WP_Error( 'guard', 'Refused', [ 'status' => 403 ] ) : $fields;
            }
            return $fields;
        };
        // an update made by another callback must not change the user for the ones after it
        $nested = function ( $fields, $post_type, $post_id ) use ( $primary ) {
            if ( $post_id === $primary && isset( $fields['groups'] ) ) {
                DT_Posts::update_post( 'contacts', $primary, [ 'nickname' => 'Before' ], true, false );
            }
            return $fields;
        };
        add_filter( 'dt_post_update_fields', $guard, 50, 3 );
        add_filter( 'dt_post_update_fields', $nested, 40, 3 );
        $before = [ $state( $primary ), $state( $archived ) ];
        $this->assertWPError( $merge() );
        $this->assertSame( $before, [ $state( $primary ), $state( $archived ) ] );

        $refuse = false;
        $this->assertTrue( $merge() );
        remove_filter( 'dt_post_update_fields', $guard, 50 );
        remove_filter( 'dt_post_update_fields', $nested, 40 );
        $this->assertSame( [ $this->owner, $this->owner ], $users );
        [ $nickname, $groups, , $shared ] = $state( $primary );
        $this->assertSame( [ 'After', [ $group ] ], [ $nickname, $groups ] );
        $this->assertContains( $this->viewer, $shared );
        global $wpdb;
        $this->assertSame( '0', $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->dt_activity_log WHERE object_id = %d AND meta_key = 'nickname' AND meta_value = 'After'", $primary ) ) );
    }

    public function merge_sources(): array {
        return [ 'submitted' => [ false ], 'copied' => [ true ] ];
    }

    public function test_merge_refused_for_a_private_field_changes_nothing() {
        $primary = $this->record( $this->owner, [ 'nickname' => 'Before', 'test_private_text' => 'mine' ] );
        $archived = $this->record( $this->owner, [ 'test_private_text' => 'archived' ] );
        DT_Posts::add_post_comment( 'contacts', $archived, 'Archived comment', 'comment', [], false, true );
        $merge = function () use ( $primary, $archived ) {
            $result = DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, [ 'nickname' => 'After', 'test_private_text' => '' ], true );
            $this->assertSame( $this->owner, get_current_user_id() );
            wp_cache_flush();
            return $result;
        };
        $state = function () use ( $primary ) {
            $post = DT_Posts::get_post( 'contacts', $primary, false );
            return [ $post['nickname'], $post['test_private_text'] ?? '', count( get_comments( [ 'post_id' => $primary, 'type' => 'comment' ] ) ) ];
        };
        $guard = function ( $fields ) {
            return isset( $fields['test_private_text'] ) ? new WP_Error( 'guard', 'Refused', [ 'status' => 403 ] ) : $fields;
        };
        add_filter( 'dt_post_update_fields', $guard, 50 );
        $this->assertWPError( $merge() );
        remove_filter( 'dt_post_update_fields', $guard, 50 );
        $this->assertSame( [ 'Before', 'mine', 0 ], $state() );

        $this->assertTrue( $merge() );
        $this->assertSame( [ 'After', '', 1 ], $state(), 'a private field cleared in the merge stays empty' );
    }

    public function test_connection_a_plugin_removes_from_a_merge_stays_on_the_archived_record() {
        $kept = $this->record( $this->owner, [ 'title' => 'Kept' ], 'groups' );
        $moved = $this->record( $this->owner, [ 'title' => 'Moved' ], 'groups' );
        $primary = $this->record( $this->owner );
        $archived = $this->record( $this->owner, [ 'groups' => [ 'values' => [ [ 'value' => $kept ], [ 'value' => $moved ] ] ] ] );
        $guard = function ( $fields, $post_type, $post_id ) use ( $primary, $kept ) {
            if ( $post_id === $primary && isset( $fields['groups']['values'] ) ) {
                $fields['groups']['values'] = array_filter( $fields['groups']['values'], function ( $group ) use ( $kept ) {
                    return (int) $group['value'] !== $kept;
                } );
            }
            return $fields;
        };
        add_filter( 'dt_post_update_fields', $guard, 50, 3 );
        $this->assertTrue( DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, [] ) );
        remove_filter( 'dt_post_update_fields', $guard, 50 );
        wp_cache_flush();
        $groups = function ( $post_id ) {
            return array_map( 'intval', array_column( DT_Posts::get_post( 'contacts', $post_id, false, false )['groups'], 'ID' ) );
        };
        $this->assertSame( [ [ $moved ], [ $kept ] ], [ $groups( $primary ), $groups( $archived ) ] );
    }

    public function test_merge_copies_tasks_and_links_once() {
        $task = function ( $text ) {
            return [ 'values' => [ [ 'value' => $text, 'date' => '2026-01-01' ] ] ];
        };
        $links = function ( ...$urls ) {
            $values = array_map( function ( $url ) {
                return [ 'value' => $url, 'type' => 'default' ];
            }, $urls );
            return [ 'values' => $values ];
        };
        $primary = $this->record( $this->owner, [ 'tasks' => $task( 'one' ), 'test_links' => $links( 'https://a.test' ) ] );
        $archived = $this->record( $this->owner, [ 'tasks' => $task( 'two' ), 'test_links' => $links( 'https://a.test', 'https://b.test' ) ] );
        $this->assertNotWPError( DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, [] ) );
        wp_cache_flush();
        $contact = DT_Posts::get_post( 'contacts', $primary, false );
        $this->assertEqualsCanonicalizing( [ 'one', 'two' ], array_column( $contact['tasks'], 'value' ) );
        $this->assertSame( [ 'https://a.test', 'https://b.test' ], array_column( $contact['test_links'], 'value' ) );
    }

    public function test_transfer_leaves_out_site_specific_meta() {
        $meta = [ 'corresponds_to_user' => [ '1' ], 'test_app_user_magic_key' => [ 'x' ], 'nickname' => [ 'n' ] ];
        $this->assertSame( [ 'nickname' => [ 'n' ] ], $this->private_method( 'Disciple_Tools_Contacts_Transfer', 'remove_site_specific_meta', $meta ) );
    }

    public function test_activity_feed_reads_past_hidden_records() {
        global $wpdb;
        $open = $this->record( $this->owner, [ 'title' => 'Open' ] );
        $private = $this->record( $this->owner, [ 'type' => 'personal' ] );
        $wpdb->delete( $wpdb->dt_activity_log, [ 'object_id' => $open ] );
        for ( $i = 0; $i < 211; $i++ ) {
            $wpdb->insert( $wpdb->dt_activity_log, [ 'action' => 'field_update', 'object_subtype' => 'nickname', 'meta_key' => 'nickname', 'object_type' => 'contacts', 'object_id' => $i ? $private : $open, 'object_name' => 'x', 'user_id' => $this->owner, 'hist_time' => 100 + $i, 'field_type' => 'text' ] );
            $this->assertSame( '', $wpdb->last_error );
        }
        wp_set_current_user( $this->viewer );
        $rows = DT_User_Metrics::get_user_activity( $this->owner, [ 'field_update' ] );
        $this->assertSame( [ $open ], array_values( array_unique( array_map( 'intval', array_column( $rows, 'object_id' ) ) ) ) );
    }

    public function test_roles_of_administrators_are_protected() {
        $manager = $this->user( 'user_manager', [ 'promote_users', 'list_users' ] );
        $admin = $this->user( 'administrator', [ 'manage_dt' ] );
        wp_set_current_user( $manager );
        $this->assertWPError( Disciple_Tools_Users::update_settings_on_user( $admin, [ 'save_roles' => [ 'multiplier' ] ] ) );
        $this->assertContains( 'administrator', get_user_by( 'id', $admin )->roles );
        $roles = Disciple_Tools_Users::update_settings_on_user( $this->owner, [ 'save_roles' => [ 'multiplier', 'no_such_role' ] ] );
        $this->assertSame( [ 'multiplier' ], $roles );
    }

    public function test_signup_keeps_an_existing_user_link() {
        $contact_id = $this->record( $this->owner, [ 'type' => 'user' ] );
        update_post_meta( $contact_id, 'corresponds_to_user', $this->owner );
        update_user_option( $this->owner, 'corresponds_to_contact', $contact_id );
        $_POST['corresponds_to_contact_id'] = $contact_id;
        $this->private_method( 'DT_User_Hooks_And_Configuration', 'after_signup_user', 'someone', 'someone@a.test' );
        unset( $_POST['corresponds_to_contact_id'] );
        $this->assertSame( '', get_post_meta( $contact_id, 'corresponds_to_user_name', true ) );
    }

    public function test_error_log_action_in_any_case() {
        wp_set_current_user( $this->owner );
        foreach ( [ 'error_log', 'ERROR_LOG', ' Error_Log ', "\u{e9}rror_log" ] as $action ) {
            $this->assertSame( 400, $this->send( 'POST', '/dt-core/v1/activity', [ 'action' => $action ] )->get_status() );
        }
    }

    public function test_highlights_show_the_baptism_of_the_baptized() {
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/personal/activity-highlights.php';
        $class_name = 'Disciple_Tools_Metrics_Personal_Activity_Highlights';
        $by = function ( $id ) {
            return [ 'values' => [ [ 'value' => $id ] ] ];
        };
        $me = $this->record( $this->owner, [ 'title' => 'Me', 'type' => 'user' ] );
        update_user_option( $this->owner, 'corresponds_to_contact', $me );
        $mine = $this->record( $this->owner, [ 'title' => 'Mine', 'assigned_to' => $this->owner ] );
        $child = $this->record( $this->owner, [ 'title' => 'Child' ] );
        DT_Posts::update_post( 'contacts', $mine, [ 'baptism_date' => '2026-01-05', 'baptized_by' => $by( $me ) ], true, false );
        DT_Posts::update_post( 'contacts', $child, [ 'baptism_date' => '2026-02-05', 'baptized_by' => $by( $mine ) ], true, false );
        DT_Posts::update_post( 'contacts', $me, [ 'baptism_date' => '2020-02-05', 'baptized_by' => $by( $child ) ], true, false );

        $this->assertSame( [ 'Mine' ], array_column( $this->private_method( $class_name, 'get_baptisms', null, null ), 'contact' ) );
        foreach ( $this->private_method( $class_name, 'get_baptisms_by_others', null, null ) as $row ) {
            $this->assertSame( 'connection to', $row['connection_direction'] );
            $this->assertSame( (string) strtotime( $row['to_name'] === 'Child' ? '2026-02-05' : ( $row['to_name'] === 'Me' ? '2020-02-05' : '2026-01-05' ) ), $row['baptism_date'] );
        }
    }

    public function test_metrics_refuse_filters_that_reveal_hidden_values() {
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/records/dynamic-records-map.php';
        $strategist = $this->user( 'strategist', [ 'access_contacts', 'view_project_metrics' ] );
        wp_set_current_user( $strategist );
        $map = ( new ReflectionClass( 'DT_Metrics_Dynamic_Records_Map' ) )->newInstanceWithoutConstructor();
        $map->base_slug = 'records';
        $status = function ( $query ) use ( $map ) {
            $request = new WP_REST_Request( 'POST', '/' );
            $request->set_body_params( [ 'post_type' => 'contacts', 'query' => $query ] );
            return is_wp_error( $map->get_grid_totals( $request ) );
        };
        $this->assertTrue( $status( [ 'contact_phone' => [ '123' ] ] ) );
        $this->assertTrue( $status( [ [ [ 'nickname' => [ 'x' ] ] ] ] ) );
        $this->assertTrue( $status( [ 'name' => 'x' ] ) );
        $this->assertFalse( $status( [ 'overall_status' => [ 'active' ] ] ) );
    }

    public function test_option_keys_of_the_older_fields_tab() {
        require_once get_template_directory() . '/dt-core/admin/menu/tabs/abstract-tabs-base.php';
        require_once get_template_directory() . '/dt-core/admin/menu/tabs/tab-custom-fields.php';
        $html = '<img src=x onerror=alert(1)>';
        $this->private_method( 'Disciple_Tools_Tab_Custom_Fields', 'process_edit_field', [
            'post_type' => 'contacts',
            'field_key' => 'age',
            'field_icon' => '',
            "field_option_$html" => 'Bad',
            "option_description_$html" => 'Bad',
            'delete_option' => $html,
            'field_option_<19' => 'Under 19',
            'restore_option' => '&lt;19',
        ] );
        $this->assertSame( [ '<19' => [ 'label' => 'Under 19', 'deleted' => false ] ], get_option( 'dt_field_customizations' )['contacts']['age']['default'] );
    }

    public function test_translations_of_a_yes_no_field() {
        wp_set_current_user( $this->user( 'administrator', [ 'manage_dt' ] ) );
        update_option( 'dt_field_customizations', [ 'contacts' => [ 'yes_no' => [ 'name' => 'Yes', 'type' => 'boolean', 'default' => true ] ] ] );
        $request = new WP_REST_Request( 'POST', '/' );
        foreach ( [ 'post_type' => 'contacts', 'field_id' => 'yes_no', 'field_type' => 'boolean', 'translations' => [ 'translations' => [ [ 'locale' => 'fr_FR', 'value' => 'Oui' ] ] ] ] as $key => $value ) {
            $request->set_param( $key, $value );
        }
        $result = ( new ReflectionClass( 'DT_Admin_Endpoints' ) )->newInstanceWithoutConstructor()->update_custom_field_translations( $request );
        $this->assertSame( [ 'fr_FR' => 'Oui' ], $result['translations'] );
        $this->assertTrue( get_option( 'dt_field_customizations' )['contacts']['yes_no']['default'] );
    }

    public function test_locations_of_a_user_with_the_same_id_stay() {
        global $wpdb;
        $contact_id = $this->record( $this->owner );
        $row = [ 'post_id' => $contact_id, 'postmeta_id_location_grid' => 0, 'grid_id' => 1, 'lng' => 1, 'lat' => 1, 'level' => 'admin0', 'source' => 'user', 'label' => 'x' ];
        $wpdb->insert( $wpdb->dt_location_grid_meta, $row + [ 'post_type' => 'users' ] );
        $user_row = $wpdb->insert_id;
        $this->assertNull( Location_Grid_Meta::get_existing_grid_id_by_lat_lng( $contact_id, 1, 1 ) );
        $wpdb->insert( $wpdb->dt_location_grid_meta, $row + [ 'post_type' => 'contacts' ] );
        Location_Grid_Meta::delete_location_grid_meta( $contact_id, 'grid_meta_id', $user_row );
        Location_Grid_Meta::delete_location_grid_meta( $contact_id, 'all', 0 );
        $this->assertSame( [ 'users' ], $wpdb->get_col( $wpdb->prepare( "SELECT post_type FROM $wpdb->dt_location_grid_meta WHERE post_id = %d", $contact_id ) ) );
    }

    public function test_site_can_switch_off_network_storage() {
        if ( !is_multisite() ) {
            $this->markTestSkipped( 'Multisite only.' );
        }
        update_site_option( 'dt_storage_multisite_connection', [ 'enabled' => true, 'type' => 'aws', 'access_key' => 'k', 'secret_access_key' => 's', 'region' => 'r', 'bucket' => 'b', 'endpoint' => '', 'id' => '1' ] );
        $this->assertTrue( DT_Storage_API::is_enabled() );
        update_option( 'dt_storage_connection', [ 'network_disabled' => true ] );
        $this->assertFalse( DT_Storage_API::is_enabled() );
        $this->assertTrue( DT_Storage_API::uses_network_connection() );
    }

    public function test_merge_keeps_one_private_value_per_user() {
        global $wpdb;
        foreach ( [
            [ 'primary', [], 'primary' ],
            [ 'primary', [ 'test_private_text' => 'archived' ], 'archived' ],
            [ '', [], 'archived' ],
        ] as [ $value, $submitted, $expected ] ) {
            $primary = $this->record( $this->owner );
            $archived = $this->record( $this->owner );
            DT_Posts::update_post( 'contacts', $primary, [ 'test_private_text' => 'first' ] );
            DT_Posts::update_post( 'contacts', $primary, [ 'test_private_text' => $value ] );
            DT_Posts::update_post( 'contacts', $archived, [ 'test_private_text' => 'archived' ] );
            $this->assertNotWPError( DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary, $archived, $submitted ) );
            $values = $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM $wpdb->dt_post_user_meta WHERE post_id = %d AND meta_key = 'test_private_text'", $primary ) );
            $this->assertSame( [ $expected ], $values );
        }
    }

    public function test_contact_app_stays_off() {
        $key = 'test_app_contact_magic_key';
        $contact_id = $this->record( $this->owner, [ 'type' => 'user' ] );
        update_post_meta( $contact_id, 'corresponds_to_user', $this->owner );
        update_user_option( $this->owner, 'corresponds_to_contact', $contact_id );
        $link = function () use ( $contact_id ) {
            return DT_Magic_URL::get_link_url_for_post( 'contacts', $contact_id, 'test_app', 'contact' );
        };
        $this->assertNotSame( '', $link() );
        $this->assertSame( 'removed', Disciple_Tools_Users::app_switch( $this->owner, $key )['response'] );
        $this->assertSame( '', $link() );
        $this->assertSame( '', get_post_meta( $contact_id, $key, true ) );
        $new_key = Disciple_Tools_Users::app_switch( $this->owner, $key )['response'];
        $this->assertStringEndsWith( $new_key, untrailingslashit( $link() ) );
        $this->assertSame( $new_key, Disciple_Tools_Users::get_app_key( $this->owner, $key ) );
    }

    public function test_shared_location_grid_belongs_to_network_administrators() {
        if ( !is_multisite() ) {
            $this->markTestSkipped( 'Multisite only.' );
        }
        require_once get_template_directory() . '/dt-mapping/mapping-admin.php';
        global $wpdb;
        $grid_id = (int) $wpdb->get_var( "SELECT MIN(grid_id) FROM $wpdb->dt_location_grid" );
        if ( !$grid_id ) {
            $grid_id = 1;
            $wpdb->insert( $wpdb->dt_location_grid, [ 'grid_id' => 1, 'name' => 'World', 'alt_name' => 'World', 'level' => -3 ] );
        }
        wp_set_current_user( $this->user( 'dt_admin', [ 'manage_dt' ] ) );
        $admin = DT_Mapping_Module_Admin::instance();
        $rename = function ( $id, $name ) use ( $admin ) {
            return $admin->process_rest_edits( [ 'key' => 'name', 'grid_id' => $id, 'value' => $name ] );
        };
        $this->assertTrue( $rename( $grid_id, 'Own grid' ) );
        add_filter( 'dt_using_multisite_location_grid_table', '__return_true' );
        $this->assertWPError( $rename( $grid_id, 'Shared grid' ) );
        $added = $admin->process_rest_edits( [ 'key' => 'sub_location', 'grid_id' => $grid_id, 'value' => [ 'name' => 'Added' ] ] );
        $this->assertTrue( $rename( $added['grid_id'], 'Added here' ) );
        $wpdb->update( $wpdb->dt_location_grid, [ 'name' => 'Of another site' ], [ 'grid_id' => $added['grid_id'] ] );
        $this->assertFalse( DT_Mapping_Module_Admin::can_change_location( $added['grid_id'] ) );
        ob_start();
        $admin->run_loop( 1 );
        $this->assertStringContainsString( 'Only network administrators', ob_get_clean() );
        remove_filter( 'dt_using_multisite_location_grid_table', '__return_true' );
    }

    public function test_map_points_only_by_select_fields() {
        require_once get_template_directory() . '/dt-metrics/charts-base.php';
        require_once get_template_directory() . '/dt-metrics/records/dynamic-records-map.php';
        wp_set_current_user( $this->viewer );
        $map = ( new ReflectionClass( 'DT_Metrics_Dynamic_Records_Map' ) )->newInstanceWithoutConstructor();
        $has_response = function ( $key, $type ) use ( $map ) {
            $request = new WP_REST_Request( 'POST', '/' );
            $request->set_body_params( [ 'post_type' => 'contacts', 'slug' => 'records', 'field_key' => $key, 'field_type' => $type, 'field_values' => [ 'x' ] ] );
            return !empty( $map->post_type_geojson( $request )['response'] );
        };
        $this->assertFalse( $has_response( 'contact_phone_a1b', 'key_select' ) );
        $this->assertFalse( $has_response( 'contact_phone', 'multi_select' ) );
        $args = [ 'field_key' => 'contact_phone_a1b', 'field_type' => true, 'field_values' => [ 'x' ] ];
        Disciple_Tools_Mapping_Queries::post_type_geojson( 'contacts', $args );
        global $wpdb;
        $this->assertStringNotContainsString( 'contact_phone_a1b', $wpdb->last_query );
        $this->assertTrue( $has_response( 'overall_status', 'key_select' ) );
    }

    public function test_readded_user_gets_the_contact_link_back() {
        $contact_id = $this->record( $this->owner, [ 'type' => 'user' ] );
        update_user_option( $this->owner, 'corresponds_to_contact', $contact_id );
        DT_User_Hooks_And_Configuration::user_register_hook( $this->owner );
        $this->assertSame( (string) $this->owner, get_post_meta( $contact_id, 'corresponds_to_user', true ) );
    }
}
