/**
 * Clean BO: settings page.
 */
( function () {
	'use strict';

	var search = document.getElementById( 'clean-bo-search' );
	var counter = document.getElementById( 'clean-bo-visible' );
	var empty = document.querySelector( '.clean-bo-empty' );
	var rows = Array.prototype.slice.call( document.querySelectorAll( '.clean-bo-item' ) );

	if ( ! search || ! counter || ! empty ) {
		return;
	}

	function toggleOf( row ) {
		return row.querySelector( '.clean-bo-switch' );
	}

	function refresh() {
		var visible = 0;
		rows.forEach( function ( row ) {
			var on = toggleOf( row ).checked;
			row.classList.toggle( 'is-off', ! on );
			visible += on ? 1 : 0;
		} );
		counter.textContent = visible;
	}

	function filter() {
		var term = search.value.trim().toLowerCase();
		var matches = 0;
		rows.forEach( function ( row ) {
			var match = row.textContent.toLowerCase().indexOf( term ) !== -1;
			row.hidden = ! match;
			matches += match ? 1 : 0;
		} );
		empty.hidden = matches > 0;
	}

	rows.forEach( function ( row ) {
		toggleOf( row ).addEventListener( 'change', refresh );
	} );

	document.querySelectorAll( '[data-clean-bo-set]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var on = button.getAttribute( 'data-clean-bo-set' ) === '1';
			rows.forEach( function ( row ) {
				toggleOf( row ).checked = on;
			} );
			refresh();
		} );
	} );

	search.addEventListener( 'input', filter );

	// Enter in the search field must not save the form.
	search.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
		}
	} );

	refresh();
} )();
