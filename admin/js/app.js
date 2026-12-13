/**
 * DrTalks Videos admin screens.
 *
 * Plain DOM, no dependencies. Text from the server is always set with
 * textContent, never as HTML. drtalksApp is provided by wp_localize_script.
 */
( function () {
	'use strict';

	var app = window.drtalksApp;
	if ( ! app ) {
		return;
	}
	var t = app.i18n;

	// --- Helpers -------------------------------------------------------------

	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text !== undefined && text !== null ) {
			node.textContent = text;
		}
		return node;
	}

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str ).replace( /%(\d+\$)?[ds]/g, function ( m, pos ) {
			var index = pos ? parseInt( pos, 10 ) - 1 : i++;
			return args[ index ] !== undefined ? args[ index ] : '';
		} );
	}

	/** POST to admin-ajax. Resolves with the JSON body, or { success: false } on a network error. */
	function post( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', app.nonce );
		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );
		return fetch( app.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( res ) {
				return res.json();
			} )
			.catch( function () {
				return { success: false, data: null };
			} );
	}

	function errorText( res ) {
		if ( res && res.data ) {
			if ( typeof res.data === 'string' ) {
				return res.data;
			}
			if ( res.data.message ) {
				return res.data.message;
			}
		}
		return t.error;
	}

	function debounce( fn, ms ) {
		var timer;
		return function () {
			var args = arguments;
			clearTimeout( timer );
			timer = setTimeout( function () {
				fn.apply( null, args );
			}, ms );
		};
	}

	function avatar( name, photo, size ) {
		if ( photo ) {
			var img = el( 'img', 'drtv-avatar' );
			img.src = photo;
			img.alt = '';
			img.width = img.height = size;
			return img;
		}
		var clean = String( name || '' ).replace( /,.*$/, '' ).trim().split( /\s+/ );
		var initials = ( clean[ 0 ] ? clean[ 0 ][ 0 ] : '' ) + ( clean.length > 1 ? clean[ clean.length - 1 ][ 0 ] : '' );
		var span = el( 'span', 'drtv-avatar', initials.toUpperCase() );
		span.style.width = span.style.height = size + 'px';
		span.setAttribute( 'aria-hidden', 'true' );
		return span;
	}

	/** Busy state for a button: disables it and swaps the label. Returns a restore function. */
	function busy( button, label ) {
		var old = button.textContent;
		button.disabled = true;
		button.textContent = label || t.working;
		return function () {
			button.disabled = false;
			button.textContent = old;
		};
	}

	/**
	 * Placeholder rows that pulse while a search runs, shaped like the results
	 * that replace them. 'kind' is 'expert' or 'video'. Screen readers get the
	 * word "Searching" instead. Does nothing if the rows are already showing,
	 * so the animation doesn't restart on every keystroke.
	 */
	function showSearching( box, kind ) {
		if ( $( '.drtv-result--loading', box ) ) {
			return;
		}
		box.textContent = '';
		box.appendChild( el( 'p', 'screen-reader-text', t.searching ) );
		for ( var i = 0; i < 3; i++ ) {
			var row = el( 'div', 'drtv-result drtv-result--loading' );
			row.setAttribute( 'aria-hidden', 'true' );
			row.appendChild( el( 'span', 'drtv-bone ' + ( kind === 'video' ? 'drtv-bone--thumb' : 'drtv-bone--avatar' ) ) );
			var lines = el( 'div', 'drtv-grow' );
			lines.appendChild( el( 'span', 'drtv-bone drtv-bone--line' ) );
			lines.appendChild( el( 'span', 'drtv-bone drtv-bone--line' ) );
			row.appendChild( lines );
			row.appendChild( el( 'span', 'drtv-bone drtv-bone--btn' ) );
			box.appendChild( row );
		}
	}

	// --- Confirmation dialog -------------------------------------------------

	function confirmDialog( title, body, yes, no, danger ) {
		var modal = $( '#drtv-confirm' );
		if ( ! modal ) {
			return Promise.resolve( window.confirm( title + '\n\n' + body ) ); // eslint-disable-line no-alert
		}
		var yesBtn = $( '#drtv-confirm-yes' );
		var noBtn = $( '#drtv-confirm-no' );
		$( '#drtv-confirm-title' ).textContent = title;
		$( '#drtv-confirm-body' ).textContent = body;
		yesBtn.textContent = yes;
		noBtn.textContent = no || t.cancel;
		yesBtn.className = 'drtv-btn ' + ( danger === false ? 'drtv-btn--pri' : 'drtv-btn--danger' );
		var opener = document.activeElement;
		modal.hidden = false;
		noBtn.focus();

		return new Promise( function ( resolve ) {
			function close( answer ) {
				modal.hidden = true;
				yesBtn.removeEventListener( 'click', onYes );
				noBtn.removeEventListener( 'click', onNo );
				document.removeEventListener( 'keydown', onKey );
				if ( opener && opener.focus ) {
					opener.focus();
				}
				resolve( answer );
			}
			function onYes() {
				close( true );
			}
			function onNo() {
				close( false );
			}
			function onKey( e ) {
				if ( e.key === 'Escape' ) {
					close( false );
				}
			}
			yesBtn.addEventListener( 'click', onYes );
			noBtn.addEventListener( 'click', onNo );
			document.addEventListener( 'keydown', onKey );
		} );
	}

	// --- Actions shared by several screens -----------------------------------

	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '[data-drtv]' );
		if ( ! button ) {
			return;
		}
		var action = button.getAttribute( 'data-drtv' );
		var card = button.closest( '[data-slug]' );
		var slug = card ? card.getAttribute( 'data-slug' ) : '';
		var restore;

		if ( action === 'copy' ) {
			var text = button.getAttribute( 'data-copy' ) || '';
			var done = function () {
				var old = button.textContent;
				button.textContent = t.copied;
				setTimeout( function () {
					button.textContent = old;
				}, 1500 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done );
			} else {
				var area = el( 'textarea' );
				area.value = text;
				document.body.appendChild( area );
				area.select();
				document.execCommand( 'copy' );
				document.body.removeChild( area );
				done();
			}
		} else if ( action === 'hide' || action === 'unhide' ) {
			restore = busy( button );
			post( action === 'hide' ? 'drtalks_hide_video' : 'drtalks_unhide_video', { slug: slug } ).then( function ( res ) {
				if ( res.success ) {
					window.location.reload();
				} else {
					restore();
					window.alert( errorText( res ) ); // eslint-disable-line no-alert
				}
			} );
		} else if ( action === 'remove-video' ) {
			confirmDialog( t.removeVideoTitle, t.removeVideoBody, t.removeVideoYes ).then( function ( yes ) {
				if ( ! yes ) {
					return;
				}
				restore = busy( button );
				post( 'drtalks_remove_video', { slug: slug } ).then( function ( res ) {
					if ( res.success ) {
						window.location.reload();
					} else {
						restore();
					}
				} );
			} );
		} else if ( action === 'check-now' ) {
			busy( button );
			post( 'drtalks_check_now', {} ).then( function () {
				window.location.reload();
			} );
		} else if ( action === 'dismiss' ) {
			post( 'drtalks_dismiss_notice', {} );
			var notice = $( '#drtv-removed-notice' );
			if ( notice ) {
				notice.remove();
			}
		} else if ( action === 'fix-permalinks' ) {
			restore = busy( button );
			post( 'drtalks_fix_permalinks', {} ).then( function ( res ) {
				var banner = $( '#drtv-permalinks' );
				if ( res.success && res.data && res.data.fixed && banner ) {
					banner.remove();
				} else {
					restore();
				}
			} );
		} else if ( action === 'open-add-video' ) {
			openAddVideo();
		} else if ( action === 'close-add-video' ) {
			closeAddVideo();
		} else if ( action === 'open-video-button' ) {
			openVideoButton( button, slug );
		} else if ( action === 'close-video-button' ) {
			closeVideoButton();
		} else if ( action === 'open-video-shortcode' ) {
			openVideoShortcode( button, slug );
		} else if ( action === 'open-grid-shortcode' ) {
			openGridShortcode( button );
		} else if ( action === 'close-shortcode' ) {
			closeShortcode();
		} else if ( action === 'wipe' ) {
			confirmDialog( t.wipeTitle, app.videoCount ? fmt( t.wipeBody, app.videoCount ) : t.wipeBodyNone, t.wipeYes, t.wipeNo ).then( function ( yes ) {
				if ( yes ) {
					wipeEverything( button );
				}
			} );
		}
	} );

	// --- Help: remove everything ----------------------------------------------

	/** Videos are deleted in batches: keep asking until the server says it is done. */
	function wipeEverything( button ) {
		var status = $( '#drtv-wipe-status' );
		var restore = busy( button );
		var say = function ( text, failed ) {
			if ( status ) {
				status.textContent = text;
				status.className = failed ? 'drtv-err' : 'drtv-cap';
				status.hidden = false;
			}
		};
		var step = function () {
			post( 'drtalks_delete_all_data', {} ).then( function ( res ) {
				if ( ! res.success || ! res.data ) {
					restore();
					say( res.data && res.data.message ? res.data.message : t.wipeFailed, true );
					return;
				}
				if ( res.data.done ) {
					window.location.href = app.videosUrl;
					return;
				}
				say( res.data.remaining ? fmt( t.wipeProgress, res.data.remaining ) : t.wipeFinishing, false );
				step();
			} );
		};
		step();
	}

	// --- Videos: wait for a running check to finish ---------------------------

	if ( app.screen === 'videos' && app.running ) {
		var poll = setInterval( function () {
			post( 'drtalks_global_sync_status', {} ).then( function ( res ) {
				if ( ! res.success || ! res.data ) {
					return;
				}
				if ( res.data.state !== 'running' ) {
					clearInterval( poll );
					window.location.reload();
					return;
				}
				// Still adding: show the videos that have arrived so far. Left alone
				// on later pages, so the list doesn't jump while someone is reading it.
				if ( typeof loadList === 'function' && ! /[?&]paged=/.test( window.location.search ) ) {
					loadList( 1, false, true );
				}
			} );
		}, 6000 );
	}

	// --- Videos: page, search and filter the grid without reloading ------------

	var list = $( '#drtv-list' );
	if ( list ) {
		var listForm = $( '#drtv-list-form' );
		var listSearch = $( '#drtv-video-search' );
		var listExpert = $( '#drtv-expert-filter' );
		var listRun = 0;

		var loadList = function ( page, moveFocus, quiet ) {
			var run = ++listRun;
			var query = {
				expert: listExpert ? listExpert.value : '',
				s: listSearch ? listSearch.value.trim() : '',
				paged: page || 1,
			};
			if ( ! quiet ) {
				list.classList.add( 'is-loading' );
			}
			post( 'drtalks_list_videos', query ).then( function ( res ) {
				if ( run !== listRun ) {
					return;
				}
				list.classList.remove( 'is-loading' );
				if ( ! res.success || ! res.data ) {
					return;
				}
				// Server-rendered markup; every value in it is escaped in PHP.
				list.innerHTML = res.data.html;

				// Keep the address bar in step, so a reload or a shared link lands on the same view.
				var url = new URL( window.location.href );
				[ 'expert', 's', 'paged', 'connected' ].forEach( function ( key ) {
					url.searchParams.delete( key );
				} );
				if ( query.expert ) {
					url.searchParams.set( 'expert', query.expert );
				}
				if ( query.s ) {
					url.searchParams.set( 's', query.s );
				}
				if ( query.paged > 1 ) {
					url.searchParams.set( 'paged', query.paged );
				}
				window.history.replaceState( null, '', url.toString() );

				if ( moveFocus ) {
					var top = list.getBoundingClientRect().top + window.pageYOffset - 120;
					window.scrollTo( { top: Math.max( 0, top ), behavior: 'smooth' } );
					var first = list.querySelector( 'a, button' );
					if ( first ) {
						first.focus( { preventScroll: true } );
					}
				}
			} );
		};

		list.addEventListener( 'click', function ( e ) {
			var pageLink = e.target.closest( '[data-drtv-page]' );
			var reset = e.target.closest( '[data-drtv-list-reset]' );
			if ( pageLink ) {
				e.preventDefault();
				loadList( parseInt( pageLink.getAttribute( 'data-drtv-page' ), 10 ), true );
			} else if ( reset ) {
				e.preventDefault();
				if ( listSearch ) {
					listSearch.value = '';
				}
				if ( listExpert ) {
					listExpert.value = '';
				}
				loadList( 1, false );
			}
		} );
		if ( listForm ) {
			listForm.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				loadList( 1, false );
			} );
		}
		if ( listSearch ) {
			listSearch.addEventListener( 'input', debounce( function () {
				loadList( 1, false );
			}, 350 ) );
		}
		if ( listExpert ) {
			listExpert.addEventListener( 'change', function () {
				loadList( 1, false );
			} );
		}
	}

	// --- Videos: add a single video ------------------------------------------

	var addedCount = 0;

	function openAddVideo() {
		var modal = $( '#drtv-add-video' );
		if ( ! modal ) {
			return;
		}
		modal.hidden = false;
		$( '#drtv-add-video-search' ).focus();
	}

	function closeAddVideo() {
		var modal = $( '#drtv-add-video' );
		if ( modal ) {
			modal.hidden = true;
		}
		if ( addedCount ) {
			window.location.reload();
		}
	}

	function videoRow( v, onSite ) {
		var row = el( 'div', 'drtv-result' );
		var thumb = el( 'div', 'drtv-thumb' );
		if ( v.thumbnail_url ) {
			var img = el( 'img' );
			img.src = v.thumbnail_url;
			img.alt = '';
			img.loading = 'lazy';
			thumb.appendChild( img );
		}
		var info = el( 'div', 'drtv-grow' );
		info.appendChild( el( 'p', 'drtv-strong', v.title || v.slug ) );
		if ( v.expert_name ) {
			info.appendChild( el( 'p', 'drtv-cap', v.expert_name ) );
		}
		row.appendChild( thumb );
		row.appendChild( info );

		if ( onSite[ v.slug ] ) {
			row.appendChild( el( 'span', 'drtv-cap', t.onSite ) );
			return row;
		}
		var button = el( 'button', 'drtv-btn', t.add );
		button.type = 'button';
		button.addEventListener( 'click', function () {
			var restore = busy( button );
			post( 'drtalks_add_video', { slug: v.slug } ).then( function ( res ) {
				if ( res.success ) {
					button.textContent = t.added;
					button.classList.add( 'is-on' );
					onSite[ v.slug ] = true;
					addedCount++;
				} else {
					restore();
					info.appendChild( el( 'p', 'drtv-err', errorText( res ) ) );
				}
			} );
		} );
		row.appendChild( button );
		return row;
	}

	var videoSearch = $( '#drtv-add-video-search' );
	if ( videoSearch ) {
		var onSite = {};
		( app.onSite || [] ).forEach( function ( slug ) {
			onSite[ slug ] = true;
		} );
		var videoResults = $( '#drtv-add-video-results' );
		var videoRun = 0;

		// Show the placeholder rows on the first keystroke, before the short
		// wait that keeps the search from firing on every letter. Bumping the
		// counter drops the answer to an earlier search that is still on its way.
		videoSearch.addEventListener( 'input', function () {
			videoRun++;
			if ( videoSearch.value.trim().length < 2 ) {
				videoResults.textContent = '';
			} else {
				showSearching( videoResults, 'video' );
			}
		} );

		videoSearch.addEventListener( 'input', debounce( function () {
			var q = videoSearch.value.trim();
			var run = ++videoRun;
			if ( q.length < 2 ) {
				return;
			}
			post( 'drtalks_search_videos', { q: q, per_page: 10 } ).then( function ( res ) {
				if ( run !== videoRun ) {
					return;
				}
				videoResults.textContent = '';
				if ( ! res.success ) {
					videoResults.appendChild( el( 'p', 'drtv-err', t.unreachable ) );
					return;
				}
				var videos = ( res.data && res.data.videos ) || [];
				if ( ! videos.length ) {
					videoResults.appendChild( el( 'p', 'drtv-cap', fmt( t.noVideos, q ) ) );
					return;
				}
				videos.forEach( function ( v ) {
					videoResults.appendChild( videoRow( v, onSite ) );
				} );
			} );
		}, 350 ) );

		document.addEventListener( 'keydown', function ( e ) {
			var modal = $( '#drtv-add-video' );
			if ( e.key === 'Escape' && modal && ! modal.hidden && $( '#drtv-confirm' ).hidden ) {
				closeAddVideo();
			}
		} );
	}

	// --- Videos: a video's own button -------------------------------------------

	var buttonModal = $( '#drtv-video-button' );
	var buttonOpener = null;
	var buttonSlug = '';

	function buttonMode() {
		var checked = $( 'input[name="drtv_button_mode"]:checked', buttonModal );
		return checked ? checked.value : 'main';
	}

	/** The text and link fields only apply to "its own button". */
	function syncButtonFields() {
		var own = buttonMode() === 'own';
		$( '#drtv-video-button-fields' ).hidden = ! own;
		$( '#drtv-video-button-error' ).hidden = true;
	}

	function openVideoButton( opener, slug ) {
		if ( ! buttonModal ) {
			return;
		}
		buttonOpener = opener;
		buttonSlug = slug;
		var mode = opener.getAttribute( 'data-mode' ) || 'main';
		$( '#drtv-video-button-video' ).textContent = opener.getAttribute( 'data-title' ) || '';
		$( '#drtv-video-button-text' ).value = opener.getAttribute( 'data-text' ) || '';
		$( '#drtv-video-button-url' ).value = opener.getAttribute( 'data-url' ) || '';
		Array.prototype.forEach.call( buttonModal.querySelectorAll( 'input[name="drtv_button_mode"]' ), function ( radio ) {
			radio.checked = radio.value === mode;
		} );
		syncButtonFields();
		buttonModal.hidden = false;
		$( 'input[name="drtv_button_mode"]:checked', buttonModal ).focus();
	}

	function closeVideoButton() {
		if ( ! buttonModal || buttonModal.hidden ) {
			return;
		}
		buttonModal.hidden = true;
		if ( buttonOpener && document.body.contains( buttonOpener ) ) {
			buttonOpener.focus();
		}
	}

	if ( buttonModal ) {
		Array.prototype.forEach.call( buttonModal.querySelectorAll( 'input[name="drtv_button_mode"]' ), function ( radio ) {
			radio.addEventListener( 'change', function () {
				syncButtonFields();
				if ( radio.value === 'own' ) {
					$( '#drtv-video-button-text' ).focus();
				}
			} );
		} );

		$( 'form', buttonModal ).addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var mode = buttonMode();
			var text = $( '#drtv-video-button-text' ).value.trim();
			var url = $( '#drtv-video-button-url' ).value.trim();
			var error = $( '#drtv-video-button-error' );
			if ( mode === 'own' && ( ! text || ! /^https?:\/\/\S+$/i.test( url ) ) ) {
				error.textContent = t.buttonNeedsBoth;
				error.hidden = false;
				return;
			}
			error.hidden = true;
			var restore = busy( $( '#drtv-video-button-save' ), t.saving );
			post( 'drtalks_save_video_button', { slug: buttonSlug, mode: mode, text: text, url: url } ).then( function ( res ) {
				restore();
				if ( ! res.success || ! res.data ) {
					error.textContent = errorText( res );
					error.hidden = false;
					return;
				}
				// Update the card in place, so the grid keeps its page and search.
				if ( buttonOpener ) {
					buttonOpener.setAttribute( 'data-mode', res.data.mode );
					buttonOpener.setAttribute( 'data-text', res.data.text );
					buttonOpener.setAttribute( 'data-url', res.data.url );
					buttonOpener.textContent = res.data.label;
					buttonOpener.classList.toggle( 'is-set', res.data.mode !== 'main' );
				}
				closeVideoButton();
			} );
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! buttonModal.hidden ) {
				closeVideoButton();
			}
		} );
	}

	// --- Videos: shortcode builders -----------------------------------------------

	var videoShortcode = $( '#drtv-video-shortcode' );
	var gridShortcode = $( '#drtv-grid-shortcode' );
	var shortcodeOpen = null;
	var shortcodeOpener = null;
	var shortcodeSlug = '';

	/** Put a finished shortcode in a builder's box and on its Copy button. */
	function showShortcode( modal, code ) {
		$( '.drtv-code', modal ).value = code;
		$( '[data-drtv="copy"]', modal ).setAttribute( 'data-copy', code );
	}

	/** One video: only the parts that are turned off are written out. */
	function buildVideoShortcode() {
		var code = '[drtalks_video slug="' + shortcodeSlug + '"';
		Array.prototype.forEach.call( videoShortcode.querySelectorAll( 'input[data-att]' ), function ( input ) {
			if ( ! input.checked ) {
				code += ' ' + input.getAttribute( 'data-att' ) + '="0"';
			}
		} );
		showShortcode( videoShortcode, code + ']' );
	}

	/** A whole number from a field, kept inside the field's min and max. */
	function fieldNumber( input, fallback ) {
		var n = parseInt( input.value, 10 );
		if ( isNaN( n ) ) {
			return fallback;
		}
		return Math.min( parseInt( input.max, 10 ), Math.max( parseInt( input.min, 10 ), n ) );
	}

	/** The grid: anything still at its default is left out. */
	function buildGridShortcode() {
		var code = '[drtalks_videos';
		var count = fieldNumber( $( '#drtv-gs-count' ), 3 );
		var columns = fieldNumber( $( '#drtv-gs-columns' ), 3 );
		var expert = $( '#drtv-gs-expert' );
		var about = $( '#drtv-gs-about' );
		var order = $( '#drtv-gs-order' ).value;
		var link = $( '#drtv-gs-link' );
		// Quotes and square brackets would end the shortcode early.
		var heading = $( '#drtv-gs-heading' ).value.replace( /[\[\]]/g, '' ).replace( /"/g, "'" ).trim();

		if ( count !== 3 ) {
			code += ' count="' + count + '"';
		}
		if ( columns !== 3 ) {
			code += ' columns="' + columns + '"';
		}
		if ( expert && expert.value ) {
			code += ' expert="' + expert.value + '"';
		}
		if ( about && about.value ) {
			var picked = about.options[ about.selectedIndex ];
			code += ' ' + picked.getAttribute( 'data-att' ) + '="' + about.value + '"';
		}
		if ( order ) {
			code += ' order="' + order + '"';
		}
		if ( link && ! link.checked ) {
			code += ' link="0"';
		}
		if ( heading ) {
			code += ' heading="' + heading + '"';
		}
		showShortcode( gridShortcode, code + ']' );
	}

	function openShortcode( modal, opener ) {
		shortcodeOpen = modal;
		shortcodeOpener = opener;
		modal.hidden = false;
		var output = $( '.drtv-code', modal );
		output.focus();
		output.select();
	}

	function openVideoShortcode( opener, slug ) {
		if ( ! videoShortcode ) {
			return;
		}
		shortcodeSlug = slug;
		$( '#drtv-video-shortcode-video' ).textContent = opener.getAttribute( 'data-title' ) || '';
		// Each video starts from the full shortcode.
		Array.prototype.forEach.call( videoShortcode.querySelectorAll( 'input[data-att]' ), function ( input ) {
			input.checked = true;
		} );
		buildVideoShortcode();
		openShortcode( videoShortcode, opener );
	}

	function openGridShortcode( opener ) {
		if ( ! gridShortcode ) {
			return;
		}
		// The grid keeps your last choices while the page is open.
		buildGridShortcode();
		openShortcode( gridShortcode, opener );
	}

	function closeShortcode() {
		if ( ! shortcodeOpen ) {
			return;
		}
		shortcodeOpen.hidden = true;
		shortcodeOpen = null;
		if ( shortcodeOpener && document.body.contains( shortcodeOpener ) ) {
			shortcodeOpener.focus();
		}
	}

	if ( videoShortcode ) {
		videoShortcode.addEventListener( 'change', buildVideoShortcode );
	}
	if ( gridShortcode ) {
		gridShortcode.addEventListener( 'input', buildGridShortcode );
		gridShortcode.addEventListener( 'change', buildGridShortcode );
		// Leaving a number field puts back a number the shortcode accepts.
		[ '#drtv-gs-count', '#drtv-gs-columns' ].forEach( function ( sel ) {
			var input = $( sel );
			input.addEventListener( 'blur', function () {
				input.value = fieldNumber( input, 3 );
				buildGridShortcode();
			} );
		} );
	}
	if ( videoShortcode || gridShortcode ) {
		[ videoShortcode, gridShortcode ].forEach( function ( modal ) {
			if ( ! modal ) {
				return;
			}
			// Clicking the box selects the whole shortcode.
			$( '.drtv-code', modal ).addEventListener( 'focus', function () {
				this.select();
			} );
			// A click on the dimmed area outside the dialog closes it.
			modal.addEventListener( 'mousedown', function ( e ) {
				if ( e.target === modal ) {
					closeShortcode();
				}
			} );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && shortcodeOpen ) {
				closeShortcode();
			}
		} );
	}

	// --- Connect / Manage experts ---------------------------------------------

	var expertSearch = $( '#drtv-expert-search' );
	if ( expertSearch ) {
		var picks = ( app.picks || [] ).slice();
		var original = picks.map( function ( p ) {
			return p.slug;
		} );
		// A site that connected more than the limit under an older version keeps them.
		var max = Math.max( app.maxExperts, picks.length );
		var results = $( '#drtv-expert-results' );
		var picksBox = $( '#drtv-picks' );
		var hint = $( '#drtv-expert-hint' );
		var hintText = hint.textContent;
		var lastResults = [];
		var expertRun = 0;

		var isPicked = function ( slug ) {
			return picks.some( function ( p ) {
				return p.slug === slug;
			} );
		};

		var renderPicks = function () {
			picksBox.textContent = '';
			picks.forEach( function ( p ) {
				var row = el( 'div', 'drtv-pick' );
				var info = el( 'div', 'drtv-grow' );
				info.appendChild( el( 'p', 'drtv-strong', p.name ) );
				info.appendChild( el( 'p', 'drtv-cap', p.connected ? fmt( t.onYourSite, p.count || 0 ) : t.willBeAdded ) );
				var remove = el( 'button', 'drtv-btn drtv-btn--quiet', t.remove );
				remove.type = 'button';
				remove.addEventListener( 'click', function () {
					picks = picks.filter( function ( x ) {
						return x.slug !== p.slug;
					} );
					renderPicks();
					renderResults();
				} );
				row.appendChild( avatar( p.name, p.photo, 40 ) );
				row.appendChild( info );
				row.appendChild( remove );
				picksBox.appendChild( row );
			} );
			for ( var i = picks.length; i < max; i++ ) {
				var slot = el( 'div', 'drtv-slot' );
				slot.setAttribute( 'aria-hidden', 'true' );
				slot.appendChild( el( 'span', 'drtv-cap', t.openSpot ) );
				picksBox.appendChild( slot );
			}
			$( '#drtv-picks-count' ).textContent = fmt( t.picks, picks.length, max );
			var full = picks.length >= max;
			hint.textContent = full ? fmt( t.full, max ) : hintText;
			hint.className = full ? 'drtv-err' : 'drtv-cap';
		};

		var renderResults = function () {
			// Nothing to redraw: the box holds a message or the searching rows.
			if ( ! lastResults.length ) {
				return;
			}
			results.textContent = '';
			var full = picks.length >= max;
			lastResults.forEach( function ( x ) {
				var row = el( 'div', 'drtv-result' );
				var info = el( 'div', 'drtv-grow' );
				info.appendChild( el( 'p', 'drtv-strong', x.name ) );
				var count = x.video_count;
				info.appendChild( el( 'p', 'drtv-cap', count === null || count === undefined ? ( x.professional_title || t.onDrTalks ) : ( count > 0 ? fmt( t.videoCount, count ) : t.noVideoCount ) ) );
				var picked = isPicked( x.slug );
				var button = el( 'button', 'drtv-btn' + ( picked ? ' is-on' : '' ), picked ? t.added : t.add );
				button.type = 'button';
				button.setAttribute( 'aria-pressed', picked ? 'true' : 'false' );
				button.disabled = ! picked && full;
				button.addEventListener( 'click', function () {
					if ( isPicked( x.slug ) ) {
						picks = picks.filter( function ( p ) {
							return p.slug !== x.slug;
						} );
					} else if ( picks.length < max ) {
						picks.push( { slug: x.slug, name: x.name, photo: x.photo_url || '', count: 0, connected: false } );
					}
					renderPicks();
					renderResults();
				} );
				row.appendChild( avatar( x.name, x.photo_url, 44 ) );
				row.appendChild( info );
				row.appendChild( button );
				results.appendChild( row );
			} );
		};

		var message = function ( text, cls ) {
			results.textContent = '';
			var row = el( 'div', 'drtv-result drtv-result--msg' );
			row.appendChild( el( 'p', cls || 'drtv-cap', text ) );
			results.appendChild( row );
		};

		// Show the placeholder rows on the first keystroke, before the short
		// wait that keeps the search from firing on every letter. Bumping the
		// counter drops the answer to an earlier search that is still on its way.
		expertSearch.addEventListener( 'input', function () {
			expertRun++;
			lastResults = [];
			if ( expertSearch.value.trim().length < 2 ) {
				results.textContent = '';
			} else {
				showSearching( results, 'expert' );
			}
		} );

		expertSearch.addEventListener( 'input', debounce( function () {
			var q = expertSearch.value.trim();
			var run = ++expertRun;
			if ( q.length < 2 ) {
				return;
			}
			post( 'drtalks_search_experts', { q: q, per_page: 8 } ).then( function ( res ) {
				if ( run !== expertRun ) {
					return;
				}
				if ( ! res.success ) {
					message( t.unreachable, 'drtv-err' );
					return;
				}
				lastResults = ( res.data && res.data.experts ) || [];
				if ( ! lastResults.length ) {
					message( fmt( t.noExperts, q ) );
					return;
				}
				renderResults();
			} );
		}, 350 ) );

		var guests = $( '#drtv-include-guests' );
		var saveBtn = $( '#drtv-save-experts' );
		var saveError = $( '#drtv-save-error' );

		var save = function () {
			var restore = busy( saveBtn, t.saving );
			saveError.hidden = true;
			post( 'drtalks_save_experts', {
				experts: JSON.stringify( picks.map( function ( p ) {
					return { slug: p.slug, name: p.name, photo: p.photo };
				} ) ),
				include_guests: guests.checked ? 1 : 0,
			} ).then( function ( res ) {
				if ( res.success && res.data && res.data.redirect ) {
					window.location.href = res.data.redirect;
					return;
				}
				restore();
				saveError.textContent = errorText( res );
				saveError.hidden = false;
			} );
		};

		saveBtn.addEventListener( 'click', function () {
			// Ask before anything comes off the site: one question per removed
			// expert, then one for guest appearances if they were just turned off.
			var removed = ( app.picks || [] ).filter( function ( p ) {
				return original.indexOf( p.slug ) !== -1 && ! isPicked( p.slug );
			} );
			var chain = Promise.resolve( true );
			removed.forEach( function ( p ) {
				chain = chain.then( function ( ok ) {
					return ok ? confirmDialog( fmt( t.removeTitle, p.name ), fmt( t.removeBody, p.count || 0 ), t.removeYes, t.removeNo ) : false;
				} );
			} );
			if ( app.includeGuests && ! guests.checked && original.length ) {
				chain = chain.then( function ( ok ) {
					return ok ? confirmDialog( t.guestsTitle, t.guestsBody, t.guestsYes, t.cancel ) : false;
				} );
			}
			chain.then( function ( ok ) {
				if ( ok ) {
					save();
				}
			} );
		} );

		renderPicks();
	}

	// --- Appearance ------------------------------------------------------------

	var appearance = $( '#drtv-appearance' );
	if ( appearance ) {
		var enabled = $( '#drtv-archive-enabled' );
		var slug = $( '#drtv-archive-slug' );
		var heading = $( '#drtv-archive-heading' );
		var perRow = $( '#drtv-per-row' );
		var rows = $( '#drtv-rows' );
		var order = $( '#drtv-video-order' );
		var watch = $( '#drtv-watch-button' );
		var byline = $( '#drtv-byline' );
		var descShort = $( '#drtv-description-short' );
		var ctaText = $( '#drtv-cta-text' );
		var ctaUrl = $( '#drtv-cta-url' );
		var accentPicker = $( '#drtv-accent-picker' );
		var accentHex = $( '#drtv-accent-hex' );
		var accentReset = $( '#drtv-accent-reset' );
		var accentError = $( '#drtv-accent-error' );
		var state = $( '#drtv-save-state' );
		var slugError = $( '#drtv-slug-error' );
		var oldSlug = appearance.getAttribute( 'data-old-slug' );
		var saveRun = 0;

		var num = function ( input, min, maxValue ) {
			var n = parseInt( input.value, 10 );
			return isNaN( n ) ? min : Math.min( maxValue, Math.max( min, n ) );
		};
		var style = function () {
			var checked = $( 'input[name="template_style"]:checked' );
			return checked ? checked.value : 'video';
		};

		/** Black or white, whichever reads better on the color (same rule as the site). */
		var onColor = function ( hex ) {
			var lum = 0;
			[ 0.2126, 0.7152, 0.0722 ].forEach( function ( weight, i ) {
				var c = parseInt( hex.substr( 1 + i * 2, 2 ), 16 ) / 255;
				lum += weight * ( c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 ) );
			} );
			return 1.05 / ( lum + 0.05 ) >= ( lum + 0.05 ) / 0.055 ? '#ffffff' : '#111111';
		};

		var preview = function () {
			var cols = num( perRow, 1, 6 );
			var count = cols * Math.min( num( rows, 1, 20 ), 4 );
			var grid = $( '#drtv-preview-grid' );
			grid.textContent = '';
			grid.style.gridTemplateColumns = 'repeat(' + cols + ', minmax(0, 1fr))';
			for ( var i = 0; i < count; i++ ) {
				var cell = el( 'div' );
				cell.appendChild( el( 'b' ) );
				cell.appendChild( el( 'i' ) );
				cell.appendChild( el( 'i' ) );
				grid.appendChild( cell );
			}
			$( '#drtv-preview-heading' ).textContent = heading.value || t.defaultHeading;
			$( '#drtv-per-page-note' ).textContent = fmt( t.perPage, cols * num( rows, 1, 20 ) );
			// Accent color on both previews. A half-typed code keeps the last good color.
			var color = accent() || accentPicker.value || app.defaultAccent;
			[ '#drtv-preview-archive', '#drtv-preview-single' ].forEach( function ( sel ) {
				$( sel ).style.setProperty( '--drtv-pv-accent', color );
				$( sel ).style.setProperty( '--drtv-pv-on-accent', onColor( color ) );
			} );

			// Single video: layout, Watch on DrTalks, shortened description, main button.
			var single = $( '#drtv-pv-single' );
			single.classList.toggle( 'is-video', style() === 'video' );
			single.classList.toggle( 'is-blog', style() !== 'video' );
			$( '#drtv-pv-watch' ).hidden = ! watch.checked;
			Array.prototype.forEach.call( document.querySelectorAll( '.drtv-pv-byline' ), function ( el ) {
				el.hidden = ! byline.checked;
			} );
			$( '#drtv-pv-desc' ).classList.toggle( 'is-short', descShort.checked );
			$( '#drtv-pv-more' ).hidden = ! descShort.checked;
			var cta = $( '#drtv-pv-cta' );
			cta.textContent = ctaText.value.trim();
			cta.hidden = ctaText.value.trim() === '' || ctaUrl.value.trim() === '';

			$( '#drtv-archive-fields' ).disabled = ! enabled.checked;
			$( '#drtv-archive-off-note' ).hidden = enabled.checked;
			$( '#drtv-open-archive' ).hidden = ! enabled.checked;
		};

		var saveAppearance = function ( confirmSlug ) {
			var run = ++saveRun;
			state.className = 'drtv-cap';
			state.textContent = t.saving;
			slugError.hidden = true;
			slug.removeAttribute( 'aria-invalid' );
			var data = {
				archive_slug: slug.value,
				archive_heading: heading.value,
				per_row: num( perRow, 1, 6 ),
				rows: num( rows, 1, 20 ),
				video_order: order.value,
				template_style: style(),
				accent_color: accent() || app.defaultAccent,
				description_mode: descShort.checked ? 'short' : 'full',
				cta_text: ctaText.value.trim(),
				cta_url: ctaUrl.value.trim(),
				show_byline: byline.checked ? 1 : 0,
			};
			if ( enabled.checked ) {
				data.archive_enabled = 1;
			}
			if ( watch.checked ) {
				data.show_watch_button = 1;
			}
			if ( confirmSlug ) {
				data.confirm_slug = 1;
			}
			post( 'drtalks_save_appearance', data ).then( function ( res ) {
				if ( run !== saveRun ) {
					return;
				}
				if ( res.success ) {
					oldSlug = slug.value;
					state.className = 'drtv-ok';
					state.textContent = t.saved;
					if ( res.data && res.data.archive_url ) {
						$( '#drtv-open-archive' ).href = res.data.archive_url;
					}
					return;
				}
				var d = res.data || {};
				if ( d.needs_confirm ) {
					confirmDialog( fmt( t.slugTitle, d.new ), fmt( t.slugBody, d.count ), t.slugYes, fmt( t.slugNo, d.old ), false ).then( function ( yes ) {
						if ( yes ) {
							saveAppearance( true );
						} else {
							slug.value = d.old;
							saveAppearance( false );
						}
					} );
					return;
				}
				state.className = 'drtv-err';
				state.textContent = errorText( res );
				if ( d.field === 'archive_slug' ) {
					slug.setAttribute( 'aria-invalid', 'true' );
					slugError.textContent = errorText( res );
					slugError.hidden = false;
				}
			} );
		};

		var typed = debounce( function () {
			saveAppearance( false );
		}, 700 );

		// Accent color: the picker and the code field show the same color. A
		// half-typed code is never saved; the last good color stays.
		var hexPattern = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i;
		function accent() {
			var value = accentHex.value.trim();
			if ( ! hexPattern.test( value ) ) {
				return '';
			}
			value = value.replace( '#', '' ).toLowerCase();
			if ( value.length === 3 ) {
				value = value[ 0 ] + value[ 0 ] + value[ 1 ] + value[ 1 ] + value[ 2 ] + value[ 2 ];
			}
			return '#' + value;
		}
		function accentChanged( save ) {
			var value = accent();
			accentError.hidden = value !== '' || accentHex.value.trim() === '';
			if ( value ) {
				accentHex.removeAttribute( 'aria-invalid' );
				accentPicker.value = value;
				accentReset.disabled = value === app.defaultAccent;
				if ( save ) {
					typed();
				}
			} else {
				accentHex.setAttribute( 'aria-invalid', 'true' );
			}
		}
		accentPicker.addEventListener( 'input', function () {
			accentHex.value = accentPicker.value.toUpperCase();
			accentChanged( true );
			preview();
		} );
		accentHex.addEventListener( 'input', function () {
			accentChanged( true );
			preview();
		} );
		accentHex.addEventListener( 'blur', function () {
			// Leaving the field with a bad code puts the saved color back.
			if ( ! accent() ) {
				accentHex.value = accentPicker.value.toUpperCase();
				accentChanged( false );
			}
		} );
		accentReset.addEventListener( 'click', function () {
			accentHex.value = app.defaultAccent.toUpperCase();
			accentChanged( false );
			preview();
			saveAppearance( false );
		} );

		// Main button: it only shows on the site once it has both text and a link.
		var ctaNote = $( '#drtv-cta-note' );
		var ctaChanged = function () {
			ctaNote.hidden = ( ctaText.value.trim() === '' ) === ( ctaUrl.value.trim() === '' );
			showPreview( 'single' );
			preview();
			typed();
		};
		ctaText.addEventListener( 'input', ctaChanged );
		ctaUrl.addEventListener( 'input', ctaChanged );
		ctaNote.hidden = ( ctaText.value.trim() === '' ) === ( ctaUrl.value.trim() === '' );

		[ heading, perRow, rows ].forEach( function ( input ) {
			input.addEventListener( 'input', function () {
				showPreview( 'archive' );
				preview();
				typed();
			} );
		} );
		// The address only saves when you leave the field, so a half-typed address is never checked.
		slug.addEventListener( 'change', function () {
			saveAppearance( false );
		} );
		// Changing a single-video setting shows the Single video preview, so
		// the change is visible; video page settings show the Video page.
		function showPreview( which ) {
			Array.prototype.forEach.call( document.querySelectorAll( '[data-drtv-preview]' ), function ( tab ) {
				var on = tab.getAttribute( 'data-drtv-preview' ) === which;
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.className = 'drtv-btn ' + ( on ? 'is-selected' : 'drtv-btn--quiet' );
			} );
			$( '#drtv-preview-archive' ).hidden = which !== 'archive';
			$( '#drtv-preview-single' ).hidden = which !== 'single';
		}

		[ enabled, order ].forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				showPreview( 'archive' );
				preview();
				saveAppearance( false );
			} );
		} );
		[ watch, byline, descShort ].forEach( function ( input ) {
			input.addEventListener( 'change', function () {
				showPreview( 'single' );
				preview();
				saveAppearance( false );
			} );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( 'input[name="template_style"]' ), function ( radio ) {
			radio.addEventListener( 'change', function () {
				showPreview( 'single' );
				preview();
				saveAppearance( false );
			} );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-drtv-preview]' ), function ( tab ) {
			tab.addEventListener( 'click', function () {
				showPreview( tab.getAttribute( 'data-drtv-preview' ) );
			} );
		} );
		preview();
	}
}() );
