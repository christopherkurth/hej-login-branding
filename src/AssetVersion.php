<?php
/**
 * Version strings of the plugin assets.
 *
 * @package HejChris\LoginBranding
 */

namespace HejChris\LoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Returns the version that goes into the URL of a stylesheet or script.
 *
 * Used by LoginScreen, Preview and FieldRenderer, so all assets follow the
 * same caching rule.
 */
final class AssetVersion {

	/**
	 * Returns the version of an asset.
	 *
	 * The plugin version only changes with a release. Between releases the
	 * URL would stay the same and browsers could keep using an outdated file,
	 * so with SCRIPT_DEBUG the modification time of the file is used.
	 *
	 * @param string $path Path relative to the plugin directory, e.g. 'assets/css/login.css'.
	 * @return string
	 */
	public static function get( string $path ): string {
		if ( ! defined( 'SCRIPT_DEBUG' ) || ! SCRIPT_DEBUG ) {
			return HEJCHRIS_LB_VERSION;
		}

		$file = plugin_dir_path( HEJCHRIS_LB_FILE ) . $path;

		// Checked first, because filemtime() raises a warning for a missing file.
		$modified = is_file( $file ) ? filemtime( $file ) : false;

		return false !== $modified ? (string) $modified : HEJCHRIS_LB_VERSION;
	}
}
