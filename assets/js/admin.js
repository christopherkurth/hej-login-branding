/**
 * Hej Login Branding: settings screen.
 *
 * @package HejChris\LoginBranding
 */

( function ( $ ) {
	'use strict';

	// Set by wp_localize_script() in FieldRenderer::enqueue_assets().
	var strings = window.hejchrisLbAdmin || {};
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

		$( '.hejchris-lb-contrast' ).each( function () {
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
	 * Whether a field of the form has a value, by the same rules as on save.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {string} option Option name that prefixes the form names.
	 * @param {string} field  Field name.
	 * @return {boolean} Whether the field is set.
	 */
	function isSet( $form, option, field ) {
		var value;

		// The image, not the ID: a stored ID can point to a deleted image.
		if ( 'logo' === field ) {
			return $form.find( '.hejchris-lb-logo-preview img' ).length > 0;
		}

		value = String( $form.find( '[name="' + option + '[' + field + ']"]' ).val() || '' );

		return 'message' === field ? '' !== value.trim() : hexPattern.test( value );
	}

	/**
	 * Source lines and lock hints: shows the parts that match the current,
	 * possibly unsaved value. Only children of the containers are hidden,
	 * because the controls reference the containers with aria-describedby.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {string} option Option name that prefixes the form names.
	 */
	function updateStates( $form, option ) {
		$form.find( '.hejchris-lb-state' ).each( function () {
			var $state = $( this );
			var set = isSet( $form, option, String( $state.attr( 'data-field' ) || '' ) );

			$state.find( '.hejchris-lb-when-set' ).prop( 'hidden', ! set );
			$state.find( '.hejchris-lb-when-empty' ).prop( 'hidden', set );
		} );
	}

	/**
	 * Live preview: sends the branding fields of the form to the preview
	 * endpoint and copies the computed values into the sandboxed iframe.
	 * All values are computed and validated on the server.
	 *
	 * The iframe is sandboxed with allow-same-origin but without scripts
	 * (see Preview.php): this script may write into its document, while
	 * nothing runs inside it.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {jQuery} $frame Preview iframe.
	 * @param {Object} config Preview configuration.
	 * @return {Function} Schedules a preview update.
	 */
	function createPreview( $form, $frame, config ) {
		var frame = $frame.get( 0 );
		var prefix = config.option + '[';
		// Request counter: a slow older response must not overwrite a newer one.
		var latest = 0;
		var timer = null;
		var loaded = false;
		var pending = null;
		var baseClasses = '';
		var wrapper = $frame.closest( '.hejchris-lb-preview' ).get( 0 );

		// Sticky only while the whole preview fits below the admin bar,
		// otherwise its lower part could not be scrolled into view.
		function updateSticky() {
			var top;

			if ( ! wrapper ) {
				return;
			}

			top = parseFloat( window.getComputedStyle( wrapper ).top ) || 0;
			wrapper.classList.toggle( 'is-sticky', top + wrapper.offsetHeight <= window.innerHeight );
		}

		// Fits the frame to its content; the minimum height is set in admin.css.
		// Measured at the last element, not with scrollHeight: core gives html
		// and body a height of 100%, so scrollHeight never drops below the
		// current frame height and the frame could not shrink again.
		function fit() {
			var doc = frame.contentDocument;
			var last = loaded && doc && doc.body ? doc.body.lastElementChild : null;

			if ( last ) {
				frame.style.height = Math.ceil( last.getBoundingClientRect().bottom + frame.contentWindow.pageYOffset ) + 'px';
			}

			updateSticky();
		}

		// Catches changes without a preview update, such as a different frame
		// width. Runs here because the sandboxed frame has no scripts. fit() is
		// also called directly, so the height does not depend on the browser
		// reporting elements of another document.
		function observe( doc ) {
			var observer;

			if ( ! window.ResizeObserver ) {
				return;
			}

			observer = new window.ResizeObserver( fit );

			// border-box: the top padding of #login is a percentage of the width.
			$.each( doc.querySelectorAll( '#login, .language-switcher' ), function ( index, element ) {
				observer.observe( element, { box: 'border-box' } );
			} );
		}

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

			// Rebuilt from the original classes, so a field that was cleared
			// also loses its class.
			doc.body.className = baseClasses + ( Array.isArray( result.classes ) && result.classes.length ? ' ' + result.classes.join( ' ' ) : '' );

			old = doc.querySelectorAll( '.' + config.messageClass );

			for ( i = 0; i < old.length; i++ ) {
				old[ i ].parentNode.removeChild( old[ i ] );
			}

			anchor = doc.getElementById( 'login_error' );

			// Inserted as HTML: the markup comes from
			// LoginAppearance::message_markup() (wp_kses with a fixed tag list),
			// and the sandboxed frame runs no scripts anyway.
			if ( anchor && typeof result.message === 'string' && result.message ) {
				anchor.insertAdjacentHTML( 'beforebegin', result.message );
			}

			fit();
		}

		function request() {
			var id = ++latest;
			var data = [];

			updateStates( $form, config.option );

			// Only the branding fields; the form's own nonce and referer fields stay out.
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

		// Debounced: one request per typing pause instead of one per key.
		function schedule() {
			window.clearTimeout( timer );
			timer = window.setTimeout( request, 300 );
		}

		// The first response can arrive before the frame has loaded; it waits
		// in `pending`. The check for the variables element skips a load event
		// of the initial about:blank document.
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

			fit();
			observe( doc );
		}

		$frame.on( 'load', onLoad );

		// The frame may have finished loading before this handler was bound.
		if ( frame.contentDocument && 'complete' === frame.contentDocument.readyState && frame.contentDocument.getElementById( config.variablesId ) ) {
			onLoad();
		}

		$( window ).on( 'resize', fit );
		$form.on( 'input change', schedule );
		request();

		return schedule;
	}

	$( function () {
		var config = strings.preview || null;
		var $frame = $( '.hejchris-lb-preview-frame' );
		var $form = $( '.hejchris-lb-form' );
		var schedule = function () {};

		if ( config && $frame.length && $form.length ) {
			schedule = createPreview( $form, $frame, config );
		}

		// The picker sets the value by script, which fires no input event,
		// so its callbacks schedule the preview themselves.
		$( '.hejchris-lb-color' ).wpColorPicker( {
			change: function () {
				schedule();
			},
			clear: function () {
				schedule();
			}
		} );

		// Swatch colors are set through the CSSOM instead of a style attribute,
		// which also works under a CSP without 'unsafe-inline' for styles.
		$( '.hejchris-lb-swatch' ).each( function () {
			var color = String( $( this ).attr( 'data-color' ) || '' );

			// Checked again although the server validated it: never pass an
			// unchecked value into CSS.
			if ( hexPattern.test( color ) ) {
				$( this ).css( 'background-color', color );
			}
		} );

		$( '.hejchris-lb-logo' ).each( function () {
			var $container = $( this );
			var $input = $container.find( '.hejchris-lb-logo-id' );
			var $preview = $container.find( '.hejchris-lb-logo-preview' );
			var $remove = $container.find( '.hejchris-lb-logo-remove' );
			var frame = null;

			if ( ! $input.length ) {
				return;
			}

			$container.find( '.hejchris-lb-logo-select' ).on( 'click', function ( event ) {
				event.preventDefault();

				// Created once per field and reused, so the library is not
				// reloaded on every click.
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
						// Setting a hidden input by script fires no event; the
						// preview listens for change.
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
