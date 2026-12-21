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

        // links to contact apps are looked up on the contact, so their keys have to stay there
        $contact_app_keys = array_keys( array_filter( DT_Magic_URL::registered_types_static( true ), function ( $app ){
            return ( $app['post_type'] ?? '' ) !== 'user';
        } ) );
        $contact_app_keys_sql = dt_array_to_sql( $contact_app_keys ?: [ 'none' ] );

        $declared_keys_sql = dt_array_to_sql( Disciple_Tools_Users::get_declared_app_keys() ?: [ 'none' ] );

        // only rows that match the user's own key, so keys that belong to the contact are kept
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query( $wpdb->prepare( "
            DELETE pm FROM $wpdb->postmeta pm
            INNER JOIN $wpdb->postmeta cu ON ( cu.post_id = pm.post_id AND cu.meta_key = 'corresponds_to_user' )
            INNER JOIN $wpdb->usermeta um ON ( um.user_id = cu.meta_value AND um.meta_key = CONCAT( %s, pm.meta_key ) AND um.meta_value = pm.meta_value )
            WHERE ( pm.meta_key LIKE %s OR pm.meta_key IN ( $declared_keys_sql ) )
            AND pm.meta_key NOT IN ( $contact_app_keys_sql )
        ", $wpdb->get_blog_prefix(), $magic_key_like ) );

        $wpdb->query( $wpdb->prepare( "
            DELETE FROM $wpdb->dt_activity_log
            WHERE meta_key LIKE %s OR meta_key IN ( $declared_keys_sql )
        ", $magic_key_like ) );
        // phpcs:enable
    }

    public function down() {
    }

    public function test() {
    }

    public function get_expected_tables(): array {
        return [];
    }
}
