/**
 * DrTalks Videos — shortened description on a single video page.
 *
 * Runs only when "Shorten long descriptions" is on in Appearance. The whole
 * description is already in the page; this hides everything past the first few
 * lines behind a "Show more" link. Nothing is removed from the page, so
 * search engines and screen readers still get the full text, and without this
 * script the full description simply shows.
 *
 * A description that already fits (or nearly fits) is left alone.
 */
( function () {
	'use strict';

	var nextId = 0;

	function setup( box ) {
		if ( box.getAttribute( 'data-drtalks-clamp-ready' ) ) {
			return;
		}
		box.setAttribute( 'data-drtalks-clamp-ready', '1' );

		// Measure the collapsed height, then see whether the text needs it.
		var full = box.scrollHeight;
		box.classList.add( 'is-collapsed' );
		var short = box.clientHeight;
		// Not worth a link for one extra line or so.
		if ( full <= short + 40 ) {
			box.classList.remove( 'is-collapsed' );
			return;
		}

		if ( ! box.id ) {
			box.id = 'drtalks-description-' + ( ++nextId );
		}
		var more = box.getAttribute( 'data-more' ) || 'Show more';
		var less = box.getAttribute( 'data-less' ) || 'Show less';

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'drtalks-desc-toggle';
		button.setAttribute( 'aria-controls', box.id );
		box.parentNode.insertBefore( button, box.nextSibling );

		function set( collapsed ) {
			box.classList.toggle( 'is-collapsed', collapsed );
			button.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
			button.textContent = collapsed ? more : less;
		}
		set( true );

		button.addEventListener( 'click', function () {
			set( ! box.classList.contains( 'is-collapsed' ) );
		} );

		// Tabbing to a link in the hidden part opens the description, so
		// keyboard focus never lands on something you can't see.
		box.addEventListener( 'focusin', function () {
			if ( box.classList.contains( 'is-collapsed' ) ) {
				set( false );
			}
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.drtalks-video-description[data-drtalks-clamp]' ), setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
