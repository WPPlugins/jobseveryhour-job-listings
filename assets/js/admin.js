/**
 * Settings > Job Listings: live preview, shortcode helper, "Test connection". Admin screen only.
 */
( function () {
	'use strict';

	var cfg = window.jehjlAdmin || {};
	var form = document.getElementById( 'jehjl-settings-form' );
	var preview = document.getElementById( 'jehjl-preview' );
	var shortcode = document.getElementById( 'jehjl-shortcode' );
	if ( ! form || ! preview ) {
		return;
	}

	function values() {
		var out = {};
		var fields = form.querySelectorAll( '[data-preview]' );
		Array.prototype.forEach.call( fields, function ( field ) {
			var key = field.getAttribute( 'data-preview' );
			if ( 'checkbox' === field.type ) {
				if ( field.checked ) {
					out[ key ] = '1';
				}
			} else {
				out[ key ] = field.value;
			}
		} );
		return out;
	}

	function updateShortcode( v ) {
		if ( ! shortcode ) {
			return;
		}
		var parts = [ 'jobseveryhour' ];
		var quote = function ( s ) {
			return String( s ).replace( /"/g, '' ).replace( /\]/g, '' );
		};
		if ( v.query ) {
			parts.push( 'q="' + quote( v.query ) + '"' );
		}
		if ( v.location ) {
			parts.push( 'location="' + quote( v.location ) + '"' );
		}
		if ( v.count ) {
			parts.push( 'count="' + parseInt( v.count, 10 ) + '"' );
		}
		if ( v.layout ) {
			parts.push( 'layout="' + quote( v.layout ) + '"' );
		}
		if ( 'cards' === v.layout && v.columns ) {
			parts.push( 'columns="' + parseInt( v.columns, 10 ) + '"' );
		}
		shortcode.value = '[' + parts.join( ' ' ) + ']';
	}

	var timer = null;
	var seq = 0;
	function refresh() {
		var v = values();
		updateShortcode( v );
		clearTimeout( timer );
		timer = setTimeout( function () {
			var mine = ++seq;
			var body = new URLSearchParams();
			body.append( 'action', 'jehjl_preview' );
			body.append( 'nonce', cfg.nonce );
			Object.keys( v ).forEach( function ( key ) {
				body.append( 'settings[' + key + ']', v[ key ] );
			} );
			preview.setAttribute( 'aria-busy', 'true' );
			preview.style.opacity = '0.55';
			fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					if ( mine === seq && res && res.success ) {
						preview.innerHTML = res.data.html;
					}
				} )
				.catch( function () {} )
				.then( function () {
					if ( mine === seq ) {
						preview.removeAttribute( 'aria-busy' );
						preview.style.opacity = '';
					}
				} );
		}, 600 );
	}

	form.addEventListener( 'change', refresh );
	form.addEventListener( 'input', function ( event ) {
		if ( 'checkbox' !== event.target.type && 'SELECT' !== event.target.tagName ) {
			updateShortcode( values() );
		}
	} );
	updateShortcode( values() );

	var copy = document.getElementById( 'jehjl-copy' );
	if ( copy && shortcode ) {
		copy.addEventListener( 'click', function () {
			shortcode.select();
			var done = function () {
				copy.textContent = cfg.copied || 'Copied';
				setTimeout( function () {
					copy.textContent = cfg.copyLabel || 'Copy';
				}, 1500 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( shortcode.value ).then( done, function () {} );
			} else {
				document.execCommand( 'copy' );
				done();
			}
		} );
	}

	var test = document.getElementById( 'jehjl-test' );
	var result = document.getElementById( 'jehjl-test-result' );
	if ( test && result ) {
		test.addEventListener( 'click', function () {
			var body = new URLSearchParams();
			body.append( 'action', 'jehjl_test' );
			body.append( 'nonce', cfg.nonce );
			test.disabled = true;
			result.className = 'jehjl-test-result';
			result.textContent = cfg.testing || '…';
			fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					var d = res && res.data ? res.data : {};
					if ( res && res.success && d.ok ) {
						result.className = 'jehjl-test-result is-ok';
						result.textContent = String( cfg.ok ).replace( '%1$s', d.ms ).replace( '%2$s', d.total );
					} else {
						result.className = 'jehjl-test-result is-error';
						result.textContent = String( cfg.failed ).replace( '%s', d.message || '' );
					}
				} )
				.catch( function ( e ) {
					result.className = 'jehjl-test-result is-error';
					result.textContent = String( cfg.failed ).replace( '%s', e && e.message ? e.message : '' );
				} )
				.then( function () {
					test.disabled = false;
				} );
		} );
	}
} )();
