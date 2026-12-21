<?php

class User_Preferences_Test extends WP_UnitTestCase {

    public function test_only_known_preferences_can_be_switched() {
        global $wpdb;
        $user_id = self::factory()->user->create( [ 'role' => 'multiplier' ] );
        wp_set_current_user( $user_id );
        update_user_option( $user_id, 'allowed_sources', [ 'restrict_all_sources' ] );

        foreach ( [ $wpdb->prefix . 'allowed_sources', $wpdb->prefix . 'capabilities', 'session_tokens', [ 'dt_follow_all' ] ] as $key ) {
            $this->assertFalse( Disciple_Tools_Users::is_preference_key( $key ) );
        }
        $request = new WP_REST_Request( 'POST', '/dt/v1/users/switch_preference' );
        $request->set_param( 'preference_key', $wpdb->prefix . 'allowed_sources' );
        $this->assertSame( 400, rest_do_request( $request )->get_status() );
        $this->assertSame( [ 'restrict_all_sources' ], get_user_option( 'allowed_sources', $user_id ) );

        $type = array_key_first( dt_get_site_notification_defaults()['types'] );
        foreach ( [ 'dt_follow_all', $type . '_web', $type . '_email' ] as $key ) {
            $request->set_param( 'preference_key', $key );
            $this->assertSame( 200, rest_do_request( $request )->get_status(), $key );
        }
    }
}
