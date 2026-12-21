<?php
if ( !defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly

/**
 * Class Disciple_Tools_Migration_0063
 *
 * Remove user app magic link keys that were copied onto the user's contact,
 * and magic link keys that were written to the activity log.
 */
class Disciple_Tools_Migration_0063 extends Disciple_Tools_Migration {
    public function up() {
        global $wpdb;
        $magic_key_like = '%' . $wpdb->esc_like( '_magic_key' ) . '%';

        // only rows that match the user's own key, so keys that belong to the contact are kept
        $wpdb->query( $wpdb->prepare( "
            DELETE pm FROM $wpdb->postmeta pm
            INNER JOIN $wpdb->postmeta cu ON ( cu.post_id = pm.post_id AND cu.meta_key = 'corresponds_to_user' )
            INNER JOIN $wpdb->usermeta um ON ( um.user_id = cu.meta_value AND um.meta_key = CONCAT( %s, pm.meta_key ) AND um.meta_value = pm.meta_value )
            WHERE pm.meta_key LIKE %s
        ", $wpdb->get_blog_prefix(), $magic_key_like ) );

        $wpdb->query( $wpdb->prepare( "
            DELETE FROM $wpdb->dt_activity_log
            WHERE meta_key LIKE %s
        ", $magic_key_like ) );
    }

    public function down() {
    }

    public function test() {
    }

    public function get_expected_tables(): array {
        return [];
    }
}
