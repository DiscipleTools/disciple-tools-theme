<?php
/**
 * Links, files and app keys that must survive edits and merges.
 */
class Merge_Links_Apps_Test extends WP_UnitTestCase {

    private $user_id;

    public function set_up() {
        parent::set_up();
        add_filter( 'dt_custom_fields_settings', [ $this, 'fields' ], 99, 2 );
        add_filter( 'dt_magic_url_register_types', [ $this, 'apps' ] );
        wp_cache_flush();
        $this->user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
        wp_set_current_user( $this->user_id );
        foreach ( [ 'access_contacts', 'create_contacts', 'dt_all_access_contacts', 'manage_dt' ] as $cap ) {
            wp_get_current_user()->add_cap( $cap );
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
            $fields['test_links'] = [ 'name' => 'Links', 'type' => 'link', 'tile' => 'other', 'default' => [ 'default' => [ 'label' => 'Link' ] ] ];
            $fields['test_files'] = [ 'name' => 'Files', 'type' => 'file_upload', 'tile' => 'other' ];
        }
        return $fields;
    }

    public function apps( $types ) {
        $types['test_app']['contact'] = [ 'root' => 'test_app', 'type' => 'contact', 'meta_key' => 'test_app_contact_magic_key', 'post_type' => 'contacts', 'name' => 'App', 'actions' => [] ];
        $types['test_app']['user'] = [ 'root' => 'test_app', 'type' => 'user', 'meta_key' => 'test_app_user_magic_key', 'post_type' => 'user', 'name' => 'App', 'actions' => [] ];
        return $types;
    }

    private function contact( array $fields = [] ): array {
        $contact = DT_Posts::create_post( 'contacts', $fields + [ 'title' => 'Test', 'type' => 'access' ], true, false );
        $this->assertNotWPError( $contact );
        return $contact;
    }

    private function links( ...$urls ): array {
        return [
        'values' => array_map( function ( $url ) {
            return [ 'value' => $url, 'type' => 'default' ];
        }, $urls )
        ];
    }

    private function urls( int $contact_id ): array {
        $contact = DT_Posts::get_post( 'contacts', $contact_id, false, false );
        return array_column( $contact['test_links'] ?? [], 'value' );
    }

    /**
     * @dataProvider delete_flags
     */
    public function test_force_values_removes_one_link_and_keeps_the_rest( $flag ) {
        $contact = $this->contact( [ 'test_links' => $this->links( 'https://a.test', 'https://b.test' ) ] );
        [ $a, $b ] = $contact['test_links'];
        $result = DT_Posts::update_post( 'contacts', $contact['ID'], [
            'title' => 'Saved',
            'test_links' => [
            'force_values' => true,
            'values' => [
            [ 'value' => $a['value'], 'type' => 'default', 'meta_id' => $a['meta_id'], 'delete' => $flag ],
            [ 'value' => $b['value'], 'type' => 'default', 'meta_id' => $b['meta_id'] ],
            [ 'value' => 'https://c.test', 'type' => 'default' ],
            ]
            ]
        ], true, false );
        $this->assertNotWPError( $result );
        $this->assertSame( 'Saved', $result['title'] );
        $this->assertSame( [ 'https://b.test', 'https://c.test' ], $this->urls( $contact['ID'] ) );
    }

    public function delete_flags(): array {
        return [ 'true' => [ true ], 'string' => [ '1' ], 'number' => [ 1 ] ];
    }

    public function test_refused_force_values_keeps_all_links() {
        $other = $this->contact( [ 'test_links' => $this->links( 'https://other.test' ) ] );
        $contact = $this->contact( [ 'test_links' => $this->links( 'https://a.test' ) ] );
        foreach ( [
            [ 'value' => 'x', 'type' => 'default', 'meta_id' => $other['test_links'][0]['meta_id'] ],
            [ 'type' => 'default' ],
            [ 'value' => 'https://no-type.test' ],
        ] as $bad ) {
            $this->assertWPError( DT_Posts::update_post( 'contacts', $contact['ID'], [ 'test_links' => [ 'force_values' => true, 'values' => [ $bad ] ] ], true, false ) );
            $this->assertSame( [ 'https://a.test' ], $this->urls( $contact['ID'] ) );
        }
        $this->assertSame( [ 'https://other.test' ], $this->urls( $other['ID'] ) );
    }

    public function test_merge_adds_links_and_files_of_the_archived_record() {
        $primary = $this->contact( [ 'test_links' => $this->links( 'https://a.test' ) ] );
        $archived = $this->contact( [ 'test_links' => $this->links( 'https://b.test' ) ] );
        update_post_meta( $primary['ID'], 'test_files', [ [ 'key' => 'contacts/one.png', 'name' => 'one' ] ] );
        update_post_meta( $archived['ID'], 'test_files', [ [ 'key' => 'contacts/two.png', 'name' => 'two' ] ] );
        $link = $archived['test_links'][0];
        $result = DT_Duplicate_Checker_And_Merging::merge_posts( 'contacts', $primary['ID'], $archived['ID'], [
            'test_links' => [ 'values' => [ [ 'value' => $link['value'], 'type' => 'default', 'meta_id' => $link['meta_id'] ] ] ],
            'test_files' => [ [ 'key' => 'contacts/two.png', 'name' => 'two' ] ],
        ] );
        $this->assertTrue( $result );
        $this->assertSame( [ 'https://a.test', 'https://b.test' ], $this->urls( $primary['ID'] ) );
        $this->assertSame( [ 'contacts/one.png', 'contacts/two.png' ], array_column( get_post_meta( $primary['ID'], 'test_files', true ), 'key' ) );
        $this->assertEmpty( get_post_meta( $archived['ID'], 'test_files', true ) );
    }

    public function test_built_in_option_with_special_characters_can_be_edited() {
        $edit = function ( $key ) {
            $request = new WP_REST_Request( 'POST', '/' );
            foreach ( [ 'post_type' => 'contacts', 'tile_key' => 'details', 'field_key' => 'age', 'field_option_key' => $key, 'new_field_option_label' => 'Young' ] as $name => $value ) {
                $request->set_param( $name, $value );
            }
            return Disciple_Tools_Admin_Settings_Endpoints::edit_field_option( $request );
        };
        require_once get_template_directory() . '/dt-core/admin/admin-settings-endpoints.php';
        $this->assertSame( 'Young', $edit( '<19' )['label'] );
        $this->assertWPError( $edit( '"><b>' ) );
    }

    public function test_app_switch_follows_the_key_the_link_uses() {
        $contact = $this->contact( [ 'type' => 'user' ] );
        update_post_meta( $contact['ID'], 'corresponds_to_user', $this->user_id );
        update_user_option( $this->user_id, 'corresponds_to_contact', $contact['ID'] );
        $key = 'test_app_contact_magic_key';

        update_post_meta( $contact['ID'], $key, 'existing' );
        $this->assertSame( 'existing', Disciple_Tools_Users::get_app_key( $this->user_id, $key ), 'a key on the contact shows as on' );
        $this->assertSame( 'removed', Disciple_Tools_Users::app_switch( $this->user_id, $key )['response'] );
        $this->assertSame( '', Disciple_Tools_Users::get_app_key( $this->user_id, $key ) );

        update_user_option( $this->user_id, $key, 'stale' );
        $this->assertSame( '', Disciple_Tools_Users::get_app_key( $this->user_id, $key ), 'a key only on the user opens nothing' );
        $new = Disciple_Tools_Users::app_switch( $this->user_id, $key )['response'];
        $this->assertSame( $new, get_post_meta( $contact['ID'], $key, true ) );

        $user_key = 'test_app_user_magic_key';
        $new = Disciple_Tools_Users::app_switch( $this->user_id, $user_key )['response'];
        $this->assertSame( $new, Disciple_Tools_Users::get_app_key( $this->user_id, $user_key ) );
        $this->assertEmpty( get_post_meta( $contact['ID'], $user_key, true ) );
    }
}
