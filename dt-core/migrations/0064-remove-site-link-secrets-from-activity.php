<?php
if ( !defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Class Disciple_Tools_Migration_0064
 *
 * Replace site link keys in the activity log with the ID of the site link,
 * and remove logged changes to site link secrets.
 */
class Disciple_Tools_Migration_0064 extends Disciple_Tools_Migration {
    public function up() {
        global $wpdb;
        foreach ( Site_Link_System::get_site_keys() as $site_key => $site_link ) {
            $this->check_query( $wpdb->update(
                $wpdb->dt_activity_log,
                [ 'user_caps' => 'site_link:' . (int) ( $site_link['post_id'] ?? 0 ) ],
                [ 'user_caps' => $site_key ]
            ) );
        }
        // keys of site links that are gone
        $this->check_query( $wpdb->query( "
            UPDATE $wpdb->dt_activity_log
            SET user_caps = 'site_link:0'
            WHERE user_caps REGEXP '^[a-f0-9]{32}$'
        " ) );
        $this->check_query( $wpdb->query( "
            DELETE FROM $wpdb->dt_activity_log
            WHERE object_type = 'site_link_system'
            AND meta_key IN ( 'token', 'site_key', 'dev_key' )
        " ) );
    }

    /**
     * An exception keeps the migration number, so the migration runs again later.
     */
    private function check_query( $result ) {
        global $wpdb;
        if ( $result === false ) {
            throw new Exception( "Could not remove site link secrets: $wpdb->last_error" );
        }
    }

    public function down() {
    }

    public function test() {
    }

    public function get_expected_tables(): array {
        return [];
    }
}
