<?php
/**
 * Running code in the context of another site.
 *
 * @package eriastudio\SiteLoginBranding
 */

namespace eriastudio\SiteLoginBranding;

defined( 'ABSPATH' ) || exit;

/**
 * Switches to a site for the duration of a callback.
 *
 * Needed wherever an attachment ID belongs to the media library of another
 * site, mainly the network logo: Branding::network_logo_url(),
 * FieldRenderer::logo_preview_url() and NetworkSettingsPage::is_logo_image().
 * Keeps switch_to_blog() and restore_current_blog() paired in one place.
 */
final class SiteContext {

	/**
	 * Runs a callback in the context of a site.
	 *
	 * Switches only on multisite, for a positive site ID that is not the
	 * current site. Restores only when it switched itself, even if the
	 * callback throws.
	 *
	 * @template T
	 *
	 * @param int           $site_id  Site ID.
	 * @param callable(): T $callback Callback.
	 * @return T
	 */
	public static function run( int $site_id, callable $callback ): mixed {
		$switched = false;

		// Switch only when needed: switch_to_blog() is defined only on
		// multisite (wp-includes/ms-blogs.php), so calling it on a single site
		// would be fatal. Switching to the current site would just swap the
		// globals and object cache for nothing.
		if ( is_multisite() && 0 < $site_id && get_current_blog_id() !== $site_id ) {
			switch_to_blog( $site_id );
			$switched = true;
		}

		try {
			return $callback();
		} finally {
			// finally: if the callback throws, $wpdb and the globals would stay
			// on the other site, and any later write would land there.
			// Restore only our own switch: an unmatched restore_current_blog()
			// would pop an outer caller's entry from $GLOBALS['_wp_switched_stack'].
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}
}
