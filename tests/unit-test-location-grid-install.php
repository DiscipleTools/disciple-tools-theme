<?php

class Location_Grid_Install_Test extends WP_UnitTestCase {

    private $mirror;

    public function set_up() {
        parent::set_up();
        $this->mirror = trailingslashit( get_temp_dir() ) . 'dt-grid-mirror-' . wp_generate_password( 8, false );
        wp_mkdir_p( $this->mirror . '/location_grid' );
        add_filter( 'disciple_tools_theme_data_url', [ $this, 'mirror_url' ] );
        require_once get_template_directory() . '/dt-mapping/mapping-admin.php';
    }

    public function tear_down() {
        remove_filter( 'disciple_tools_theme_data_url', [ $this, 'mirror_url' ] );
        array_map( 'unlink', glob( $this->mirror . '/location_grid/*' ) );
        rmdir( $this->mirror . '/location_grid' );
        rmdir( $this->mirror );
        $download_dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'location_grid_download';
        array_map( 'unlink', glob( $download_dir . '/grid.tsv*' ) );
        rmdir( $download_dir );
        parent::tear_down();
    }

    public function mirror_url() {
        return 'file://' . $this->mirror . '/';
    }

    private function retrieve() {
        return ( new ReflectionClass( 'DT_Mapping_Module_Admin' ) )->newInstanceWithoutConstructor()->retrieve_grid_file( 'grid' );
    }

    public function test_damaged_zip_falls_back_to_the_plain_file() {
        $content = '';
        for ( $i = 0; $i < 20000; $i++ ) {
            $content .= md5( (string) $i ) . "\n";
        }
        $zip_path = $this->mirror . '/location_grid/grid.tsv.zip';
        $zip = new ZipArchive();
        $zip->open( $zip_path, ZipArchive::CREATE );
        $zip->addFromString( 'grid.tsv', $content );
        $zip->close();
        $bytes = file_get_contents( $zip_path );
        file_put_contents( $zip_path, substr_replace( $bytes, str_repeat( "\0", 200 ), intdiv( strlen( $bytes ), 2 ), 200 ) );

        $this->assertWPError( @$this->retrieve() );

        file_put_contents( $this->mirror . '/location_grid/grid.tsv', $content );
        $file = @$this->retrieve();
        $this->assertNotWPError( $file );
        $this->assertSame( md5( $content ), md5_file( $file ) );
    }
}
