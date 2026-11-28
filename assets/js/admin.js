/**
 * Site Login Branding: settings screen.
 *
 * @package eriastudio\SiteLoginBranding
 */

( function ( $ ) {
	'use strict';

	var strings = window.eriastudioSlbAdmin || {};
	var hexPattern = /^#([0-9a-f]{3}){1,2}$/i;

	$( function () {
		$( '.eriastudio-slb-color' ).wpColorPicker();

		$( '.eriastudio-slb-swatch' ).each( function () {
			var color = String( $( this ).attr( 'data-color' ) || '' );

			if ( hexPattern.test( color ) ) {
				$( this ).css( 'background-color', color );
			}
		} );

		$( '.eriastudio-slb-logo' ).each( function () {
			var $container = $( this );
			var $input = $container.find( '.eriastudio-slb-logo-id' );
			var $preview = $container.find( '.eriastudio-slb-logo-preview' );
			var $remove = $container.find( '.eriastudio-slb-logo-remove' );
			var frame = null;

			if ( ! $input.length ) {
				return;
			}

			$container.find( '.eriastudio-slb-logo-select' ).on( 'click', function ( event ) {
				event.preventDefault();

				if ( ! frame ) {
					frame = wp.media( {
						title: strings.frameTitle,
						button: { text: strings.frameButton },
						library: { type: 'image' },
						multiple: false
					} );

					frame.on( 'select', function () {
						var attachment = frame.state().get( 'selection' ).first().toJSON();
						var url = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

						$input.val( attachment.id );
						$preview.empty().append( $( '<img>', { src: url, alt: '' } ) );
						$remove.prop( 'hidden', false );
					} );
				}

				frame.open();
			} );

			$remove.on( 'click', function ( event ) {
				event.preventDefault();

				$input.val( '' );
				$preview.empty();
				$remove.prop( 'hidden', true );
			} );
		} );
	} );
}( jQuery ) );
