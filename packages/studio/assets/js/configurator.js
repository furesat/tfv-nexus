/* TFV Dynamic Studio: configurator. Works on the real form controls the
 * server renders, so without JavaScript every option stays selectable. */
(function () {
	'use strict';

	function all( selector, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) );
	}
	function words( value ) {
		return ( value || '' ).split( /\s+/ ).filter( Boolean );
	}
	function format( template ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var n = 0;
		return template.replace( /%(\d\$)?[sd]/g, function ( m, pos ) {
			return String( args[ pos ? parseInt( pos, 10 ) - 1 : n++ ] );
		} );
	}

	function setup( root, index ) {
		var data = {};
		try {
			data = JSON.parse( root.getAttribute( 'data-tfv-cfg' ) || '{}' );
		} catch ( e ) {
			return;
		}
		var t = data.i18n || {};
		var key = 'cfg' + ( index ? index + 1 : '' );
		var steps = all( '[data-tfv-cfg-step]', root );
		var photoRules = all( '[data-tfv-cfg-photo]', root );
		var options = all( '[data-tfv-cfg-option]', root );
		var byCode = Object.create( null );
		options.forEach( function ( o ) {
			byCode[ o.getAttribute( 'data-tfv-cfg-option' ) ] = o;
		} );
		var stage = root.querySelector( '.tfv-cfg__image' );
		var thumbs = root.querySelector( '[data-tfv-cfg-thumbs]' );
		var prevPhoto = root.querySelector( '[data-tfv-cfg-prev]' );
		var nextPhoto = root.querySelector( '[data-tfv-cfg-next]' );
		var photoCounter = root.querySelector( '[data-tfv-cfg-counter]' );
		var retryPhoto = root.querySelector( '[data-tfv-cfg-retry]' );
		var notice = root.querySelector( '[data-tfv-cfg-notice]' );
		var imageStatus = root.querySelector( '[data-tfv-cfg-image-status]' );
		var summary = root.querySelector( '[data-tfv-cfg-summary]' );
		var total = root.querySelector( '[data-tfv-cfg-total]' );
		var message = root.querySelector( '[data-tfv-cfg-message]' );
		var undoButton = root.querySelector( '[data-tfv-cfg-undo]' );
		var history = [];
		var current = [];
		var lastImageStep = null;
		var shown = '';
		var activeImages = [];
		var currentGallery = [];
		var activeImageIndex = 0;
		var failedPhotoUrls = Object.create( null );
		var activeExact = true;
		var touchOrigin = null;
		var money = null;
		if ( data.prices && window.Intl ) {
			try {
				money = new Intl.NumberFormat( document.documentElement.lang || undefined, { style: 'currency', currency: data.currency || 'EUR', maximumFractionDigits: 0 } );
			} catch ( e ) {
				money = null;
			}
		}

		function input( o ) {
			return o.querySelector( '[data-tfv-cfg-input]' );
		}
		function label( o ) {
			return o.getAttribute( 'data-label' );
		}
		function stepOf( o ) {
			return o.closest( '[data-tfv-cfg-step]' );
		}
		function chosen() {
			return options.filter( function ( o ) {
				return input( o ).checked;
			} );
		}
		function snapshot() {
			return chosen().map( function ( o ) {
				return o.getAttribute( 'data-tfv-cfg-option' );
			} );
		}
		// Build one consistent set of selections for user changes, shared URLs,
		// Undo and Reset. Requested options have priority in the supplied order.
		// A choice is accepted only together with all its requirements.
		function normalize( codes, blocked ) {
			var rejected = blocked || [];
			var selected = [];

			function insert( o, existing, stack ) {
				if ( ! o ) {
					return null;
				}
				var code = o.getAttribute( 'data-tfv-cfg-option' );
				if ( existing.indexOf( code ) !== -1 ) {
					return existing;
				}
				// An explicitly unchecked requirement must not be re-added.
				// Reject cyclic/unknown dependencies rather than loop forever.
				if ( rejected.indexOf( code ) !== -1 || stack.indexOf( code ) !== -1 ) {
					return null;
				}
				var next = existing.slice();
				var trail = stack.concat( code );
				var required = words( o.getAttribute( 'data-requires' ) );
				for ( var i = 0; i < required.length; i++ ) {
					next = insert( byCode[ required[ i ] ], next, trail );
					if ( ! next ) {
						return null;
					}
				}
				for ( var j = 0; j < next.length; j++ ) {
					var other = byCode[ next[ j ] ];
					if ( conflicts( o, other ) ||
						( stepOf( o ) === stepOf( other ) &&
							'single' === stepOf( o ).getAttribute( 'data-tfv-cfg-step' ) ) ) {
						return null;
					}
				}
				next.push( code );
				return next;
			}

			codes.forEach( function ( code ) {
				if ( byCode[ code ] ) {
					selected = insert( byCode[ code ], selected, [] ) || selected;
				}
			} );
			// Radio steps must have exactly one valid choice when possible.
			steps.forEach( function ( step ) {
				if ( 'single' !== step.getAttribute( 'data-tfv-cfg-step' ) ) {
					return;
				}
				var own = all( '[data-tfv-cfg-option]', step );
				if ( own.some( function ( o ) {
					return selected.indexOf( o.getAttribute( 'data-tfv-cfg-option' ) ) !== -1;
				} ) ) {
					return;
				}
				own.some( function ( o ) {
					var next = insert( o, selected, [] );
					if ( ! next ) {
						return false;
					}
					selected = next;
					return true;
				} );
			} );
			return selected;
		}
		function apply( codes, blocked ) {
			var accepted = normalize( codes, blocked );
			options.forEach( function ( o ) {
				input( o ).checked = accepted.indexOf( o.getAttribute( 'data-tfv-cfg-option' ) ) !== -1;
			} );
			return accepted;
		}
		function conflicts( a, b ) {
			var ca = a.getAttribute( 'data-tfv-cfg-option' );
			var cb = b.getAttribute( 'data-tfv-cfg-option' );
			return words( a.getAttribute( 'data-excludes' ) ).indexOf( cb ) !== -1 ||
				words( b.getAttribute( 'data-excludes' ) ).indexOf( ca ) !== -1;
		}
		function resolve( changed ) {
			var code = changed.getAttribute( 'data-tfv-cfg-option' );
			var checked = input( changed ).checked;
			var requested = snapshot();
			var before = current.slice();
			// The latest user selection wins over an older conflicting choice.
			if ( checked ) {
				requested = [ code ].concat( requested.filter( function ( c ) {
					return c !== code;
				} ) );
			}
			// Clearing a requirement removes dependent options, instead of
			// silently selecting the just-cleared checkbox again.
			var after = apply( requested, checked ? [] : [ code ] );
			var removed = before.filter( function ( c ) {
				var o = byCode[ c ];
				return c !== code && after.indexOf( c ) === -1 && o &&
					( ! checked || stepOf( o ) !== stepOf( changed ) );
			} ).map( function ( c ) {
				return label( byCode[ c ] );
			} );
			var added = after.filter( function ( c ) {
				return c !== code && before.indexOf( c ) === -1;
			} ).map( function ( c ) {
				return label( byCode[ c ] );
			} );
			var notes = [];
			if ( removed.length ) {
				notes.push( format( t.removed || '%1$s: %2$s', label( changed ), removed.join( ', ' ) ) );
			}
			if ( added.length ) {
				notes.push( format( t.added || '%s', added.join( ', ' ) ) );
			}
			return notes;
		}
		function validImages( raw ) {
			// An editor migration or stale attachment may leave an incomplete
			// photo. Never pass those entries to the visible gallery or a match.
			if ( ! Array.isArray( raw ) ) {
				return [];
			}
			return raw.filter( function ( image ) {
				return image && 'string' === typeof image.src && image.src.trim();
			} );
		}
		function images() {
			// New opt-in mapping blocks resolve the whole selected configuration,
			// not just the last colour/interior step. Existing sites without a
			// mapping keep the legacy image-source behaviour below.
			if ( photoRules.length ) {
				var selectedCodes = snapshot();
				var best = null;
				var weight = 0;
				photoRules.forEach( function ( rule ) {
					var required = words( rule.getAttribute( 'data-match' ) );
					if ( ! required.length || required.length <= weight || ! required.every( function ( code ) {
						return byCode[ code ] && selectedCodes.indexOf( code ) !== -1;
					} ) ) {
						return;
					}
					try {
						var matched = validImages( JSON.parse( rule.getAttribute( 'data-images' ) || '[]' ) );
						if ( matched.length ) {
							best = { list: matched, exact: true };
							weight = required.length;
						}
					} catch ( e ) {}
				} );
				// Never silently display another variant's photo when mappings
				// are available but the selected combination is not covered.
				return best || { list: validImages( data.base ), exact: false };
			}
			// The step the visitor changed last shows its pictures first.
			var source = steps.filter( function ( s ) {
				return s.hasAttribute( 'data-tfv-cfg-images' );
			} ).sort( function ( a, b ) {
				return ( b === lastImageStep ) - ( a === lastImageStep );
			} );
			for ( var i = 0; i < source.length; i++ ) {
				var pick = all( '[data-tfv-cfg-option]', source[ i ] ).filter( function ( o ) {
					return input( o ).checked && o.hasAttribute( 'data-images' );
				} )[ 0 ];
				if ( pick ) {
					try {
						var choiceImages = validImages( JSON.parse( pick.getAttribute( 'data-images' ) ) );
						if ( choiceImages.length ) {
							return { list: choiceImages, exact: true };
						}
					} catch ( e ) {}
				}
				// The visitor just chose something without a picture: never show
				// a picture of another choice instead, show the standard view.
				if ( source[ i ] === ( lastImageStep || source[ 0 ] ) ) {
					return { list: validImages( data.base ), exact: false };
				}
			}
			return { list: validImages( data.base ), exact: ! source.length };
		}
		function photoControls( list, at ) {
			var count = format( t.imageOf || '%1$d / %2$d', at + 1, list.length );
			var available = list.filter( function ( image ) {
				return image && image.src && ! failedPhotoUrls[ image.src ];
			} ).length;
			if ( prevPhoto ) {
				prevPhoto.hidden = available < 2;
			}
			if ( nextPhoto ) {
				nextPhoto.hidden = available < 2;
			}
			if ( photoCounter ) {
				photoCounter.hidden = list.length < 2;
				photoCounter.textContent = list.length ? count : '';
			}
			// Thumbnails for failed sources must not invite another broken request
			// or stay keyboard-tabbable after automatic error recovery.
			all( 'button', thumbs ).forEach( function ( b, i ) {
				b.disabled = ! list[ i ] || !! failedPhotoUrls[ list[ i ].src ];
			} );
		}
		function navigatePhoto( direction ) {
			if ( activeImages.length < 2 || ! stage || stage.hidden ) {
				return;
			}
			for ( var offset = 1; offset < activeImages.length; offset++ ) {
				var next = ( activeImageIndex + direction * offset + activeImages.length * 2 ) % activeImages.length;
				var image = activeImages[ next ];
				if ( image && image.src && ! failedPhotoUrls[ image.src ] ) {
					show( activeImages, next, true );
					return;
				}
			}
		}
		function show( list, at, centerThumbnail ) {
			var img = list[ at ];
			if ( ! img || ! stage || 'IMG' !== stage.tagName ) {
				return;
			}
			activeImages = list;
			activeImageIndex = at;
			stage.src = img.src;
			stage.alt = img.alt || '';
			stage.hidden = false;
			if ( retryPhoto ) { retryPhoto.hidden = true; }
			photoControls( list, at );
			// Restore the correct notice after a failed image is retried.
			if ( notice ) {
				notice.hidden = activeExact;
				notice.textContent = activeExact ? '' : t.noImage || '';
			}
			if ( imageStatus ) {
				var count = format( t.imageOf || '%1$d / %2$d', at + 1, list.length );
				imageStatus.textContent = count + ( img.alt ? ': ' + img.alt : '' );
			}
			var buttons = all( 'button', thumbs );
			buttons.forEach( function ( b, i ) {
				b.setAttribute( 'aria-current', i === at ? 'true' : 'false' );
			} );
			// Keep the selected thumbnail visible in a horizontally scrollable strip.
			// Scroll only the gallery, never the entire document.
			if ( centerThumbnail && buttons[ at ] && thumbs && thumbs.scrollTo ) {
				var trackRect = thumbs.getBoundingClientRect();
				var itemRect = buttons[ at ].getBoundingClientRect();
				var left = thumbs.scrollLeft + itemRect.left - trackRect.left +
					( itemRect.width - trackRect.width ) / 2;
				var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
				thumbs.scrollTo( { left: Math.max( 0, left ), behavior: reduceMotion ? 'auto' : 'smooth' } );
			}
		}
		if ( prevPhoto ) {
			prevPhoto.addEventListener( 'click', function () { navigatePhoto( -1 ); } );
		}
		if ( nextPhoto ) {
			nextPhoto.addEventListener( 'click', function () { navigatePhoto( 1 ); } );
		}
		// Keep a broken or expired media URL from displaying a broken-image icon.
		// The visitor can retry a thumbnail or select another genuine photo.
		if ( stage && 'IMG' === stage.tagName ) {
			stage.addEventListener( 'error', function () {
				// An unavailable image must not make the whole verified gallery unusable.
				// Try only photos in this exact active set, never another variant.
				var bad = activeImages[ activeImageIndex ];
				if ( bad && bad.src ) {
					failedPhotoUrls[ bad.src ] = true;
				}
				for ( var offset = 1; offset < activeImages.length; offset++ ) {
					var next = ( activeImageIndex + offset ) % activeImages.length;
					var candidate = activeImages[ next ];
					if ( candidate && candidate.src && ! failedPhotoUrls[ candidate.src ] ) {
						show( activeImages, next, true );
						return;
					}
				}
				// All views failed (or there was only one): show a readable warning.
				stage.removeAttribute( 'src' );
				stage.alt = '';
				stage.hidden = true;
				activeImages = [];
				activeImageIndex = 0;
				photoControls( [], 0 );
				if ( retryPhoto ) { retryPhoto.hidden = false; }
				touchOrigin = null;
				shown = '';
				if ( notice ) {
					notice.hidden = false;
					notice.textContent = t.imageLoadFailed || t.noImage || '';
				}
				if ( imageStatus ) {
					imageStatus.textContent = t.imageLoadFailed || t.noImage || '';
				}
			} );
		}
		// Swipe within the current photo set without hijacking page scrolling.
		if ( stage && 'IMG' === stage.tagName ) {
			stage.addEventListener( 'touchstart', function ( event ) {
				touchOrigin = event.touches.length === 1 ? {
					id: event.touches[ 0 ].identifier,
					x: event.touches[ 0 ].clientX,
					y: event.touches[ 0 ].clientY
				} : null;
			}, { passive: true } );
			stage.addEventListener( 'touchend', function ( event ) {
				// A touchend with no matching finger must never complete a prior swipe.
				var origin = touchOrigin;
				touchOrigin = null;
				if ( ! origin || ! event.changedTouches ) {
					return;
				}
				var ended = Array.prototype.filter.call( event.changedTouches, function ( touch ) {
					return touch.identifier === origin.id;
				} )[ 0 ];
				if ( ! ended ) {
					return;
				}
				var dx = ended.clientX - origin.x;
				var dy = ended.clientY - origin.y;
				if ( activeImages.length < 2 || Math.abs( dx ) < 56 || Math.abs( dx ) <= 1.5 * Math.abs( dy ) ) {
					return;
				}
				navigatePhoto( dx < 0 ? 1 : -1 );
			}, { passive: true } );
			stage.addEventListener( 'touchcancel', function () {
				touchOrigin = null;
			}, { passive: true } );
		}

		function renderImages() {
			if ( retryPhoto ) { retryPhoto.hidden = true; }
			var set = images();
			activeExact = !! set.list.length && set.exact;
			var signature = JSON.stringify( set.list );
			var unavailableText = set.list.length ? t.noImage || '' : t.noPhoto || t.noImage || '';
			if ( notice ) {
				notice.hidden = activeExact;
				notice.textContent = activeExact ? '' : unavailableText;
			}
			if ( signature === shown ) {
				return;
			}
			shown = signature;
			currentGallery = set.list;
			failedPhotoUrls = Object.create( null );
			thumbs.innerHTML = '';
			thumbs.scrollLeft = 0;
			if ( ! set.list.length && stage && 'IMG' === stage.tagName ) {
				activeImages = [];
				activeImageIndex = 0;
				photoControls( [], 0 );
				touchOrigin = null;
				stage.removeAttribute( 'src' );
				stage.alt = '';
				stage.hidden = true;
				if ( imageStatus ) {
					imageStatus.textContent = unavailableText;
				}
				return;
			}
			if ( set.list.length > 1 ) {
				set.list.forEach( function ( img, i ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tfv-cfg__thumb';
					b.setAttribute( 'aria-label', format( t.imageOf || '%1$d / %2$d', i + 1, set.list.length ) + ( img.alt ? ': ' + img.alt : '' ) );
					var pic = document.createElement( 'img' );
					pic.src = img.thumb || img.src;
					pic.alt = '';
					pic.loading = 'lazy';
					var triedOriginal = ! img.thumb || img.thumb === img.src;
					pic.addEventListener( 'error', function () {
						// A failed thumbnail is not proof that the main vehicle photo is bad.
						if ( ! triedOriginal ) {
							triedOriginal = true;
							pic.src = img.src;
							return;
						}
						pic.removeAttribute( 'src' );
						b.className += ' tfv-cfg__thumb--placeholder';
						b.textContent = String( i + 1 );
					} );
					b.appendChild( pic );
					b.addEventListener( 'click', function () {
						// Ignore queued clicks from removed or known-failed thumbnails.
						if ( currentGallery === set.list && ! b.disabled ) {
							show( set.list, i, true );
						}
					} );
					// Native buttons remain tabbable; arrows move between gallery photos.
					b.addEventListener( 'keydown', function ( event ) {
						if ( currentGallery !== set.list || b.disabled ||
							[ 'ArrowLeft', 'ArrowRight', 'Home', 'End' ].indexOf( event.key ) === -1 ) {
							return;
						}
						event.preventDefault();
						if ( 'Home' === event.key || 'End' === event.key ) {
							var at = 'Home' === event.key ? 0 : set.list.length - 1;
							var step = 'Home' === event.key ? 1 : -1;
							for ( ; at >= 0 && at < set.list.length; at += step ) {
								if ( ! failedPhotoUrls[ set.list[ at ].src ] ) {
									show( set.list, at, true );
									break;
								}
							}
						} else {
							navigatePhoto( 'ArrowRight' === event.key ? 1 : -1 );
						}
						var buttons = all( 'button', thumbs );
						if ( buttons[ activeImageIndex ] && ! buttons[ activeImageIndex ].disabled ) {
							buttons[ activeImageIndex ].focus();
						}
					} );
					thumbs.appendChild( b );
				} );
			}
			show( set.list, 0 );
		}
		if ( retryPhoto ) {
			retryPhoto.addEventListener( 'click', function () {
				// A network failure can be transient. Reset only the currently
				// selected photo mapping, never switch to a different car.
				if ( ! stage || ! stage.hidden || ! currentGallery.length ) {
					return;
				}
				failedPhotoUrls = Object.create( null );
				shown = '';
				renderImages();
			} );
		}
		function renderState() {
			var sum = data.basePrice || 0;
			var rows = [];
			steps.forEach( function ( step ) {
				var own = all( '[data-tfv-cfg-option]', step );
				var picked = own.filter( function ( o ) {
					return input( o ).checked;
				} );
				var names = picked.map( label ).join( ', ' ) || t.none || '–';
				var value = step.querySelector( '[data-tfv-cfg-value]' );
				if ( value ) {
					value.textContent = names;
				}
				var legend = step.querySelector( '.tfv-cfg__step-title' );
				var title = legend ? legend.firstChild.textContent.trim() : '';
				rows.push( [ title, names ] );
				own.forEach( function ( o ) {
					var on = input( o ).checked;
					o.classList.toggle( 'is-selected', on );
					var clash = on ? [] : chosen().filter( function ( c ) {
						return conflicts( o, c );
					} );
					o.classList.toggle( 'is-conflict', clash.length > 0 );
					var note = o.querySelector( '[data-tfv-cfg-note]' );
					if ( note ) {
						note.textContent = clash.length ? format( t.excluded || '%s', clash.map( label ).join( ', ' ) ) : '';
					}
					var price = parseFloat( o.getAttribute( 'data-price' ) ) || 0;
					var tag = o.querySelector( '[data-tfv-cfg-price]' );
					if ( tag ) {
						tag.textContent = money && price ? '+ ' + money.format( price ) : '';
					}
					if ( on ) {
						sum += price;
					}
				} );
			} );
			summary.innerHTML = '';
			rows.forEach( function ( r ) {
				var dt = document.createElement( 'dt' );
				dt.textContent = r[ 0 ];
				var dd = document.createElement( 'dd' );
				dd.textContent = r[ 1 ];
				summary.appendChild( dt );
				summary.appendChild( dd );
			} );
			if ( total && money ) {
				total.textContent = money.format( sum );
			}
			undoButton.disabled = ! history.length;
			renderImages();
			var codes = snapshot();
			var url = new URL( window.location.href );
			url.searchParams.set( key, codes.join( ',' ) );
			window.history.replaceState( window.history.state, '', url.toString() );
		}
		function say( text ) {
			message.textContent = text || '';
		}

		var initial = apply( snapshot(), [] );
		var fromUrl = new URL( window.location.href ).searchParams.get( key );
		if ( fromUrl ) {
			var codes = fromUrl.split( ',' ).filter( function ( c ) {
				return byCode[ c ];
			} );
			if ( codes.length ) {
				apply( codes );
			}
		}
		current = snapshot();

		options.forEach( function ( o ) {
			input( o ).addEventListener( 'change', function () {
				history.push( current );
				if ( history.length > 30 ) {
					history.shift();
				}
				if ( stepOf( o ).hasAttribute( 'data-tfv-cfg-images' ) ) {
					lastImageStep = stepOf( o );
				}
				var notes = resolve( o );
				current = snapshot();
				say( notes.join( ' ' ) );
				renderState();
			} );
		} );
		undoButton.addEventListener( 'click', function () {
			if ( history.length ) {
				apply( history.pop() );
				current = snapshot();
				say( '' );
				renderState();
			}
		} );
		root.querySelector( '[data-tfv-cfg-reset]' ).addEventListener( 'click', function () {
			history.push( current );
			lastImageStep = null;
			apply( initial );
			current = snapshot();
			say( '' );
			renderState();
		} );
		root.querySelector( '[data-tfv-cfg-share]' ).addEventListener( 'click', function () {
			var link = window.location.href;
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( link ).then( function () {
					say( t.copied );
				}, function () {
					say( t.copyFailed );
				} );
			} else {
				say( t.copyFailed );
			}
		} );
		root.classList.add( 'is-ready' );
		renderState();
	}

	function init() {
		all( '[data-tfv-cfg]' ).forEach( setup );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
