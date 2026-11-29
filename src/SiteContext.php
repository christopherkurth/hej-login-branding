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

		if ( is_multisite() && 0 < $site_id && get_current_blog_id() !== $site_id ) {
			switch_to_blog( $site_id );
			$switched = true;
		}

		try {
			return $callback();
		} finally {
			if ( $switched ) {
				restore_current_blog();
			}
		}
	}
}
