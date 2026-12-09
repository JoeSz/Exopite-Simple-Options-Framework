/**
 * Screenshots for the documentation, taken from the example plugin
 * (exopite-simple-options-example) on a local test site with headless Chrome.
 *
 *   SOF_DOCS_SITE=https://example.test SOF_DOCS_USER=admin SOF_DOCS_PASS=... \
 *   SOF_DOCS_POST=123 node docs/_src/screenshots.mjs
 *
 * SOF_DOCS_SITE  site URL (the example plugin and the framework must be active)
 * SOF_DOCS_USER  user with the manage_options capability
 * SOF_DOCS_PASS  its password (only read from the environment, never stored)
 * SOF_DOCS_POST  optional: ID of a post or page for the metabox screenshot
 * SOF_DOCS_CHROME optional: path of chrome.exe / msedge.exe
 *
 * Only the forms of the framework are captured (never the admin menu or the admin bar), so
 * no data of the test site ends up in the images. Output: docs/_src/img/*.png, then run
 * build.php. Needs Node 22+ (global fetch and WebSocket), no npm packages.
 */

import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const site = ( process.env.SOF_DOCS_SITE || '' ).replace( /\/+$/, '' );
const user = process.env.SOF_DOCS_USER || '';
const pass = process.env.SOF_DOCS_PASS || '';
const postId = process.env.SOF_DOCS_POST || '';
if ( ! site || ! user || ! pass ) {
	console.error( 'Set SOF_DOCS_SITE, SOF_DOCS_USER and SOF_DOCS_PASS.' );
	process.exit( 1 );
}

const out = join( dirname( fileURLToPath( import.meta.url ) ), 'img' );
const chrome = process.env.SOF_DOCS_CHROME || [
	'C:/Program Files/Google/Chrome/Application/chrome.exe',
	'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
	'/usr/bin/google-chrome',
	'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
].find( ( p ) => existsSync( p ) );
if ( ! chrome ) {
	console.error( 'Chrome or Edge not found, set SOF_DOCS_CHROME.' );
	process.exit( 1 );
}

const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

/**
 * Minimal Chrome DevTools Protocol client for one page.
 */
class Cdp {
	constructor( ws ) {
		this.ws = ws;
		this.id = 0;
		this.pending = new Map();
		this.waiters = [];
		ws.addEventListener( 'message', ( ev ) => {
			const msg = JSON.parse( ev.data );
			if ( msg.id && this.pending.has( msg.id ) ) {
				const { resolve, reject } = this.pending.get( msg.id );
				this.pending.delete( msg.id );
				msg.error ? reject( new Error( msg.error.message ) ) : resolve( msg.result );
			} else if ( msg.method ) {
				this.waiters = this.waiters.filter( ( w ) => ! ( w.method === msg.method && ( w.resolve( msg.params ), true ) ) );
			}
		} );
	}

	static async connect( url ) {
		const ws = new WebSocket( url );
		await new Promise( ( resolve, reject ) => {
			ws.addEventListener( 'open', resolve, { once: true } );
			ws.addEventListener( 'error', reject, { once: true } );
		} );
		return new Cdp( ws );
	}

	send( method, params = {} ) {
		const id = ++this.id;
		this.ws.send( JSON.stringify( { id, method, params } ) );
		return new Promise( ( resolve, reject ) => this.pending.set( id, { resolve, reject } ) );
	}

	once( method ) {
		return new Promise( ( resolve ) => this.waiters.push( { method, resolve } ) );
	}

	async goto( url ) {
		const loaded = this.once( 'Page.loadEventFired' );
		await this.send( 'Page.navigate', { url } );
		await loaded;
		await sleep( 1500 ); // Let the field scripts (Chosen, TinyMCE, ACE...) initialize.
	}

	/**
	 * Run a JavaScript expression in the page (Runtime.evaluate). Only our own fixed scripts
	 * are run; values from outside (user, password, selectors) are inserted with JSON.stringify().
	 */
	async run( expression ) {
		const res = await this.send( 'Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true } );
		if ( res.exceptionDetails ) {
			throw new Error( res.exceptionDetails.exception?.description || res.exceptionDetails.text );
		}
		return res.result.value;
	}

	/**
	 * Save a PNG of the element matching the selector (with a small margin).
	 */
	async shot( selector, name, margin = 8 ) {
		const box = await this.run( `(() => {
			const el = document.querySelector(${ JSON.stringify( selector ) });
			if (!el) return null;
			el.scrollIntoView({ block: 'start' });
			const r = el.getBoundingClientRect();
			if (!r.width || !r.height) return null;
			return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height };
		})()` );
		if ( ! box ) {
			console.warn( `  skipped ${ name } (${ selector } not visible)` );
			return false;
		}
		await sleep( 150 );
		const res = await this.send( 'Page.captureScreenshot', {
			format: 'png',
			captureBeyondViewport: true,
			clip: {
				x: Math.max( 0, box.x - margin ),
				y: Math.max( 0, box.y - margin ),
				width: box.w + 2 * margin,
				height: box.h + 2 * margin,
				scale: 1,
			},
		} );
		writeFileSync( join( out, name + '.png' ), Buffer.from( res.data, 'base64' ) );
		console.log( '  ' + name + '.png' );
		return true;
	}
}

// Start Chrome with an own, temporary profile.
const profile = mkdtempSync( join( tmpdir(), 'sof-docs-' ) );
const port = 9300 + Math.floor( Math.random() * 500 );
const proc = spawn( chrome, [
	'--headless=new',
	`--remote-debugging-port=${ port }`,
	`--user-data-dir=${ profile }`,
	'--ignore-certificate-errors', // Local test sites use self-signed certificates.
	'--hide-scrollbars',
	'--window-size=1280,900',
	'--force-color-profile=srgb',
	'about:blank',
], { stdio: 'ignore' } );

let cdp;
try {
	let pageWs = null;
	for ( let i = 0; i < 50 && ! pageWs; i++ ) {
		await sleep( 200 );
		try {
			const list = await ( await fetch( `http://127.0.0.1:${ port }/json/list` ) ).json();
			pageWs = list.find( ( t ) => t.type === 'page' )?.webSocketDebuggerUrl;
		} catch {
			// Chrome is still starting.
		}
	}
	if ( ! pageWs ) {
		throw new Error( 'Chrome did not start.' );
	}
	cdp = await Cdp.connect( pageWs );
	await cdp.send( 'Page.enable' );
	await cdp.send( 'Runtime.enable' );
	await cdp.send( 'Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false } );
	await cdp.send( 'Emulation.setEmulatedMedia', { features: [ { name: 'prefers-color-scheme', value: 'light' } ] } );

	// Log in (English admin, so the screenshots show the original texts).
	console.log( 'Log in' );
	await cdp.goto( site + '/wp-login.php?wp_lang=en_US' );
	await cdp.run( `(() => {
		document.querySelector('#user_login').value = ${ JSON.stringify( user ) };
		document.querySelector('#user_pass').value = ${ JSON.stringify( pass ) };
		document.querySelector('#loginform').submit();
	})()` );
	await cdp.once( 'Page.loadEventFired' );
	await sleep( 500 );

	// Hide everything around the form (admin bar, notices of other plugins, the footer) and
	// hide the floating "Save" bar of the form (the header has the same button), so it does not
	// cover a field.
	const tidy = `(() => {
		const s = document.createElement('style');
		s.textContent = '#wpadminbar, .notice:not(.exopite-sof-notice), .update-nag, #wpfooter, .error:not(.exopite-sof-notice) { display: none !important; }'
			+ ' html.wp-toolbar { padding-top: 0 !important; }'
			+ ' .exopite-sof-footer { display: none !important; }'
			// No frame of a third party video in the documentation: a neutral placeholder.
			+ ' .exopite-sof-video .video-wrap { background: #d5dbe1 !important; }'
			+ ' .exopite-sof-video .video-wrap > * { visibility: hidden !important; }';
		document.head.appendChild(s);
	})()`;

	// Options page.
	console.log( 'Options page' );
	await cdp.goto( site + '/wp-admin/admin.php?page=exopite_sof_example' );
	if ( ! await cdp.run( `!!document.querySelector('.exopite-sof-wrapper-menu')` ) ) {
		throw new Error( 'Options page of the example plugin not found (login failed or plugin inactive?).' );
	}
	await cdp.run( tidy );
	await cdp.shot( '.exopite-sof-wrapper-menu', 'options-page' );

	// Every section (tab), then every visible field of it.
	const usedNames = new Set();
	const sections = await cdp.run( `[...document.querySelectorAll('.exopite-sof-nav-list-item[data-section]')].map(li => li.dataset.section)` );
	for ( const section of sections ) {
		console.log( 'Section ' + section );
		await cdp.run( `document.querySelector('.exopite-sof-nav-list-item[data-section="${ section }"]').click()` );
		await sleep( 600 );
		// Switch on the switcher, so the dependent field is visible too.
		if ( 'choices' === section ) {
			await cdp.run( `(() => { const s = document.querySelector('input[name="exopite_sof_example[switcher]"]'); if (s && !s.checked) s.click(); })()` );
			await sleep( 400 );
		}
		await cdp.shot( `.exopite-sof-section-${ section }`, 'section-' + section );

		// Name: the field id, or the field type for fields without a value (notice, content...).
		const fields = await cdp.run( `[...document.querySelectorAll('.exopite-sof-section-${ section } > .exopite-sof-field')].map((f, i) => {
			const type = (f.className.match(/exopite-sof-field-([a-z_]+)/) || [])[1] || 'field';
			const named = f.querySelector('[name^="exopite_sof_example["]');
			const id = named ? named.name.slice('exopite_sof_example['.length).split(']')[0] : type;
			f.setAttribute('data-docs-shot', '${ section }-' + i);
			return { key: '${ section }-' + i, id };
		})` );
		for ( const f of fields ) {
			let name = 'field-' + f.id.replace( /[^a-z0-9_-]/gi, '-' );
			for ( let n = 2; usedNames.has( name ); n++ ) {
				name = 'field-' + f.id + '-' + n;
			}
			usedNames.add( name );
			await cdp.shot( `[data-docs-shot="${ f.key }"]`, name );
		}

		// Extra states: a filled multiple select, a repeater with items.
		if ( 'choices' === section ) {
			await cdp.run( `(() => {
				const s = document.querySelector('select[name="exopite_sof_example[select_multi][]"]');
				[...s.options].forEach((o, i) => { o.selected = i < 2; });
				jQuery(s).trigger('chosen:updated');
				s.closest('.exopite-sof-field').setAttribute('data-docs-shot', 'extra-select-multi');
			})()` );
			await sleep( 300 );
			await cdp.shot( '[data-docs-shot="extra-select-multi"]', 'field-select_multi-filled' );
		}
		if ( 'layout' === section ) {
			await cdp.run( `(async () => {
				const field = document.querySelector('[data-docs-shot="layout-0"]');
				const add = [...field.querySelectorAll('a, button')].find(b => /add new item/i.test(b.textContent));
				for (const title of ['First item', 'Second item']) {
					add.click();
					await new Promise(r => setTimeout(r, 500));
					const inputs = [...field.querySelectorAll('input[name$="[g_title]"]')].filter(i => !i.disabled);
					inputs[inputs.length - 1].value = title;
				}
				// Open the first item only.
				const items = [...field.querySelectorAll('.exopite-sof-cloneable__item')].filter(i => !i.classList.contains('exopite-sof-cloneable__muster'));
				items.forEach((item, i) => item.classList.toggle('exopite-sof-accordion--hidden', i > 0));
			})()` );
			await sleep( 600 );
			await cdp.shot( `[data-docs-shot="layout-0"]`, 'field-group_repeater-items' );
		}
	}

	// Metabox on the edit screen of a post.
	if ( postId ) {
		console.log( 'Metabox' );
		await cdp.goto( site + '/wp-admin/post.php?action=edit&post=' + encodeURIComponent( postId ) );
		await sleep( 2500 ); // The block editor loads the metaboxes late.
		await cdp.run( tidy );
		// Every metabox of the framework, named after its id: metabox-<id>.png.
		const boxes = await cdp.run( `[...document.querySelectorAll('.postbox')].filter(p => p.id && p.querySelector('.exopite-sof-wrapper-metabox')).map(p => p.id)` );
		for ( const id of boxes ) {
			await cdp.shot( '#' + id, 'metabox-' + id.replace( /[^a-z0-9_-]/gi, '-' ) );
		}
	}
} finally {
	try {
		cdp?.ws.close();
	} catch {
		// Ignore.
	}
	proc.kill();
	await sleep( 500 );
	try {
		rmSync( profile, { recursive: true, force: true } );
	} catch {
		// Chrome may still hold a file; the temp folder is cleaned by the system.
	}
}
console.log( 'Done. Run: php docs/_src/build.php' );
