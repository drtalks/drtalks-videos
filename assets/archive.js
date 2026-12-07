/**
 * DrTalks Videos — search and filters on the video page.
 *
 * As the visitor types or picks a filter, the results are fetched from the
 * server (same markup the page prints on load) and swapped in place. While they
 * load the grid stays where it is and dims, so nothing jumps.
 *
 * The address bar follows along, so the back button, a reload and a shared
 * link all land on the same search. Page links are ordinary links.
 *
 * If the request fails for any reason, the form is submitted the plain way and
 * the server draws the same results.
 */
/* global drtalksArchive */
( function () {
	'use strict';

	// ---- Searchable filter ------------------------------------------------------

	/**
	 * Turn the "health area, condition or symptom" select into a box the visitor
	 * can type in. The list can run to hundreds of entries, so typing narrows it.
	 *
	 * The select stays in the form (hidden) and keeps the value, so everything
	 * else here treats it like any other filter. Without this script the plain
	 * select shows instead.
	 */
	function enhanceCombo( wrap, cfg ) {
		var select = wrap.querySelector( 'select' );
		if ( ! select || wrap.querySelector( '.drtalks-combo-input' ) ) {
			return;
		}

		// Groups and entries, read from the select's optgroups.
		var groups = [];
		Array.prototype.forEach.call( select.querySelectorAll( 'optgroup' ), function ( og ) {
			groups.push( {
				label: og.label,
				items: Array.prototype.map.call( og.querySelectorAll( 'option' ), function ( o ) {
					return { value: o.value, name: o.textContent };
				} ),
			} );
		} );

		var listId = select.id + '-list';
		var input = document.createElement( 'input' );
		input.type = 'text';
		input.id = select.id + '-input';
		input.className = 'drtalks-archive-select drtalks-combo-input';
		input.placeholder = select.getAttribute( 'data-placeholder' ) || '';
		input.autocomplete = 'off';
		input.spellcheck = false;
		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', listId );

		var clear = document.createElement( 'button' );
		clear.type = 'button';
		clear.className = 'drtalks-combo-clear';
		clear.setAttribute( 'aria-label', cfg.clear || 'Clear filter' );
		clear.innerHTML = '<svg viewBox="0 0 14 14" fill="none" width="14" height="14" aria-hidden="true"><line x1="1" y1="1" x2="13" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="13" y1="1" x2="1" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

		// Down arrow, so the box reads as a dropdown. Clicks go through to the box.
		var arrow = document.createElement( 'span' );
		arrow.className = 'drtalks-combo-arrow';
		arrow.setAttribute( 'aria-hidden', 'true' );
		arrow.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';

		var list = document.createElement( 'ul' );
		list.id = listId;
		list.className = 'drtalks-combo-list';
		list.setAttribute( 'role', 'listbox' );
		list.hidden = true;

		var label = wrap.querySelector( 'label' );
		if ( label ) {
			label.htmlFor = input.id;
			list.setAttribute( 'aria-label', label.textContent );
		}
		select.classList.add( 'drtalks-combo-native' );
		wrap.appendChild( input );
		wrap.appendChild( arrow );
		wrap.appendChild( clear );
		wrap.appendChild( list );

		var options = []; // The entries currently listed, in order.
		var active = -1;

		function selectedName() {
			var o = select.options[ select.selectedIndex ];
			return o && o.value ? o.textContent : '';
		}

		function sync() {
			input.value = selectedName();
			clear.hidden = ! select.value;
			wrap.classList.toggle( 'has-value', !! select.value );
		}

		function setActive( index ) {
			active = index;
			options.forEach( function ( el, i ) {
				el.classList.toggle( 'is-active', i === index );
			} );
			if ( index >= 0 && options[ index ] ) {
				input.setAttribute( 'aria-activedescendant', options[ index ].id );
				// Keep the highlighted entry in view inside the list.
				var top = options[ index ].offsetTop;
				var bottom = top + options[ index ].offsetHeight;
				if ( top < list.scrollTop ) {
					list.scrollTop = top;
				} else if ( bottom > list.scrollTop + list.clientHeight ) {
					list.scrollTop = bottom - list.clientHeight;
				}
			} else {
				input.removeAttribute( 'aria-activedescendant' );
			}
		}

		function render( text ) {
			var needle = text.trim().toLowerCase();
			list.textContent = '';
			options = [];
			groups.forEach( function ( group ) {
				var matches = group.items.filter( function ( item ) {
					return ! needle || item.name.toLowerCase().indexOf( needle ) !== -1;
				} );
				if ( ! matches.length ) {
					return;
				}
				var heading = document.createElement( 'li' );
				heading.className = 'drtalks-combo-group';
				heading.setAttribute( 'role', 'presentation' );
				heading.textContent = group.label;
				list.appendChild( heading );
				matches.forEach( function ( item ) {
					var el = document.createElement( 'li' );
					el.id = listId + '-' + options.length;
					el.className = 'drtalks-combo-option';
					el.setAttribute( 'role', 'option' );
					el.setAttribute( 'aria-selected', item.value === select.value ? 'true' : 'false' );
					el.setAttribute( 'data-value', item.value );
					el.textContent = item.name;
					list.appendChild( el );
					options.push( el );
				} );
			} );
			if ( ! options.length ) {
				var empty = document.createElement( 'li' );
				empty.className = 'drtalks-combo-empty';
				empty.setAttribute( 'role', 'presentation' );
				empty.textContent = cfg.noMatches || 'No matches';
				list.appendChild( empty );
			}
			setActive( -1 );
		}

		function open( text ) {
			render( text );
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
		}

		function close() {
			list.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			setActive( -1 );
		}

		function choose( value ) {
			var changed = select.value !== value;
			select.value = value;
			sync();
			close();
			if ( changed ) {
				select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		}

		input.addEventListener( 'focus', function () {
			input.select();
		} );
		input.addEventListener( 'click', function () {
			if ( list.hidden ) {
				open( '' );
			}
		} );
		input.addEventListener( 'input', function () {
			open( input.value );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				if ( list.hidden ) {
					open( '' );
				}
				if ( options.length ) {
					var step = e.key === 'ArrowDown' ? 1 : -1;
					setActive( ( active + step + options.length ) % options.length );
				}
			} else if ( e.key === 'Enter' ) {
				// Never submit the form from here: pick the highlighted entry, or
				// the only one left, or clear the filter when the box was emptied.
				e.preventDefault();
				if ( ! list.hidden && active >= 0 ) {
					choose( options[ active ].getAttribute( 'data-value' ) );
				} else if ( ! list.hidden && options.length === 1 ) {
					choose( options[ 0 ].getAttribute( 'data-value' ) );
				} else if ( input.value.trim() === '' ) {
					choose( '' );
				}
			} else if ( e.key === 'Escape' && ! list.hidden ) {
				e.preventDefault();
				sync();
				close();
			}
		} );
		input.addEventListener( 'blur', function () {
			// Emptying the box and leaving it removes the filter; anything else
			// that wasn't picked goes back to what is selected.
			if ( input.value.trim() === '' && select.value ) {
				choose( '' );
			} else {
				sync();
				close();
			}
		} );
		// mousedown, not click: it fires before the input's blur closes the list.
		list.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
			var el = e.target.closest ? e.target.closest( '.drtalks-combo-option' ) : null;
			if ( el ) {
				choose( el.getAttribute( 'data-value' ) );
			}
		} );
		clear.addEventListener( 'click', function () {
			choose( '' );
			input.focus();
		} );
		// "Clear all" and the remove-filter chip change the select directly.
		select.addEventListener( 'drtalks:sync', sync );

		sync();
	}

	function init() {
		var input = document.getElementById( 'drtalks-archive-search' );
		var wrap = document.getElementById( 'drtalks-loop-wrap' );
		if ( ! input || ! wrap ) {
			return;
		}

		var cfg = window.drtalksArchive || {};
		var form = document.getElementById( 'drtalks-archive-form' );
		var clearBtn = document.getElementById( 'drtalks-search-clear' );
		var loading = document.getElementById( 'drtalks-search-loading' );
		var count = document.getElementById( 'drtalks-archive-count' );
		var selects = form ? Array.prototype.slice.call( form.querySelectorAll( 'select' ) ) : [];
		Array.prototype.forEach.call( document.querySelectorAll( '[data-drtalks-combo]' ), function ( wrap ) {
			enhanceCombo( wrap, cfg );
		} );
		var controller = null;
		var timer = null;

		// A theme that still uses the first version of the archive template has an
		// empty loading element and a separate (unused) results container.
		if ( loading && ! loading.firstChild ) {
			var spinner = document.createElement( 'span' );
			spinner.className = 'drtalks-spinner';
			spinner.setAttribute( 'aria-hidden', 'true' );
			var label = document.createElement( 'span' );
			label.textContent = cfg.searching || 'Searching';
			loading.appendChild( spinner );
			loading.appendChild( label );
		}

		/** Current search and filters as name/value pairs, leaving out defaults. */
		function params() {
			var out = {};
			var q = input.value.trim();
			if ( q ) {
				out[ input.name || 'vq' ] = q;
			}
			selects.forEach( function ( select ) {
				if ( select.name && select.value && select.value !== select.getAttribute( 'data-default' ) ) {
					out[ select.name ] = select.value;
				}
			} );
			return out;
		}

		function baseUrl() {
			// Page 2 of a search makes no sense once the search changes: go back to page 1.
			return cfg.archiveUrl || window.location.pathname.replace( /\/page\/\d+\/?$/, '/' );
		}

		function pageUrl( p ) {
			var url = new URL( baseUrl(), window.location.href );
			Object.keys( p ).forEach( function ( key ) {
				url.searchParams.set( key, p[ key ] );
			} );
			return url.toString();
		}

		function setBusy( on ) {
			wrap.classList.toggle( 'is-loading', on );
			wrap.setAttribute( 'aria-busy', on ? 'true' : 'false' );
			if ( loading ) {
				loading.hidden = ! on;
			}
		}

		function load() {
			var p = params();
			if ( clearBtn ) {
				clearBtn.hidden = ! input.value;
			}
			if ( controller ) {
				controller.abort();
			}
			controller = window.AbortController ? new AbortController() : null;

			// Without an address to ask (an old template override), reload with the search.
			if ( ! cfg.ajaxUrl || ! window.fetch ) {
				window.location.href = pageUrl( p );
				return;
			}

			var body = new URLSearchParams( p );
			body.set( 'action', 'drtalks_archive_search' );
			setBusy( true );

			fetch( cfg.ajaxUrl, { method: 'POST', body: body, signal: controller ? controller.signal : undefined } )
				.then( function ( res ) {
					if ( ! res.ok ) {
						throw new Error( 'HTTP ' + res.status );
					}
					return res.json();
				} )
				.then( function ( res ) {
					if ( ! res || ! res.success || ! res.data || typeof res.data.html !== 'string' ) {
						throw new Error( 'Bad response' );
					}
					// Server-rendered markup; every value in it is escaped in PHP.
					wrap.innerHTML = res.data.html;
					if ( count ) {
						count.hidden = !! res.data.active;
					}
					setBusy( false );
					window.history.replaceState( null, '', pageUrl( p ) );
				} )
				.catch( function ( err ) {
					if ( err && err.name === 'AbortError' ) {
						return;
					}
					// Let the server draw the page instead.
					window.location.href = pageUrl( p );
				} );
		}

		function loadSoon() {
			clearTimeout( timer );
			timer = setTimeout( load, 350 );
		}

		function loadNow() {
			clearTimeout( timer );
			load();
		}

		input.addEventListener( 'input', loadSoon );
		selects.forEach( function ( select ) {
			select.addEventListener( 'change', loadNow );
		} );
		if ( form ) {
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				loadNow();
			} );
		}
		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', function () {
				input.value = '';
				loadNow();
				input.focus();
			} );
		}

		// "Clear all", "Clear search and filters" and the remove-filter chips are
		// real links (they work without this script); here they update in place.
		wrap.addEventListener( 'click', function ( e ) {
			var link = e.target.closest ? e.target.closest( '[data-drtalks-clear], [data-drtalks-remove]' ) : null;
			if ( ! link ) {
				return;
			}
			e.preventDefault();
			var remove = link.getAttribute( 'data-drtalks-remove' );
			if ( remove === null ) {
				input.value = '';
			}
			selects.forEach( function ( select ) {
				// "Clear" resets the filters and keeps the chosen order; a chip resets its own filter.
				var isOrder = select.hasAttribute( 'data-default' );
				if ( ( remove === null && ! isOrder ) || select.name === remove ) {
					select.value = isOrder ? select.getAttribute( 'data-default' ) : '';
					select.dispatchEvent( new Event( 'drtalks:sync' ) );
				}
			} );
			loadNow();
			input.focus();
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
