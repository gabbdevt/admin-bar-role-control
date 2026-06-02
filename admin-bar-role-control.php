<?php
/**
 * Plugin Name: Admin Bar Role Control
 * Description: Hides the WordPress admin bar and WP Admin menu items
 *              for non-admin roles (e.g. customer, subscriber).
 *              Fully configurable — choose which roles to hide the bar for.
 * Version: 1.0.0
 * Author: Angelo Gabriel M. De Guzman
 * Text Domain: admin-bar-role-control
 *
 * ============================================================================
 * HOW TO USE THIS PLUGIN
 * ============================================================================
 *
 * 1. INSTALL
 *    WP Admin -> Plugins -> Add New -> Upload Plugin -> Activate
 *
 * 2. CONFIGURE (edit the CONFIG section below)
 *    - Add or remove roles that should NOT see the admin bar
 *    - Add or remove WP Admin menu pages to hide for those roles
 *
 * 3. HOW IT WORKS
 *    - Users with roles in the HIDE list will not see the admin bar on the front-end
 *    - If they somehow access WP Admin, the specified menu items will be removed
 *    - Administrators always retain full access regardless of this plugin
 *
 * ============================================================================
 * FINDING ROLE SLUGS
 * ============================================================================
 *    Default WordPress roles:
 *      administrator, editor, author, contributor, subscriber
 *
 *    WooCommerce roles:
 *      customer, shop_manager
 *
 *    MemberPress roles:
 *      participant (custom)
 *
 *    To find a custom role: WP Admin -> Users -> edit a user -> look at Role dropdown
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// =============================================================================
// !! CONFIG — EDIT THIS SECTION !!
// =============================================================================

/**
 * ROLES THAT SHOULD NOT SEE THE ADMIN BAR
 *
 * Users with ANY of these roles will have the admin bar hidden on the front-end.
 * Administrators are always exempt — do not add 'administrator' here.
 *
 * HOW TO ADD A ROLE:  'role-slug',
 * HOW TO REMOVE:      Delete that line.
 *
 * Common roles to hide admin bar for:
 *   'subscriber'  - Default WordPress subscriber
 *   'customer'    - WooCommerce customer
 *   'participant' - Custom membership role
 */
define( 'ABRC_HIDDEN_ROLES', serialize( array(
    'subscriber',
    'customer',
    'participant',
    // 'your-custom-role',
) ) );

/**
 * ROLES THAT SHOULD HAVE WP ADMIN MENU ITEMS REMOVED
 *
 * If a user with one of these roles accesses WP Admin directly,
 * the menu items listed in ABRC_HIDDEN_MENU_PAGES will be removed.
 *
 * Usually the same as ABRC_HIDDEN_ROLES.
 * Add 'editor' here if you want to limit editor access to the menu too.
 */
define( 'ABRC_RESTRICTED_ADMIN_ROLES', serialize( array(
    'customer',
    'participant',
    // 'your-custom-role',
) ) );

/**
 * WP ADMIN MENU PAGES TO HIDE FOR RESTRICTED ROLES
 *
 * These are the admin menu pages that will be removed for users
 * with roles listed in ABRC_RESTRICTED_ADMIN_ROLES.
 *
 * Common menu page file names:
 *   index.php              = Dashboard
 *   edit.php               = Posts
 *   upload.php             = Media
 *   edit.php?post_type=page = Pages
 *   edit-comments.php      = Comments
 *   themes.php             = Appearance
 *   plugins.php            = Plugins
 *   users.php              = Users
 *   tools.php              = Tools
 *   options-general.php    = Settings
 *
 * HOW TO ADD:    'menu-file.php',
 * HOW TO REMOVE: Delete that line.
 */
define( 'ABRC_HIDDEN_MENU_PAGES', serialize( array(
    'index.php',
    'edit.php',
    'upload.php',
    'edit.php?post_type=page',
    'edit-comments.php',
    'themes.php',
    'plugins.php',
    'users.php',
    'tools.php',
    'options-general.php',
) ) );

// =============================================================================
// !! END OF CONFIG !!
// =============================================================================


// =============================================================================
// HIDE ADMIN BAR ON FRONT-END
// =============================================================================
/**
 * Returns false (hides admin bar) for users with roles in ABRC_HIDDEN_ROLES.
 * Administrators are always exempt.
 */
add_filter( 'show_admin_bar', 'abrc_hide_admin_bar' );

function abrc_hide_admin_bar( $show ) {
    // Always keep admin bar for administrators
    if ( current_user_can( 'administrator' ) ) return $show;

    if ( ! is_user_logged_in() ) return $show;

    $hidden_roles = maybe_unserialize( ABRC_HIDDEN_ROLES );
    $user         = wp_get_current_user();

    // Check if the user has any of the hidden roles
    foreach ( $hidden_roles as $role ) {
        if ( in_array( $role, (array) $user->roles, true ) ) {
            return false; // Hide the admin bar
        }
    }

    return $show;
}

// =============================================================================
// REMOVE WP ADMIN MENU ITEMS FOR RESTRICTED ROLES
// =============================================================================
/**
 * Removes specified WP Admin menu pages for users with restricted roles.
 * This only affects the menu display — it does not block direct URL access.
 * For security, use WordPress capabilities to restrict direct access.
 */
add_action( 'admin_menu', 'abrc_remove_admin_menu_items' );

function abrc_remove_admin_menu_items() {
    // Administrators always keep full menu
    if ( current_user_can( 'administrator' ) ) return;

    if ( ! is_user_logged_in() ) return;

    $restricted_roles = maybe_unserialize( ABRC_RESTRICTED_ADMIN_ROLES );
    $hidden_pages     = maybe_unserialize( ABRC_HIDDEN_MENU_PAGES );
    $user             = wp_get_current_user();

    // Check if the current user has a restricted role
    $is_restricted = false;
    foreach ( $restricted_roles as $role ) {
        if ( in_array( $role, (array) $user->roles, true ) ) {
            $is_restricted = true;
            break;
        }
    }

    if ( ! $is_restricted ) return;

    // Remove each configured menu page
    foreach ( $hidden_pages as $page ) {
        remove_menu_page( $page );
    }
}
