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

        // Only keys known to belong to user apps. Links to contact apps are looked up on the contact, and an app whose
        // plugin is inactive can't be told apart.
        $user_app_keys = array_keys( array_filter( DT_Magic_URL::registered_types_static( true ), function ( $app ){
            return ( $app['post_type'] ?? '' ) === 'user';
        } ) );
        $declared_keys = Disciple_Tools_Users::get_declared_app_keys();

        // only rows that match a user's own key, so keys that belong to the contact are kept
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        foreach ( array_unique( array_merge( $user_app_keys, $declared_keys ) ) as $app_key ) {
            $values = $wpdb->get_col( $wpdb->prepare( "
                SELECT DISTINCT meta_value FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value NOT IN ( '', '0' )
            ", $wpdb->get_blog_prefix() . $app_key ) );
            $this->check_query( empty( $wpdb->last_error ) );
            foreach ( array_chunk( $values, 500 ) as $chunk ) {
                $chunk_sql = dt_array_to_sql( $chunk );
                $this->check_query( $wpdb->query( $wpdb->prepare( "
                    DELETE FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value IN ( $chunk_sql )
                ", $app_key ) ) );
            }
        }

        $declared_keys_sql = dt_array_to_sql( $declared_keys ?: [ 'none' ] );
        $this->check_query( $wpdb->query( $wpdb->prepare( "
            DELETE FROM $wpdb->dt_activity_log
            WHERE meta_key LIKE %s OR meta_key IN ( $declared_keys_sql )
        ", $magic_key_like ) ) );
        // phpcs:enable
    }

    /**
     * An exception keeps the migration number, so the migration runs again later.
     */
    private function check_query( $result ) {
        global $wpdb;
        if ( $result === false ) {
            throw new Exception( "Could not remove app key copies: $wpdb->last_error" );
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
