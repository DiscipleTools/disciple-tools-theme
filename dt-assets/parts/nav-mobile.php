<?php
/**
 * Mobile navigation drawer (small screens).
 *
 * Opened by the menu button in nav-topbar.php (data-open="off-canvas") and
 * driven by DtUI.drawer (dt-assets/js/dt-ui/drawer.js). The id stays
 * "off-canvas" so existing data-open="off-canvas" triggers and
 * $('#off-canvas').foundation('open'|'close') calls keep working.
 *
 * Menu items come from dt_default_menu_array() (the dt_nav and
 * desktop_navbar_menu_options filters), the same source as the desktop nav.
 * Main post types (Contacts, Groups, Metrics) load between priority 20 and 30.
 * To add an item before them, load before 20; after them, load after 30.
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

$dt_nav_tabs = dt_default_menu_array();

$dt_mobile_logo_url = $dt_nav_tabs['admin']['site']['icon'] ?? get_template_directory_uri() . '/dt-assets/images/disciple-tools-logo-white.png';
$dt_mobile_custom_logo_url = get_option( 'custom_logo_url' );
if ( !empty( $dt_mobile_custom_logo_url ) ) {
    $dt_mobile_logo_url = $dt_mobile_custom_logo_url;
}

// Mark the menu item for the current page (or its closest parent) with
// aria-current. Only the closest match counts: on /contacts/new a
// "contacts/new" item is current, not "Contacts" as well.
$dt_mobile_current_path = dt_get_url_path( true );
$dt_mobile_link_path = function ( $link ) {
    if ( empty( $link ) || '#' === $link ) {
        return null;
    }
    return untrailingslashit( trim( str_replace( get_site_url(), '', strtok( $link, '?' ) ), '/' ) );
};
$dt_mobile_path_matches = function ( $path ) use ( $dt_mobile_current_path ) {
    if ( null === $path ) {
        return false;
    }
    if ( '' === $path ) {
        return '' === $dt_mobile_current_path;
    }
    return $dt_mobile_current_path === $path || 0 === strpos( $dt_mobile_current_path . '/', $path . '/' );
};
$dt_mobile_links = [];
foreach ( $dt_nav_tabs['main'] as $dt_main_tab ) {
    if ( !empty( $dt_main_tab['hidden'] ) ) {
        continue;
    }
    $dt_mobile_links[] = $dt_main_tab['link'] ?? '';
    foreach ( $dt_main_tab['submenu'] ?? [] as $dt_nav_submenu ) {
        if ( empty( $dt_nav_submenu['hidden'] ) ) {
            $dt_mobile_links[] = $dt_nav_submenu['link'] ?? '';
        }
    }
}
if ( isset( $dt_nav_tabs['admin']['notifications']['hidden'] ) && empty( $dt_nav_tabs['admin']['notifications']['hidden'] ) ) {
    $dt_mobile_links[] = $dt_nav_tabs['admin']['notifications']['link'] ?? site_url( '/notifications/' );
}
foreach ( $dt_nav_tabs['admin']['settings']['submenu'] ?? [] as $dt_nav_submenu ) {
    if ( empty( $dt_nav_submenu['hidden'] ) ) {
        $dt_mobile_links[] = $dt_nav_submenu['link'] ?? '';
    }
}
$dt_mobile_current_match = null;
foreach ( $dt_mobile_links as $dt_mobile_link ) {
    $dt_mobile_path = $dt_mobile_link_path( $dt_mobile_link );
    if ( $dt_mobile_path_matches( $dt_mobile_path ) && ( null === $dt_mobile_current_match || strlen( $dt_mobile_path ) > strlen( $dt_mobile_current_match ) ) ) {
        $dt_mobile_current_match = $dt_mobile_path;
    }
}
$dt_mobile_aria_current = function ( $link ) use ( $dt_mobile_link_path, $dt_mobile_current_match ) {
    $path = $dt_mobile_link_path( $link );
    return ( null !== $path && $path === $dt_mobile_current_match ) ? ' aria-current="page"' : '';
};
?>
<dialog id="off-canvas" class="dt-drawer dt-mobile-nav" data-dt-drawer data-close-media="(min-width: 40em)"
        aria-label="<?php esc_attr_e( 'Menu', 'disciple_tools' ); ?>">
    <div class="dt-drawer__panel">

        <div class="dt-drawer__header">
            <?php if ( empty( $dt_nav_tabs['admin']['site']['hidden'] ) ) : ?>
                <a class="dt-mobile-nav__logo" href="<?php echo esc_url( $dt_nav_tabs['admin']['site']['link'] ?? site_url() ); ?>">
                    <img src="<?php echo esc_url( $dt_mobile_logo_url ); ?>" class="logo" alt="<?php esc_attr_e( 'Home', 'disciple_tools' ); ?>">
                </a>
            <?php endif; ?>
            <button type="button" class="dt-drawer__close" data-close aria-label="<?php esc_attr_e( 'Close menu', 'disciple_tools' ); ?>">
                <span class="mdi mdi-close" aria-hidden="true"></span>
            </button>
        </div>

        <nav class="dt-drawer__body" aria-label="<?php esc_attr_e( 'Main navigation', 'disciple_tools' ); ?>">

            <?php if ( isset( $dt_nav_tabs['admin']['profile']['hidden'] ) && empty( $dt_nav_tabs['admin']['profile']['hidden'] ) ) : ?>
                <a class="dt-mobile-nav__profile" href="<?php echo esc_url( $dt_nav_tabs['admin']['profile']['link'] ?? site_url( '/settings/' ) ); ?>">
                    <span class="mdi mdi-account-circle dt-mobile-nav__avatar" aria-hidden="true"></span>
                    <span class="dt-mobile-nav__profile-text">
                        <span dir="auto"><?php echo esc_html( $dt_nav_tabs['admin']['profile']['label'] ); ?></span>
                    </span>
                    <span class="mdi mdi-chevron-right dt-mobile-nav__chevron" aria-hidden="true"></span>
                </a>
            <?php endif; ?>

            <ul class="dt-mobile-nav__list">
                <?php foreach ( $dt_nav_tabs['main'] as $dt_main_tab ) :
                    if ( !empty( $dt_main_tab['hidden'] ) ) {
                        continue;
                    } ?>
                    <li>
                        <a href="<?php echo esc_url( $dt_main_tab['link'] ); ?>"<?php echo $dt_mobile_aria_current( $dt_main_tab['link'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string ?>><?php echo esc_html( $dt_main_tab['label'] ); ?></a>
                        <?php if ( !empty( $dt_main_tab['submenu'] ) ) : ?>
                            <ul class="dt-mobile-nav__submenu">
                                <?php foreach ( $dt_main_tab['submenu'] as $dt_nav_submenu ) :
                                    if ( !empty( $dt_nav_submenu['hidden'] ) ) {
                                        continue;
                                    } ?>
                                    <li><a href="<?php echo esc_url( $dt_nav_submenu['link'] ); ?>"<?php echo $dt_mobile_aria_current( $dt_nav_submenu['link'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string ?>><?php echo esc_html( $dt_nav_submenu['label'] ); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <hr class="dt-mobile-nav__divider">

            <ul class="dt-mobile-nav__list dt-mobile-nav__list--secondary">
                <?php if ( isset( $dt_nav_tabs['admin']['notifications']['hidden'] ) && empty( $dt_nav_tabs['admin']['notifications']['hidden'] ) ) :
                    $dt_mobile_notifications_link = $dt_nav_tabs['admin']['notifications']['link'] ?? site_url( '/notifications/' ); ?>
                    <li>
                        <a href="<?php echo esc_url( $dt_mobile_notifications_link ); ?>"<?php echo $dt_mobile_aria_current( $dt_mobile_notifications_link ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string ?>>
                            <span class="mdi mdi-bell-outline" aria-hidden="true"></span>
                            <span><?php echo esc_html( $dt_nav_tabs['admin']['notifications']['label'] ?? __( 'Notifications', 'disciple_tools' ) ); ?></span>
                            <span class="badge alert notification-count notification-count-offcanvas" style="display:none;"></span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ( !empty( $dt_nav_tabs['admin']['settings']['submenu'] ) ) :
                    foreach ( $dt_nav_tabs['admin']['settings']['submenu'] as $dt_nav_submenu ) :
                        if ( !empty( $dt_nav_submenu['hidden'] ) ) {
                            continue;
                        } ?>
                        <li>
                            <a href="<?php echo esc_url( $dt_nav_submenu['link'] ); ?>"<?php echo $dt_mobile_aria_current( $dt_nav_submenu['link'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attribute string ?>>
                                <?php if ( !empty( $dt_nav_submenu['icon'] ) ) : ?>
                                    <img class="dt-mobile-nav__icon" src="<?php echo esc_url( $dt_nav_submenu['icon'] ); ?>" alt="">
                                <?php else : ?>
                                    <span class="mdi mdi-cog-outline" aria-hidden="true"></span>
                                <?php endif; ?>
                                <span><?php echo esc_html( $dt_nav_submenu['label'] ); ?></span>
                            </a>
                        </li>
                    <?php endforeach;
                endif; ?>

                <li>
                    <a href="<?php echo esc_url( wp_logout_url() ); ?>">
                        <span class="mdi mdi-logout" aria-hidden="true"></span>
                        <span><?php esc_html_e( 'Log Out', 'disciple_tools' ); ?></span>
                    </a>
                </li>
            </ul>

        </nav>
    </div>
</dialog>
