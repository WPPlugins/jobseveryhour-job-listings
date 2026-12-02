/**
 * "Load more" for Job Listings: appends the next page in place. Without this script the same link opens the next page,
 * so the list works with JavaScript off. Talks only to this site's own REST API.
 */
( function () {
	'use strict';

	var cfg = window.jehjlFront || {};

	function announce( root, text ) {
		var status = root.querySelector( '.jehjl-live' );
		if ( ! status ) {
			status = document.createElement( 'p' );
			status.className = 'jehjl-live jehjl-sr';
			status.setAttribute( 'role', 'status' );
			root.appendChild( status );
		}
		status.textContent = text;
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( '.jehjl-more' ) : null;
		if ( ! link || ! cfg.rest || ! window.fetch ) {
			return;
		}
		var root = link.closest( '.jehjl' );
		var list = root ? root.querySelector( '.jehjl-items' ) : null;
		if ( ! root || ! list || ! root.getAttribute( 'data-jehjl-args' ) ) {
			return;
		}
		event.preventDefault();
		if ( 'true' === link.getAttribute( 'aria-busy' ) ) {
			return;
		}

		var next = parseInt( link.getAttribute( 'data-jehjl-next' ), 10 ) || 2;
		var url = cfg.rest + ( cfg.rest.indexOf( '?' ) === -1 ? '?' : '&' ) +
			'page=' + next +
			'&args=' + encodeURIComponent( root.getAttribute( 'data-jehjl-args' ) ) +
			'&sig=' + encodeURIComponent( root.getAttribute( 'data-jehjl-sig' ) || '' );
		var label = link.textContent;

		link.setAttribute( 'aria-busy', 'true' );
		link.textContent = cfg.loading || label;

		fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.json();
			} )
			.then( function ( data ) {
				var before = list.children.length;
				list.insertAdjacentHTML( 'beforeend', data.html || '' );
				var first = list.children[ before ];
				var target = first ? first.querySelector( 'a' ) : null;
				if ( target ) {
					target.focus( { preventScroll: false } );
				}
				announce( root, cfg.loaded || '' );
				if ( data.more && next < 20 ) {
					link.setAttribute( 'data-jehjl-next', String( next + 1 ) );
					link.href = link.href.replace( /(jeh_page(?:_\d+)?=)\d+/, '$1' + ( next + 1 ) );
					link.textContent = label;
					link.removeAttribute( 'aria-busy' );
				} else {
					var wrap = link.closest( '.jehjl-more-wrap' );
					( wrap || link ).parentNode.removeChild( wrap || link );
				}
			} )
			.catch( function () {
				// The plain link still works: open the next page.
				announce( root, cfg.failed || '' );
				window.location.href = link.href;
			} );
	} );
} )();
