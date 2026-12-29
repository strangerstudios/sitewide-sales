<?php
/**
 * Plugin updates from GitHub releases.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get information about the latest release.
 *
 * Reads the sitewide-sales.json file attached to the latest GitHub release.
 *
 * @since TBD
 *
 * @return array|false The release information, or false if it could not be loaded.
 */
function swsales_get_latest_release() {
	$response = wp_safe_remote_get( 'https://github.com/strangerstudios/sitewide-sales/releases/latest/download/sitewide-sales.json', array( 'timeout' => 5 ) );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $release ) || empty( $release['version'] ) || empty( $release['download_url'] ) ) {
		return false;
	}

	// Only install files from our own releases.
	if ( 0 !== strpos( $release['download_url'], 'https://github.com/strangerstudios/sitewide-sales/releases/download/' ) ) {
		return false;
	}

	return $release;
}

/**
 * Tell WordPress about the latest release when it checks for plugin updates.
 *
 * WordPress compares the versions and runs this filter for every plugin with a github.com Update URI.
 *
 * @since TBD
 *
 * @param array|false $update      The plugin update data.
 * @param array       $plugin_data The plugin headers.
 * @param string      $plugin_file The plugin filename.
 * @return array|false The plugin update data.
 */
function swsales_update_plugins_github( $update, $plugin_data, $plugin_file ) {
	if ( SWSALES_BASENAME !== $plugin_file ) {
		return $update;
	}

	$release = swsales_get_latest_release();
	if ( empty( $release ) ) {
		return $update;
	}

	return array(
		'slug'         => 'sitewide-sales',
		'version'      => $release['version'],
		'url'          => 'https://sitewidesales.com/',
		'package'      => $release['download_url'],
		'requires'     => isset( $release['requires'] ) ? $release['requires'] : '',
		'requires_php' => isset( $release['requires_php'] ) ? $release['requires_php'] : '',
		'tested'       => isset( $release['tested'] ) ? $release['tested'] : '',
		'icons'        => array( 'default' => plugins_url( 'images/Sitewide-Sales_icon.png', SWSALES_BASENAME ) ),
	);
}
add_filter( 'update_plugins_github.com', 'swsales_update_plugins_github', 10, 3 );

/**
 * Show information about the latest release in the "View details" window.
 *
 * @since TBD
 *
 * @param false|object|array $result The result object or array. Default false.
 * @param string             $action The type of information being requested.
 * @param object             $args   Plugin API arguments.
 * @return false|object|array The plugin information, or the original result.
 */
function swsales_plugins_api( $result, $action = '', $args = null ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'sitewide-sales' !== $args->slug ) {
		return $result;
	}

	$release = swsales_get_latest_release();
	if ( empty( $release ) ) {
		return $result;
	}

	return (object) array(
		'name'          => 'Sitewide Sales',
		'slug'          => 'sitewide-sales',
		'version'       => $release['version'],
		'author'        => '<a href="https://www.strangerstudios.com">Stranger Studios</a>',
		'homepage'      => 'https://sitewidesales.com/',
		'requires'      => isset( $release['requires'] ) ? $release['requires'] : '',
		'requires_php'  => isset( $release['requires_php'] ) ? $release['requires_php'] : '',
		'tested'        => isset( $release['tested'] ) ? $release['tested'] : '',
		'last_updated'  => isset( $release['last_updated'] ) ? $release['last_updated'] : '',
		'download_link' => $release['download_url'],
		'sections'      => isset( $release['sections'] ) && is_array( $release['sections'] ) ? $release['sections'] : array(),
	);
}
add_filter( 'plugins_api', 'swsales_plugins_api', 10, 3 );

/**
 * Remove data left over from version 1.4.9 and older, which needed a license key to update.
 *
 * @since TBD
 */
function swsales_remove_license_data() {
	if ( version_compare( get_option( 'swsales_db_version', '0' ), '1.5', '>=' ) ) {
		return;
	}

	delete_option( 'swsales_license_key' );
	delete_option( 'swsales_license_check' );
	delete_option( 'swsales_nag_paused' );
	delete_option( 'swsales_updates' );
	delete_option( 'swsales_updates_timestamp' );
	wp_unschedule_hook( 'swsales_license_check_key' );

	update_option( 'swsales_db_version', '1.5' );
}
add_action( 'admin_init', 'swsales_remove_license_data' );
