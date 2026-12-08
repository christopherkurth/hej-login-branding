/**
 * HEJ Login Branding: settings screen.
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

		updateSummary( byField );
	}

	/**
	 * Overview above the tabs and warning marks on the tabs. The server renders
	 * all entries (FieldRenderer::render_summary()), only `hidden` changes here.
	 *
	 * @param {Object} byField Contrast messages by field name.
	 */
	function updateSummary( byField ) {
		var groups = {};

		$( '.hejchris-lb-summary li' ).each( function () {
			var $group = $( this );
			var affected = false;

			$group.find( '.hejchris-lb-summary-field' ).each( function () {
				var has = Object.prototype.hasOwnProperty.call( byField, String( $( this ).attr( 'data-field' ) || '' ) );

				$( this ).prop( 'hidden', ! has );
				affected = affected || has;
			} );

			$group.prop( 'hidden', ! affected );

			if ( affected ) {
				groups[ String( $group.attr( 'data-group' ) || '' ) ] = true;
			}
		} );

		$( '.hejchris-lb-summary' ).prop( 'hidden', $.isEmptyObject( groups ) );

		$( '.hejchris-lb-tab' ).each( function () {
			$( this ).find( '.hejchris-lb-tab-warning' ).prop( 'hidden', ! groups[ String( $( this ).attr( 'data-group' ) || '' ) ] );
		} );
	}

	/**
	 * Tabs, following the WAI-ARIA tabs pattern with automatic activation.
	 * The roles are set here, because without this script the tabs are plain
	 * links and all panels are visible.
	 *
	 * @param {jQuery}   $form    Settings form.
	 * @param {string}   tabArg   Query argument that holds the active tab.
	 * @param {Function} onSwitch Called after a tab was activated.
	 */
	function createTabs( $form, tabArg, onSwitch ) {
		var $list = $form.find( '.hejchris-lb-tabs' );
		var $tabs = $list.find( '.hejchris-lb-tab' );
		var $panels = $form.find( '.hejchris-lb-panel' );

		function panelOf( tab ) {
			return document.getElementById( tab.getAttribute( 'href' ).slice( 1 ) );
		}

		// Read from the layout, so the breakpoints are only defined in admin.css.
		function isVertical() {
			return 'column' === $list.css( 'flex-direction' );
		}

		function updateOrientation() {
			var orientation = isVertical() ? 'vertical' : 'horizontal';

			if ( $list.attr( 'aria-orientation' ) !== orientation ) {
				$list.attr( 'aria-orientation', orientation );
			}
		}

		// Keeps the tab when saving and reloading. Both saving ways read the
		// referer field: options.php on the site screen, handle_save() on the
		// network screen. The hash is dropped, because it would win over the
		// argument on reload.
		function remember( group ) {
			var $referer = $form.find( '[name="_wp_http_referer"]' );
			var url = new URL( window.location.href );
			var referer;

			url.searchParams.set( tabArg, group );
			url.hash = '';
			// Replaced, not pushed: switching tabs is not a step in the history.
			window.history.replaceState( window.history.state, '', url.href );

			if ( $referer.length ) {
				referer = new URL( String( $referer.val() ), window.location.href );
				referer.searchParams.set( tabArg, group );
				$referer.val( referer.pathname + referer.search );
			}
		}

		function activate( tab ) {
			var panel = panelOf( tab );

			$tabs.each( function () {
				var selected = this === tab;

				// Roving tabindex: only the active tab is in the tab order.
				$( this )
					.toggleClass( 'is-active', selected )
					.attr( { 'aria-selected': selected ? 'true' : 'false', tabindex: selected ? '0' : '-1' } );
			} );

			$panels.each( function () {
				$( this ).toggleClass( 'is-active', this === panel );
			} );

			remember( String( tab.getAttribute( 'data-group' ) || '' ) );
			onSwitch();
		}

		// Moves the focus to a field. Core hides the text input of a color field
		// while its picker is closed. The picker is opened instead of focusing
		// its button, because only the input has the label and the notice.
		function focusField( field ) {
			var $field = $( field );

			if ( $field.hasClass( 'wp-color-picker' ) && ! $field.closest( '.wp-picker-container' ).hasClass( 'wp-picker-active' ) ) {
				$field.wpColorPicker( 'open' );
			}

			$field.trigger( 'focus' );
		}

		/**
		 * Shows the panel with the given ID, or the panel of the field with
		 * the given ID and focuses the field.
		 *
		 * @param {string} id Element ID.
		 * @return {boolean} Whether the ID belongs to a panel or a field in one.
		 */
		function openTarget( id ) {
			var target = id ? document.getElementById( id ) : null;
			var panel = target ? $( target ).closest( $panels ).get( 0 ) : null;
			var tab = panel ? $tabs.filter( function () {
				return panelOf( this ) === panel;
			} ).get( 0 ) : null;

			if ( ! tab ) {
				return false;
			}

			activate( tab );

			if ( target !== panel ) {
				focusField( target );
			}

			return true;
		}

		function openHash() {
			return openTarget( window.location.hash.slice( 1 ) );
		}

		if ( ! $tabs.length ) {
			return;
		}

		// On the element inside the nav, so the nav keeps its landmark.
		$list.attr( { role: 'tablist', 'aria-label': $list.closest( 'nav' ).attr( 'aria-label' ) } );
		updateOrientation();
		$( window ).on( 'resize', updateOrientation );

		// The column also changes without the window, for example when the admin
		// menu is collapsed.
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( updateOrientation ).observe( $form.get( 0 ) );
		}

		$tabs.each( function () {
			var panel = panelOf( this );

			$( this ).attr( { role: 'tab', 'aria-controls': panel.id } );
			// Focusable, because a panel starts with text and a locked one can
			// be without any other focusable element.
			$( panel ).attr( { role: 'tabpanel', 'aria-labelledby': this.id, tabindex: '0' } );
		} );

		$tabs.on( 'click', function ( event ) {
			// New tab or window: leave it to the browser.
			if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
				return;
			}

			event.preventDefault();
			activate( this );
			// Safari does not focus links on click.
			this.focus();
		} );

		$tabs.on( 'keydown', function ( event ) {
			var index = $tabs.index( this );
			var forward = 'rtl' === $list.css( 'direction' ) ? 'ArrowLeft' : 'ArrowRight';
			var next;

			if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
				return;
			}

			switch ( event.key ) {
				case 'ArrowUp':
				case 'ArrowDown':
					// Horizontal tabs leave these keys to scrolling the page.
					if ( ! isVertical() ) {
						return;
					}

					next = ( index + ( 'ArrowDown' === event.key ? 1 : -1 ) + $tabs.length ) % $tabs.length;
					break;
				case 'ArrowLeft':
				case 'ArrowRight':
					next = ( index + ( forward === event.key ? 1 : -1 ) + $tabs.length ) % $tabs.length;
					break;
				case 'Home':
					next = 0;
					break;
				case 'End':
					next = $tabs.length - 1;
					break;
				case ' ':
					// A link would scroll the page instead.
					next = index;
					break;
				default:
					return;
			}

			event.preventDefault();
			activate( $tabs.get( next ) );
			$tabs.get( next ).focus();
		} );

		$form.find( '.hejchris-lb-summary a' ).on( 'click', function ( event ) {
			if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
				return;
			}

			if ( openTarget( this.getAttribute( 'href' ).slice( 1 ) ) ) {
				event.preventDefault();
				// Core closes an open picker on every click that reaches the body.
				event.stopPropagation();
			}
		} );

		$( window ).on( 'hashchange', openHash );

		if ( ! openHash() ) {
			activate( $tabs.filter( '.is-active' ).get( 0 ) || $tabs.get( 0 ) );
		}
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
	 * Returns the branding fields of the form. The form's own nonce and referer
	 * fields stay out: the referer changes with every tab.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {string} option Option name that prefixes the form names.
	 * @return {Array} List of { name, value } objects.
	 */
	function brandingFields( $form, option ) {
		return $form.serializeArray().filter( function ( field ) {
			return 0 === field.name.indexOf( option + '[' );
		} );
	}

	/**
	 * Unsaved changes: compares the form with its state on load, shows the hint
	 * next to both save buttons and warns before leaving the page.
	 *
	 * @param {jQuery} $form  Settings form.
	 * @param {string} option Option name that prefixes the form names.
	 * @return {Function} Updates the hint after a change by script.
	 */
	function createUnsaved( $form, option ) {
		var $hints = $( '.hejchris-lb-unsaved' );
		var colors = $form.find( '.hejchris-lb-color' ).map( function () {
			return this.name;
		} ).get();
		var saved = snapshot();
		var changed = false;
		var submitting = false;

		// The picker writes #FFF as #ffffff, which is the same color.
		function normalizeColor( value ) {
			if ( ! hexPattern.test( value ) ) {
				return value;
			}

			return ( 4 === value.length ? value.replace( /[0-9a-f]/gi, '$&$&' ) : value ).toLowerCase();
		}

		function snapshot() {
			return $.param( brandingFields( $form, option ).map( function ( field ) {
				return {
					name: field.name,
					value: -1 !== colors.indexOf( field.name ) ? normalizeColor( field.value ) : field.value
				};
			} ) );
		}

		function update() {
			var now = snapshot() !== saved;

			if ( now === changed ) {
				return;
			}

			changed = now;
			$hints.prop( 'hidden', ! changed );

			// Once per change of the state, not per key and not per hint.
			if ( changed ) {
				window.wp.a11y.speak( $hints.first().text(), 'polite' );
			}
		}

		$form.on( 'input change', function () {
			// Still here after submitting: the request was canceled.
			submitting = false;
			update();
		} );

		// Covers both buttons and the Enter key.
		$form.on( 'submit', function () {
			submitting = true;
		} );

		// Back from the browser's page cache, with the state from submitting.
		window.addEventListener( 'pageshow', function () {
			submitting = false;
		} );

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( ! submitting && snapshot() !== saved ) {
				event.preventDefault();
				// For browsers that ignore preventDefault() here (Chrome before 119).
				event.returnValue = true;
			}
		} );

		return update;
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
	 * @return {{schedule: Function, fit: Function}} Schedules a preview update, fits the frame height.
	 */
	function createPreview( $form, $frame, config ) {
		var frame = $frame.get( 0 );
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
			var data = brandingFields( $form, config.option );

			updateStates( $form, config.option );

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

		return { schedule: schedule, fit: fit };
	}

	$( function () {
		var config = strings.preview || null;
		var $frame = $( '.hejchris-lb-preview-frame' );
		var $form = $( '.hejchris-lb-form' );
		var preview = { schedule: function () {}, fit: function () {} };
		var updateUnsaved = function () {};

		if ( config && $form.length ) {
			updateUnsaved = createUnsaved( $form, config.option );
		}

		if ( config && $frame.length && $form.length ) {
			preview = createPreview( $form, $frame, config );
		}

		// The picker sets the value by script, which fires no input event.
		// Deferred, because it calls change before it writes the new value.
		function onPick() {
			preview.schedule();
			window.setTimeout( updateUnsaved, 0 );
		}

		$( '.hejchris-lb-color' ).wpColorPicker( { change: onPick, clear: onPick } );

		// After the pickers: a hash can point to a color field and opens its picker.
		// The page can get or lose its scrollbar with another tab, which changes
		// the width of the preview.
		createTabs( $form, strings.tabArg || 'tab', preview.fit );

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
