/**
 * The search box and the filters of the careers page. They only hide jobs:
 * every job is in the page as the server sent it. Nothing is sent anywhere
 * and nothing is kept in the browser.
 */
( function () {
	'use strict';

	function list( nodes ) {
		return Array.prototype.slice.call( nodes );
	}

	function words( text ) {
		return String( text || '' ).toLowerCase().split( /\s+/ ).filter( Boolean );
	}

	function setUp( root ) {
		var rows = list( root.querySelectorAll( '[data-jobiba-job]' ) );
		var input = root.querySelector( '[data-jobiba-search]' );
		var controls = list( root.querySelectorAll( '[data-jobiba-filter]' ) );
		if ( ! rows.length || ( ! input && ! controls.length ) ) {
			return;
		}
		var tools = root.querySelector( '[data-jobiba-tools]' );
		var none = root.querySelector( '[data-jobiba-none]' );
		var shownText = root.querySelector( '[data-jobiba-shown]' );
		var reset = root.querySelector( '[data-jobiba-reset]' );
		var groups = list( root.querySelectorAll( '[data-jobiba-group]' ) );
		var picked = { place: '', type: '' };

		function show() {
			var wanted = words( input ? input.value : '' );
			var narrowed = wanted.length > 0 || picked.place !== '' || picked.type !== '';
			var shown = 0;
			rows.forEach( function ( row ) {
				var text = row.getAttribute( 'data-jobiba-job' ) || '';
				var fits = wanted.every( function ( word ) {
					return text.indexOf( word ) !== -1;
				} );
				if ( fits && picked.place !== '' ) {
					fits = row.getAttribute( 'data-jobiba-place' ) === picked.place;
				}
				if ( fits && picked.type !== '' ) {
					fits = row.getAttribute( 'data-jobiba-type' ) === picked.type;
				}
				row.hidden = ! fits;
				if ( fits ) {
					shown += 1;
				}
			} );
			groups.forEach( function ( group ) {
				group.hidden = ! group.querySelector( '[data-jobiba-job]:not([hidden])' );
			} );
			if ( none ) {
				none.hidden = shown > 0;
			}
			if ( shownText ) {
				if ( ! narrowed ) {
					shownText.textContent = '';
				} else if ( shown > 0 ) {
					shownText.textContent = ( shownText.getAttribute( 'data-jobiba-text' ) || '' ).replace( '{n}', String( shown ) );
				} else {
					shownText.textContent = shownText.getAttribute( 'data-jobiba-nomatch' ) || '';
				}
			}
			if ( reset ) {
				reset.hidden = ! narrowed;
			}
		}

		function pick( kind, value ) {
			if ( kind !== 'place' && kind !== 'type' ) {
				return;
			}
			picked[ kind ] = value || '';
			controls.forEach( function ( control ) {
				if ( control.getAttribute( 'data-jobiba-filter' ) !== kind ) {
					return;
				}
				if ( control.tagName === 'SELECT' ) {
					control.value = picked[ kind ];
				} else {
					control.setAttribute( 'aria-pressed', ( control.getAttribute( 'data-jobiba-value' ) || '' ) === picked[ kind ] ? 'true' : 'false' );
				}
			} );
		}

		if ( input ) {
			input.addEventListener( 'input', show );
		}
		controls.forEach( function ( control ) {
			var kind = control.getAttribute( 'data-jobiba-filter' );
			if ( control.tagName === 'SELECT' ) {
				control.addEventListener( 'change', function () {
					pick( kind, control.value );
					show();
				} );
			} else {
				control.addEventListener( 'click', function () {
					pick( kind, control.getAttribute( 'data-jobiba-value' ) );
					show();
				} );
			}
		} );
		if ( reset ) {
			reset.addEventListener( 'click', function () {
				if ( input ) {
					input.value = '';
				}
				pick( 'place', '' );
				pick( 'type', '' );
				show();
				if ( input ) {
					input.focus();
				}
			} );
		}
		if ( tools ) {
			tools.hidden = false;
		}
	}

	function start() {
		list( document.querySelectorAll( '[data-jobiba-careers]' ) ).forEach( setUp );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
