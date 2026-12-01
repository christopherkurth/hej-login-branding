/**
 * Site Login Branding: settings screen.
 *
 * @package eriastudio\SiteLoginBranding
 */

( function ( $ ) {
	'use strict';

	var strings = window.eriastudioSlbAdmin || {};
	var hexPattern = /^#([0-9a-f]{3}){1,2}$/i;

	/**
	 * Contrast notices: writes the server-computed messages into the live
	 * region of each color field. A region is only touched when its text
	 * actually changes, so screen readers announce changes, not keystrokes.
	 *
	 * @param {Array} notices List of { field, message } objects.
	 */
	function applyContrast( notices ) {
		var byField = {};

		if ( ! Array.isArray( notices ) ) {
			return;
		}

		$.each( notices, function ( index, notice ) {
			if ( notice && typeof notice.field === 'string' && typeof notice.message === 'string' ) {
				( byField[ notice.field ] = byField[ notice.field ] || [] ).push( notice.message );
			}
		} );

		$( '.eriastudio-slb-contrast' ).each( function () {
			var $region = $( this );
			var messages = byField[ String( $region.attr( 'data-field' ) || '' ) ] || [];
			var current = $region.children( 'p' ).map( function () {
				return $( this ).text();
			} ).get();

			if ( current.join( '\n' ) === messages.join( '\n' ) ) {
				return;
			}

			$region.empty();

			$.each( messages, function ( index, message ) {
				$region.append( $( '<p>' ).text( message ) );
			} );
		} );
	}

	/**
	 * Live preview: sends the branding fields of the form to the preview
	 * endpoint and copies the computed values into the sandboxed iframe.
	 * All values are computed and validated on the server.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {jQuery} $frame Preview iframe.
	 * @param {Object} config Preview configuration.
	 * @return {Function} Schedules a preview update.
	 */
	function createPreview( $form, $frame, config ) {
		var frame = $frame.get( 0 );
		var prefix = config.option + '[';
		var latest = 0;
		var timer = null;
		var loaded = false;
		var pending = null;
		var baseClasses = '';

		function apply( result ) {
			var doc = frame.contentDocument;
			var style, anchor, old, i;

			if ( ! doc || ! doc.body ) {
				return;
			}

			style = doc.getElementById( config.variablesId );

			if ( style ) {
				style.textContent = typeof result.css === 'string' ? result.css : '';
			}

			doc.body.className = baseClasses + ( Array.isArray( result.classes ) && result.classes.length ? ' ' + result.classes.join( ' ' ) : '' );

			old = doc.querySelectorAll( '.' + config.messageClass );

			for ( i = 0; i < old.length; i++ ) {
				old[ i ].parentNode.removeChild( old[ i ] );
			}

			anchor = doc.getElementById( 'login_error' );

			if ( anchor && typeof result.message === 'string' && result.message ) {
				anchor.insertAdjacentHTML( 'beforebegin', result.message );
			}
		}

		function request() {
			var id = ++latest;
			var data = [];

			$.each( $form.serializeArray(), function ( index, field ) {
				if ( 0 === field.name.indexOf( prefix ) ) {
					data.push( field );
				}
			} );

			data.push( { name: 'action', value: config.action } );
			data.push( { name: 'nonce', value: config.nonce } );

			$.post( config.ajaxUrl, $.param( data ) ).done( function ( response ) {
				if ( id !== latest || ! response || ! response.success || ! response.data ) {
					return;
				}

				applyContrast( response.data.contrast );

				if ( loaded ) {
					apply( response.data );
				} else {
					pending = response.data;
				}
			} );
		}

		function schedule() {
			window.clearTimeout( timer );
			timer = window.setTimeout( request, 300 );
		}

		function onLoad() {
			var doc = frame.contentDocument;

			if ( loaded || ! doc || ! doc.body || ! doc.getElementById( config.variablesId ) ) {
				return;
			}

			loaded = true;
			baseClasses = doc.body.className;

			if ( pending ) {
				apply( pending );
				pending = null;
			}
		}

		$frame.on( 'load', onLoad );

		if ( frame.contentDocument && 'complete' === frame.contentDocument.readyState && frame.contentDocument.getElementById( config.variablesId ) ) {
			onLoad();
		}

		$form.on( 'input change', schedule );
		request();

		return schedule;
	}

	$( function () {
		var config = strings.preview || null;
		var $frame = $( '.eriastudio-slb-preview-frame' );
		var $form = $( '.eriastudio-slb-form' );
		var schedule = function () {};

		if ( config && $frame.length && $form.length ) {
			schedule = createPreview( $form, $frame, config );
		}

		$( '.eriastudio-slb-color' ).wpColorPicker( {
			change: function () {
				schedule();
			},
			clear: function () {
				schedule();
			}
		} );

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
						$input.trigger( 'change' );
					} );
				}

				frame.open();
			} );

			$remove.on( 'click', function ( event ) {
				event.preventDefault();

				$input.val( '' );
				$preview.empty();
				$remove.prop( 'hidden', true );
				$input.trigger( 'change' );
			} );
		} );
	} );
}( jQuery ) );
