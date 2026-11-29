<?php
/**
 * Uninstall routine.
 *
 * Loaded by WordPress only when the plugin is deleted. Loads the autoloader
 * without the main plugin file, so no hooks are registered.
 *
 * @package eriastudio\SiteLoginBranding
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/autoload.php';

\eriastudio\SiteLoginBranding\Uninstaller::run();
