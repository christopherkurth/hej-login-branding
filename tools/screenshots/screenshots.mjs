/**
 * Generates the screenshots for the WordPress.org plugin page.
 *
 * Run with `npm run screenshots` in this folder. Photographs the stable
 * release (PLUGIN_TAG) in a throwaway WordPress Playground multisite and
 * writes .wordpress-org/screenshot-1.png to screenshot-4.png. Playground is
 * stopped and the temporary files are removed also when a step fails.
 */

import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { request } from 'node:http';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';
import sharp from 'sharp';

const WP_VERSION = '7.2';
// The CLI ignores preferredVersions.php in the blueprint, so it is set here.
const PHP_VERSION = '8.2';
const PLUGIN_TAG = '0.5.1';
const PLUGIN_SLUG = 'hej-login-branding';

// Multisite refuses a site URL with a port. Chromium maps this name to the
// local port instead (see launchBrowser()).
const HOST = 'hejchris-lb.test';
const BASE = `http://${ HOST }`;

// Same viewport for every image. 1440 wide: settings and preview side by
// side with vertical tabs. 1040 high: the preview frame (up to 989px on the
// site settings) and its white surface (1035px) fit without scrolling.
const VIEWPORT = { width: 1440, height: 1040 };
const SCALE = 2;
const MAX_BYTES = 500 * 1024;

// Too weak on purpose for screenshot 4: below 4.5:1 on #0e0e0e and #1c1c1c,
// still readable in the preview.
const WEAK_COLOR = '#777777';

const HERE = dirname( fileURLToPath( import.meta.url ) );
const REPO = join( HERE, '..', '..' );
const OUT = join( REPO, '.wordpress-org' );

let playground = null;
let browser = null;
let tempDir = null;

async function main() {
	tempDir = mkdtempSync( join( tmpdir(), 'hejchris-lb-screenshots-' ) );

	// git archive applies export-ignore, so this is the shipped plugin.
	const pluginDir = join( tempDir, PLUGIN_SLUG );
	execFileSync( 'mkdir', [ pluginDir ] );
	execFileSync( 'sh', [ '-c', `git -C "${ REPO }" archive ${ PLUGIN_TAG } | tar -x -C "${ pluginDir }"` ] );

	const port = await freePort();
	await startPlayground( port, pluginDir );
	await absorbFirstRequest( port );
	browser = await launchBrowser( port );

	const admin = await newContext();
	const guest = await newContext();
	// The blueprint's login step logs in every visitor without a cookie
	// (Playground auto-login). This Playground cookie keeps the guest out.
	await guest.addCookies( [ { name: 'playground_auto_login_already_happened', value: '1', domain: HOST, path: '/' } ] );

	// 1. Login screen of the main site. /demo/wp-login.php redirects to itself
	// in Playground, so only the main site is photographed.
	const login = await guest.newPage();
	await open( login, '/wp-login.php', { preview: false } );
	await login.locator( 'body.hejchris-lb-active.hejchris-lb-has-logo' ).waitFor();
	await waitForLogo( login );
	await shoot( login, 1 );

	const page = await admin.newPage();

	// 2. Site settings of /demo/: own, inherited and locked values.
	await open( page, '/demo/wp-admin/options-general.php?page=hejchris-lb&tab=box' );
	await page.getByText( 'Locked by the network' ).first().waitFor();
	await shoot( page, 2 );

	// 3. Network settings with the lock at each field.
	await open( page, '/wp-admin/network/settings.php?page=hejchris-lb-network&tab=box' );
	await shoot( page, 3 );

	// 4. Contrast overview. Saved through the real form of the main site.
	await open( page, '/wp-admin/options-general.php?page=hejchris-lb&tab=page' );
	await page.evaluate( ( color ) => {
		// The color picker API sets the value and fires change, as a pick does.
		for ( const field of [ 'text_color', 'box_text_color' ] ) {
			window.jQuery( `input[name="hejchris_lb_settings[${ field }]"]` ).wpColorPicker( 'color', color );
		}
	}, WEAK_COLOR );
	await Promise.all( [
		page.waitForURL( /settings-updated=true/ ),
		page.locator( 'form.hejchris-lb-form' ).evaluate( ( form ) => form.requestSubmit() ),
	] );
	// Reloaded without settings-updated, so no "Settings saved." notice.
	await open( page, '/wp-admin/options-general.php?page=hejchris-lb&tab=page' );
	await assertContrastOverview( page );
	await shoot( page, 4 );
}

/**
 * Asks the system for a free TCP port.
 *
 * @return {Promise<number>}
 */
function freePort() {
	return new Promise( ( resolve, reject ) => {
		const server = createServer();
		server.on( 'error', reject );
		server.listen( 0, '127.0.0.1', () => {
			const { port } = server.address();
			server.close( () => resolve( port ) );
		} );
	} );
}

/**
 * Starts Playground and resolves once the blueprint has run.
 *
 * Playground answers HTTP before the blueprint is done, so readiness is its
 * "Ready!" line, not an open port.
 */
function startPlayground( port, pluginDir ) {
	const cli = join( HERE, 'node_modules', '.bin', 'wp-playground-cli' );
	const data = join( HERE, 'data' );
	const args = [
		'server',
		`--php=${ PHP_VERSION }`,
		`--wp=${ WP_VERSION }`,
		`--port=${ port }`,
		`--site-url=${ BASE }`,
		`--blueprint=${ join( HERE, 'blueprint.json' ) }`,
		`--mount=${ pluginDir }:/wordpress/wp-content/plugins/${ PLUGIN_SLUG }`,
		`--mount=${ data }:/wordpress/hejchris-lb-screenshots`,
		`--mount=${ join( data, 'env.php' ) }:/wordpress/wp-content/mu-plugins/hejchris-lb-screenshots-env.php`,
	];

	return new Promise( ( resolve, reject ) => {
		// Own process group, so cleanup() stops the CLI and its workers.
		playground = spawn( cli, args, { cwd: HERE, detached: true, stdio: [ 'ignore', 'pipe', 'pipe' ] } );
		let log = '';
		const onData = ( chunk ) => {
			log += chunk;
			if ( /Ready!/.test( log ) ) {
				resolve();
			} else if ( /Error/.test( log ) ) {
				reject( new Error( `Playground failed:\n${ log }` ) );
			}
		};
		playground.stdout.on( 'data', onData );
		playground.stderr.on( 'data', onData );
		playground.on( 'exit', ( code ) => {
			playground = null;
			reject( new Error( `Playground exited with code ${ code }:\n${ log }` ) );
		} );
	} );
}

/**
 * Sends the first request to Playground outside the browser.
 *
 * The CLI answers its very first request with a redirect that deletes the
 * playground_auto_login_already_happened cookie, which would log the guest
 * context in. Every later request is passed to WordPress.
 */
function absorbFirstRequest( port ) {
	return new Promise( ( resolve, reject ) => {
		const req = request( { host: '127.0.0.1', port, path: '/', headers: { Host: HOST } }, ( res ) => {
			res.resume();
			res.on( 'end', resolve );
		} );
		req.on( 'error', reject );
		req.end();
	} );
}

function launchBrowser( port ) {
	return chromium.launch( {
		args: [ `--host-resolver-rules=MAP ${ HOST }:80 127.0.0.1:${ port }` ],
	} );
}

async function newContext() {
	const context = await browser.newContext( {
		viewport: VIEWPORT,
		deviceScaleFactor: SCALE,
		locale: 'en-US',
		colorScheme: 'light',
		reducedMotion: 'reduce',
	} );
	// Nothing from outside the test site: no Gravatar, no remote fonts, no
	// requests that could change between runs.
	await context.route( ( url ) => url.host !== HOST, ( route ) => route.abort() );
	return context;
}

/**
 * Opens a URL and waits until it can be photographed.
 *
 * With `preview`, also waits for the preview request, the preview images and
 * a stable frame height.
 */
async function open( page, path, { preview = true } = {} ) {
	const errors = [];
	const onError = ( error ) => errors.push( error.message );
	// The preview frame is sandboxed without scripts on purpose, so Chromium
	// reports the autofocus of its mock-up form. That is expected, not a fault.
	const expected = /^Blocked autofocusing on a <\w+> element because the element's frame is sandboxed/;
	const onConsole = ( message ) => 'error' === message.type() && ! expected.test( message.text() ) && errors.push( message.text() );
	page.on( 'pageerror', onError );
	page.on( 'console', onConsole );

	const previewResponse = preview
		? page.waitForResponse( ( response ) => response.url().includes( 'admin-ajax.php' ) && /(^|&)action=hejchris_lb_(network_)?preview(&|$)/.test( response.request().postData() || '' ) )
		: null;

	const response = await page.goto( BASE + path, { waitUntil: 'load' } );
	if ( ! response.ok() ) {
		throw new Error( `${ path }: HTTP ${ response.status() }` );
	}

	if ( preview ) {
		const answer = await previewResponse;
		if ( ! answer.ok() ) {
			throw new Error( `${ path }: preview request failed with HTTP ${ answer.status() }` );
		}
		await waitForPreview( page );
	}

	await page.evaluate( () => document.fonts.ready );
	await waitForImages( page.mainFrame() );

	page.off( 'pageerror', onError );
	page.off( 'console', onConsole );
	if ( errors.length ) {
		throw new Error( `${ path }: errors in the browser:\n${ errors.join( '\n' ) }` );
	}
}

/**
 * Waits until all images that are rendered have loaded.
 */
function waitForImages( frame ) {
	return frame.waitForFunction( () => Array.from( document.images )
		.filter( ( img ) => img.getAttribute( 'src' ) && img.getClientRects().length )
		.every( ( img ) => img.complete && img.naturalWidth > 0 ) );
}

/**
 * Waits until the login logo (a CSS background image) has loaded.
 */
async function waitForLogo( page ) {
	await page.waitForFunction( () => {
		const link = document.querySelector( '.login h1 a' );
		const match = link && getComputedStyle( link ).backgroundImage.match( /url\("?(.*?)"?\)/ );
		if ( ! match ) {
			return false;
		}
		window.hejchrisLbLogo ||= Object.assign( new Image(), { src: match[ 1 ] } );
		return window.hejchrisLbLogo.complete && window.hejchrisLbLogo.naturalWidth > 0;
	} );
}

/**
 * Waits for the preview document, its logo and a frame height that stays the
 * same over several animation frames.
 */
async function waitForPreview( page ) {
	const frameElement = page.locator( '.hejchris-lb-preview-frame' );
	await frameElement.waitFor();
	const frame = await ( await frameElement.elementHandle() ).contentFrame();
	await frame.waitForLoadState( 'load' );
	await frame.evaluate( () => document.fonts.ready );
	await waitForImages( frame );
	await page.waitForFunction( () => {
		const element = document.querySelector( '.hejchris-lb-preview-frame' );
		const doc = element.contentDocument;
		const logo = doc && doc.querySelector( 'h1 a' );
		const match = logo && getComputedStyle( logo ).backgroundImage.match( /url\("?(.*?)"?\)/ );
		if ( match ) {
			window.hejchrisLbPreviewLogo ||= Object.assign( new Image(), { src: match[ 1 ] } );
			if ( ! window.hejchrisLbPreviewLogo.complete || ! window.hejchrisLbPreviewLogo.naturalWidth ) {
				return false;
			}
		}
		const height = element.getBoundingClientRect().height;
		const state = window.hejchrisLbHeight ||= { height: -1, frames: 0 };
		if ( height === state.height ) {
			state.frames++;
		} else {
			state.height = height;
			state.frames = 0;
		}
		return 10 <= state.frames;
	}, null, { polling: 'raf' } );
}

/**
 * Checks that screenshot 4 shows exactly the two weak fields in two tabs.
 */
async function assertContrastOverview( page ) {
	await page.locator( '.hejchris-lb-summary' ).waitFor( { state: 'visible' } );
	const fields = await page.locator( '.hejchris-lb-summary-field:not([hidden])' ).evaluateAll( ( els ) => els.map( ( el ) => el.dataset.field ).sort() );
	const tabs = await page.locator( '.hejchris-lb-tab:has(.hejchris-lb-tab-warning:not([hidden]))' ).evaluateAll( ( els ) => els.map( ( el ) => el.dataset.group ).sort() );
	if ( 'box_text_color,text_color' !== fields.join() ) {
		throw new Error( `Contrast overview lists [${ fields }], expected [box_text_color,text_color].` );
	}
	if ( 'box,page' !== tabs.join() ) {
		throw new Error( `Contrast marks on tabs [${ tabs }], expected [box,page].` );
	}
}

/**
 * Checks the page state, takes the screenshot and writes the compressed PNG.
 */
async function shoot( page, number ) {
	// No focus ring, no hover state.
	await page.evaluate( () => document.activeElement && document.activeElement.blur() );
	await page.mouse.move( 0, 0 );

	const problems = await page.evaluate( () => {
		const visible = ( el ) => el.getClientRects().length && 'hidden' !== getComputedStyle( el ).visibility;
		const found = [];
		document.querySelectorAll( '.hejchris-lb-unsaved' ).forEach( ( el ) => visible( el ) && found.push( 'unsaved changes hint' ) );
		document.querySelectorAll( '.iris-picker' ).forEach( ( el ) => visible( el ) && found.push( 'open color picker' ) );
		// Every notice outside the plugin's own form is a core or environment notice.
		document.querySelectorAll( '.notice, .update-nag, .error, .updated' ).forEach( ( el ) => {
			if ( visible( el ) && ! el.closest( '.hejchris-lb-form, .hejchris-lb-summary, #login' ) ) {
				found.push( `notice: ${ el.textContent.trim().replace( /\s+/g, ' ' ).slice( 0, 120 ) }` );
			}
		} );
		if ( /(Fatal error|Warning|Notice|Deprecated):/.test( document.body.innerText ) ) {
			found.push( 'PHP error in the page' );
		}
		return found;
	} );
	if ( problems.length ) {
		throw new Error( `screenshot-${ number }: ${ problems.join( '; ' ) }` );
	}

	const raw = await page.screenshot( { animations: 'disabled', caret: 'hide', scale: 'device' } );
	// Palette PNG without dithering: flat admin colors stay exact, and no
	// dither noise differs between runs.
	const png = await sharp( raw ).png( { palette: true, colors: 256, dither: 0, compressionLevel: 9, effort: 10 } ).toBuffer();
	if ( png.length > MAX_BYTES ) {
		throw new Error( `screenshot-${ number }: ${ png.length } bytes, more than ${ MAX_BYTES }.` );
	}
	const file = join( OUT, `screenshot-${ number }.png` );
	writeFileSync( file, png );
	console.log( `${ file } (${ Math.round( png.length / 1024 ) } KB)` );
}

/**
 * Stops the browser and Playground and removes the temporary files.
 */
async function cleanup() {
	if ( browser ) {
		await browser.close().catch( () => {} );
		browser = null;
	}
	if ( playground ) {
		const child = playground;
		const exited = new Promise( ( resolve ) => child.once( 'exit', resolve ) );
		try {
			process.kill( -child.pid, 'SIGTERM' );
		} catch {}
		const timer = setTimeout( () => {
			try {
				process.kill( -child.pid, 'SIGKILL' );
			} catch {}
		}, 5000 );
		await exited;
		clearTimeout( timer );
		playground = null;
	}
	if ( tempDir ) {
		rmSync( tempDir, { recursive: true, force: true } );
		tempDir = null;
	}
}

for ( const signal of [ 'SIGINT', 'SIGTERM' ] ) {
	process.on( signal, async () => {
		await cleanup();
		process.exit( 130 );
	} );
}

try {
	await main();
} catch ( error ) {
	console.error( error.message );
	process.exitCode = 1;
} finally {
	await cleanup();
}
