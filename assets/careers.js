/**
 * The search box above a long list of jobs. It only hides rows: every job is
 * in the page as the server sent it. Nothing is sent anywhere.
 */
( function () {
	'use strict';

	function words( text ) {
		return String( text || '' ).toLowerCase().split( /\s+/ ).filter( Boolean );
	}

	function setUp( root ) {
		var input = root.querySelector( '[data-jobiba-search]' );
		var none = root.querySelector( '[data-jobiba-none]' );
		var rows = Array.prototype.slice.call( root.querySelectorAll( '[data-jobiba-job]' ) );
		if ( ! input || ! rows.length ) {
			return;
		}
		input.addEventListener( 'input', function () {
			var wanted = words( input.value );
			var shown = 0;
			rows.forEach( function ( row ) {
				var text = row.getAttribute( 'data-jobiba-job' ) || '';
				var match = wanted.every( function ( word ) {
					return text.indexOf( word ) !== -1;
				} );
				row.hidden = ! match;
				if ( match ) {
					shown += 1;
				}
			} );
			if ( none ) {
				none.hidden = shown > 0;
			}
		} );
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-jobiba-careers]' ), setUp );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
