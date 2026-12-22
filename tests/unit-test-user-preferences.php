<?php

class User_Preferences_Test extends WP_UnitTestCase {

    public function test_only_known_preferences_can_be_switched() {
        global $wpdb;
        $user_id = self::factory()->user->create( [ 'role' => 'multiplier' ] );
        wp_set_current_user( $user_id );
        update_user_option( $user_id, 'allowed_sources', [ 'restrict_all_sources' ] );

        foreach ( [ $wpdb->prefix . 'allowed_sources', $wpdb->prefix . 'capabilities', 'session_tokens', [ 'dt_follow_all' ], 'dt_follow_all' ] as $key ) {
            $this->assertFalse( Disciple_Tools_Users::is_preference_key( $key ) );
        }
        $request = new WP_REST_Request( 'POST', '/dt/v1/users/switch_preference' );
        $request->set_param( 'preference_key', $wpdb->prefix . 'allowed_sources' );
        $this->assertSame( 400, rest_do_request( $request )->get_status() );
        $this->assertSame( [ 'restrict_all_sources' ], get_user_option( 'allowed_sources', $user_id ) );

        $type = array_key_first( dt_get_site_notification_defaults()['types'] );
        foreach ( [ $type . '_web', $type . '_email' ] as $key ) {
            $request->set_param( 'preference_key', $key );
            $this->assertSame( 200, rest_do_request( $request )->get_status(), $key );
        }
    }

    public function test_only_users_with_access_to_all_contacts_can_follow_all() {
        $multiplier_id = self::factory()->user->create( [ 'role' => 'multiplier' ] );
        $dispatcher_id = self::factory()->user->create( [ 'role' => 'dispatcher' ] );
        get_user_by( 'id', $dispatcher_id )->add_cap( 'dt_all_access_contacts' );
        update_user_meta( $multiplier_id, 'dt_follow_all', '1' );

        wp_set_current_user( $dispatcher_id );
        $request = new WP_REST_Request( 'POST', '/dt/v1/users/switch_preference' );
        $request->set_param( 'preference_key', 'dt_follow_all' );
        $this->assertSame( 200, rest_do_request( $request )->get_status() );

        $contact = DT_Posts::create_post( 'contacts', [ 'title' => 'Followed', 'type' => 'access' ], true, false );
        $notified = apply_filters( 'dt_filter_users_receiving_comment_notification', [], 'contacts', $contact['ID'], 'comment' );
        $this->assertContains( $dispatcher_id, $notified );
        $this->assertNotContains( $multiplier_id, $notified );
    }
}
