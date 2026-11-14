/**
 * TFV Dynamic Studio – animation runtime.
 *
 * Dependency-free. Reveals `[data-tfv-anim]` elements when they enter the
 * viewport, applies stagger delays, drives subtle parallax and the scroll
 * progress bar, and pauses background videos for users who prefer reduced
 * motion. Without this script (or without JavaScript) all content stays
 * visible: the hidden start state only applies under `html.tfv-js`.
 */
( function () {
	'use strict';

	var root = document.documentElement;
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var small = window.matchMedia && window.matchMedia( '(max-width: 781px)' ).matches;

	function showAll() {
		var nodes = document.querySelectorAll( '[data-tfv-anim]' );
		for ( var i = 0; i < nodes.length; i++ ) {
			nodes[ i ].classList.add( 'is-inview' );
		}
	}

	function staggerTargets( el ) {
		var holder = el.querySelector( '[data-tfv-stagger-target]' ) || el;
		return holder.children;
	}

	function prepareStagger( el ) {
		var step = parseInt( el.getAttribute( 'data-tfv-stagger' ), 10 );
		if ( ! step ) {
			return;
		}
		var kids = staggerTargets( el );
		var base = parseInt( getComputedStyle( el ).getPropertyValue( '--tfv-anim-delay' ), 10 ) || 0;
		var type = el.getAttribute( 'data-tfv-anim' );
		var trigger = el.getAttribute( 'data-tfv-trigger' );
		for ( var i = 0; i < kids.length; i++ ) {
			kids[ i ].setAttribute( 'data-tfv-anim', type );
			kids[ i ].setAttribute( 'data-tfv-trigger', trigger );
			kids[ i ].style.setProperty( '--tfv-anim-delay', base + Math.min( i, 12 ) * step + 'ms' );
			if ( el.hasAttribute( 'data-tfv-replay' ) ) {
				kids[ i ].setAttribute( 'data-tfv-replay', '1' );
			}
		}
		// The container itself no longer animates; its children do.
		el.removeAttribute( 'data-tfv-anim' );
		el.classList.add( 'is-inview' );
	}

	function initReveal() {
		var staggered = document.querySelectorAll( '[data-tfv-stagger]' );
		for ( var s = 0; s < staggered.length; s++ ) {
			prepareStagger( staggered[ s ] );
		}

		var nodes = document.querySelectorAll( '[data-tfv-anim][data-tfv-trigger="scroll"]' );
		if ( ! nodes.length ) {
			return;
		}
		if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
			showAll();
			return;
		}
		var observer = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					var el = entry.target;
					if ( entry.isIntersecting ) {
						el.classList.add( 'is-inview' );
						if ( ! el.hasAttribute( 'data-tfv-replay' ) ) {
							observer.unobserve( el );
						}
					} else if ( el.hasAttribute( 'data-tfv-replay' ) ) {
						el.classList.remove( 'is-inview' );
					}
				} );
			},
			{ rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
		);
		for ( var i = 0; i < nodes.length; i++ ) {
			if ( small && nodes[ i ].closest( '.tfv-anim-no-mobile' ) ) {
				nodes[ i ].classList.add( 'is-inview' );
				continue;
			}
			observer.observe( nodes[ i ] );
		}
	}

	function initScrollEffects() {
		var parallax = reduce || small ? [] : Array.prototype.slice.call( document.querySelectorAll( '[data-tfv-parallax]' ) );
		var bars = Array.prototype.slice.call( document.querySelectorAll( '.tfv-scroll-progress__bar' ) );
		var transforms = reduce ? [] : Array.prototype.slice.call( document.querySelectorAll( '[data-tfv-scroll-effect]' ) );
		if ( ! parallax.length && ! bars.length && ! transforms.length ) {
			return;
		}
		var ticking = false;

		function update() {
			ticking = false;
			var vh = window.innerHeight;
			for ( var i = 0; i < parallax.length; i++ ) {
				var el = parallax[ i ];
				var target = el.querySelector( '[data-tfv-parallax-target]' ) || el;
				var rect = el.getBoundingClientRect();
				if ( rect.bottom < 0 || rect.top > vh ) {
					continue;
				}
				var strength = parseInt( el.getAttribute( 'data-tfv-parallax' ), 10 ) || 0;
				var progress = ( rect.top + rect.height / 2 - vh / 2 ) / vh;
				target.style.setProperty( '--tfv-parallax-y', ( -progress * strength * 4 ).toFixed( 1 ) + 'px' );
			}
			// Continuously map viewport scroll progress to one or more visual properties.
			for ( var n = 0; n < transforms.length; n++ ) {
				var node = transforms[ n ];
				if ( small && node.closest( '.tfv-anim-no-mobile' ) ) {
					continue;
				}
				var bounds = node.getBoundingClientRect();
				var full = ( vh - bounds.top ) / Math.max( vh + bounds.height, 1 );
				var start = ( parseInt( node.getAttribute( 'data-tfv-scroll-start' ), 10 ) || 0 ) / 100;
				var end = ( parseInt( node.getAttribute( 'data-tfv-scroll-end' ), 10 ) || 100 ) / 100;
				var amount = Math.max( 0, Math.min( 1, ( full - start ) / Math.max( 0.1, end - start ) ) );
				var p = amount * amount * ( 3 - 2 * amount );
				var intensity = Math.max( 0, Math.min( 100, parseInt( node.getAttribute( 'data-tfv-scroll-intensity' ), 10 ) || 0 ) ) / 100;
				var effect = node.getAttribute( 'data-tfv-scroll-effect' );
				var y = 0;
				var scale = 1;
				var rotation = 0;
				var opacity = 1;
				switch ( effect ) {
					case 'zoom':
						scale = 1 - 0.14 * intensity * ( 1 - p );
						break;
					case 'drift':
						y = 120 * intensity * ( 1 - 2 * p );
						break;
					case 'rotate':
						rotation = 14 * intensity * ( 2 * p - 1 );
						break;
					case 'fade':
						opacity = 1 - 0.8 * intensity * ( 1 - p );
						break;
					case 'custom':
						// Free values: "opacity scale y rotate" at the start and the end.
						var from = ( node.getAttribute( 'data-tfv-scroll-from' ) || '1 1 0 0' ).split( ' ' ).map( parseFloat );
						var to = ( node.getAttribute( 'data-tfv-scroll-to' ) || '1 1 0 0' ).split( ' ' ).map( parseFloat );
						opacity = from[ 0 ] + ( to[ 0 ] - from[ 0 ] ) * p;
						scale = from[ 1 ] + ( to[ 1 ] - from[ 1 ] ) * p;
						y = from[ 2 ] + ( to[ 2 ] - from[ 2 ] ) * p;
						rotation = from[ 3 ] + ( to[ 3 ] - from[ 3 ] ) * p;
						break;
					case 'cinematic':
						y = 80 * intensity * ( 1 - 2 * p );
						scale = 1 - 0.13 * intensity * ( 1 - p );
						opacity = 1 - 0.5 * intensity * ( 1 - p );
						break;
				}
				node.style.setProperty( '--tfv-scroll-y', y.toFixed( 2 ) + 'px' );
				node.style.setProperty( '--tfv-scroll-scale', scale.toFixed( 4 ) );
				node.style.setProperty( '--tfv-scroll-rotation', rotation.toFixed( 2 ) + 'deg' );
				node.style.setProperty( '--tfv-scroll-opacity', opacity.toFixed( 4 ) );
			}
			if ( bars.length ) {
				var max = root.scrollHeight - vh;
				var ratio = max > 0 ? Math.min( 1, Math.max( 0, window.scrollY / max ) ) : 0;
				for ( var b = 0; b < bars.length; b++ ) {
					bars[ b ].style.transform = 'scaleX(' + ratio.toFixed( 4 ) + ')';
				}
			}
		}

		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll, { passive: true } );
		update();
	}

	function initVideos() {
		var heroes = document.querySelectorAll( '.tfv-hero' );
		for ( var i = 0; i < heroes.length; i++ ) {
			( function ( hero ) {
				var video = hero.querySelector( '.tfv-hero__video' );
				var button = hero.querySelector( '.tfv-hero__video-toggle' );
				if ( ! video ) {
					return;
				}
				function sync() {
					if ( button ) {
						button.classList.toggle( 'is-paused', video.paused );
						button.setAttribute( 'aria-pressed', video.paused ? 'true' : 'false' );
					}
				}
				if ( reduce ) {
					video.removeAttribute( 'autoplay' );
					video.pause();
				}
				if ( button ) {
					button.hidden = false;
					button.addEventListener( 'click', function () {
						if ( video.paused ) {
							video.play();
						} else {
							video.pause();
						}
					} );
				}
				video.addEventListener( 'play', sync );
				video.addEventListener( 'pause', sync );
				sync();
			} )( heroes[ i ] );
		}
	}

	/*
	 * Ticker: the block's children scroll endlessly. They are moved into a
	 * track and copied once (hidden from screen readers and keyboard), so the
	 * loop has no seam. Without JS or with reduced motion they stay a row.
	 */
	function initTickers() {
		var nodes = document.querySelectorAll( '[data-tfv-ticker]' );
		for ( var i = 0; i < nodes.length; i++ ) {
			( function ( el ) {
				if ( reduce || el.querySelector( '.tfv-ticker__track' ) ) {
					return;
				}
				var gap = window.getComputedStyle( el ).columnGap;
				var track = document.createElement( 'div' );
				track.className = 'tfv-ticker__track';
				track.style.gap = gap && 'normal' !== gap ? gap : '2rem';
				while ( el.firstChild ) {
					track.appendChild( el.firstChild );
				}
				var originals = Array.prototype.slice.call( track.children );
				if ( ! originals.length ) {
					el.appendChild( track );
					return;
				}
				originals.forEach( function ( child ) {
					var copy = child.cloneNode( true );
					copy.setAttribute( 'aria-hidden', 'true' );
					copy.setAttribute( 'inert', '' );
					copy.removeAttribute( 'id' );
					track.appendChild( copy );
				} );
				el.appendChild( track );
				el.classList.add( 'is-tfv-ticker-ready' );
				function measure() {
					var distance = track.children[ originals.length ].offsetLeft - originals[ 0 ].offsetLeft;
					var speed = parseInt( el.getAttribute( 'data-tfv-ticker-speed' ), 10 ) || 60;
					el.style.setProperty( '--tfv-ticker-distance', distance + 'px' );
					el.style.setProperty( '--tfv-ticker-duration', Math.max( 2, distance / speed ) + 's' );
				}
				measure();
				window.addEventListener( 'load', measure );
				window.addEventListener( 'resize', measure );
			} )( nodes[ i ] );
		}
	}

	/*
	 * Text effects: words or letters appear one after another when the block
	 * comes into view. Text nodes are split in place, so links and bold text
	 * keep working; letters stay grouped per word, so lines break normally.
	 */
	function splitText( el, mode ) {
		var index = 0;
		var walker = document.createTreeWalker( el, NodeFilter.SHOW_TEXT );
		var texts = [];
		while ( walker.nextNode() ) {
			texts.push( walker.currentNode );
		}
		texts.forEach( function ( node ) {
			var parts = node.nodeValue.split( /(\s+)/ );
			var frag = document.createDocumentFragment();
			parts.forEach( function ( part ) {
				if ( '' === part ) {
					return;
				}
				if ( /^\s+$/.test( part ) ) {
					frag.appendChild( document.createTextNode( part ) );
					return;
				}
				var word = document.createElement( 'span' );
				word.className = 'tfv-split__word';
				if ( 'words' === mode ) {
					word.classList.add( 'tfv-split__unit' );
					word.style.setProperty( '--tfv-i', index++ );
					word.textContent = part;
				} else {
					Array.from( part ).forEach( function ( ch ) {
						var letter = document.createElement( 'span' );
						letter.className = 'tfv-split__unit';
						letter.style.setProperty( '--tfv-i', index++ );
						letter.textContent = ch;
						word.appendChild( letter );
					} );
				}
				frag.appendChild( word );
			} );
			node.parentNode.replaceChild( frag, node );
		} );
	}

	var highlights = [];
	var GLYPHS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789#%&*+=?';

	/* Scramble: letters run through random glyphs, then settle in order. */
	function scramble( el ) {
		var units = el.querySelectorAll( '.tfv-split__unit' );
		var step = parseInt( getComputedStyle( el ).getPropertyValue( '--tfv-text-stagger' ), 10 ) || 40;
		var start = null;
		function frame( t ) {
			start = start || t;
			var done = true;
			for ( var i = 0; i < units.length; i++ ) {
				var settle = 300 + i * step;
				if ( t - start >= settle ) {
					units[ i ].textContent = units[ i ].getAttribute( 'data-ch' );
				} else {
					done = false;
					units[ i ].textContent = GLYPHS.charAt( Math.floor( Math.random() * GLYPHS.length ) );
				}
			}
			if ( ! done ) {
				window.requestAnimationFrame( frame );
			}
		}
		window.requestAnimationFrame( frame );
	}
	var scrambleObserver = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				scrambleObserver.unobserve( entry.target );
				scramble( entry.target );
			}
		} );
	}, { threshold: 0.4 } ) : null;

	function initText() {
		var nodes = document.querySelectorAll( '[data-tfv-text]' );
		if ( reduce || ! nodes.length ) {
			return;
		}
		var observer = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-tfv-text-in' );
					observer.unobserve( entry.target );
				}
			} );
		}, { threshold: 0.2 } ) : null;
		for ( var i = 0; i < nodes.length; i++ ) {
			var mode = nodes[ i ].getAttribute( 'data-tfv-text' );
			if ( 'scramble' === mode ) {
				splitText( nodes[ i ], 'letters' );
				nodes[ i ].classList.add( 'is-tfv-scramble-ready' );
				Array.prototype.forEach.call( nodes[ i ].querySelectorAll( '.tfv-split__unit' ), function ( u ) {
					u.setAttribute( 'data-ch', u.textContent );
				} );
				if ( scrambleObserver ) {
					scrambleObserver.observe( nodes[ i ] );
				}
				continue;
			}
			if ( 'highlight' === mode ) {
				splitText( nodes[ i ], 'words' );
				nodes[ i ].classList.add( 'is-tfv-highlight-ready' );
				highlights.push( nodes[ i ] );
				continue;
			}
			splitText( nodes[ i ], 'words' === mode || 'lines' === mode ? 'words' : 'letters' );
			if ( 'lines' === mode ) {
				// Words on the same line share one index, so lines appear together.
				var line = -1;
				var top = null;
				Array.prototype.forEach.call( nodes[ i ].querySelectorAll( '.tfv-split__unit' ), function ( w ) {
					if ( null === top || Math.abs( w.offsetTop - top ) > 2 ) {
						top = w.offsetTop;
						line++;
					}
					w.style.setProperty( '--tfv-i', line );
				} );
			}
			nodes[ i ].classList.add( 'is-tfv-text-ready' );
			if ( observer ) {
				observer.observe( nodes[ i ] );
			} else {
				nodes[ i ].classList.add( 'is-tfv-text-in' );
			}
		}
	}

	/*
	 * Counter: every number in the block counts up from 0 when it comes into
	 * view, in the format the customer typed ("1.250+", "4,8", "98 %").
	 */
	function parseNumber( raw ) {
		var m = raw.match( /^(\d{1,3}(?:([.,\u00a0 ])\d{3})*|\d+)(?:([.,])(\d{1,2}))?$/ );
		if ( ! m ) {
			return null;
		}
		var group = m[ 2 ] || '';
		var whole = parseInt( group ? m[ 1 ].split( group ).join( '' ) : m[ 1 ], 10 );
		var decimals = m[ 4 ] ? m[ 4 ].length : 0;
		return { value: whole + ( decimals ? parseInt( m[ 4 ], 10 ) / Math.pow( 10, decimals ) : 0 ), group: group, point: m[ 3 ] || '', decimals: decimals };
	}

	function formatNumber( n, f ) {
		var fixed = n.toFixed( f.decimals ).split( '.' );
		var whole = fixed[ 0 ];
		if ( f.group ) {
			whole = whole.replace( /\B(?=(\d{3})+(?!\d))/g, f.group );
		}
		return whole + ( f.decimals ? f.point + fixed[ 1 ] : '' );
	}

	function initCounters() {
		var nodes = document.querySelectorAll( '[data-tfv-counter]' );
		if ( reduce || ! nodes.length || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting ) {
					return;
				}
				observer.unobserve( entry.target );
				var el = entry.target;
				var duration = parseInt( el.getAttribute( 'data-tfv-counter' ), 10 ) || 2000;
				var units = Array.prototype.slice.call( el.querySelectorAll( '.tfv-count' ) );
				var start = null;
				function frame( t ) {
					start = start || t;
					var p = Math.min( 1, ( t - start ) / duration );
					var eased = 1 - Math.pow( 1 - p, 3 );
					units.forEach( function ( u ) {
						u.textContent = 1 === p ? u.getAttribute( 'data-final' ) : formatNumber( u._tfvFormat.value * eased, u._tfvFormat );
					} );
					if ( p < 1 ) {
						window.requestAnimationFrame( frame );
					}
				}
				window.requestAnimationFrame( frame );
			} );
		}, { threshold: 0.4 } );
		for ( var i = 0; i < nodes.length; i++ ) {
			var walker = document.createTreeWalker( nodes[ i ], NodeFilter.SHOW_TEXT );
			var texts = [];
			while ( walker.nextNode() ) {
				texts.push( walker.currentNode );
			}
			texts.forEach( function ( node ) {
				var parts = node.nodeValue.split( /(\d[\d.,\u00a0]*\d|\d)/ );
				if ( parts.length < 2 ) {
					return;
				}
				var frag = document.createDocumentFragment();
				parts.forEach( function ( part, idx ) {
					var f = idx % 2 ? parseNumber( part ) : null;
					if ( ! f ) {
						frag.appendChild( document.createTextNode( part ) );
						return;
					}
					var span = document.createElement( 'span' );
					span.className = 'tfv-count';
					span.setAttribute( 'data-final', part );
					span._tfvFormat = f;
					span.textContent = part;
					frag.appendChild( span );
				} );
				node.parentNode.replaceChild( frag, node );
			} );
			Array.prototype.forEach.call( nodes[ i ].querySelectorAll( '.tfv-count' ), function ( u ) {
				// Keep the final width so the line does not jump while counting.
				u.style.minWidth = u.getBoundingClientRect().width + 'px';
				u.textContent = formatNumber( 0, u._tfvFormat );
			} );
			observer.observe( nodes[ i ] );
		}
	}

	var finePointer = window.matchMedia && window.matchMedia( '(pointer: fine)' ).matches;

	/* Magnetic: the block leans toward the pointer while it is over it. */
	function initMagnetic() {
		if ( reduce || ! finePointer ) {
			return;
		}
		var nodes = document.querySelectorAll( '[data-tfv-magnetic]' );
		Array.prototype.forEach.call( nodes, function ( el ) {
			var strength = ( parseInt( el.getAttribute( 'data-tfv-magnetic' ), 10 ) || 40 ) / 100;
			el.addEventListener( 'pointermove', function ( e ) {
				var r = el.getBoundingClientRect();
				var x = ( e.clientX - r.left - r.width / 2 ) * strength * 0.5;
				var y = ( e.clientY - r.top - r.height / 2 ) * strength * 0.5;
				el.style.translate = x.toFixed( 1 ) + 'px ' + y.toFixed( 1 ) + 'px';
			} );
			el.addEventListener( 'pointerleave', function () {
				el.style.translate = '';
			} );
		} );
	}

	/* Custom cursor (TFV Studio → Settings): a dot or ring that follows the
	 * pointer and grows over links and buttons. Mouse and trackpad only. */
	function initCursor() {
		var type = window.tfvCursor;
		if ( ! type || reduce || ! finePointer ) {
			return;
		}
		var dot = document.createElement( 'div' );
		dot.className = 'tfv-cursor tfv-cursor--' + type;
		dot.setAttribute( 'aria-hidden', 'true' );
		document.body.appendChild( dot );
		root.classList.add( 'has-tfv-cursor' );
		var x = 0, y = 0, cx = 0, cy = 0, running = false;
		function tick() {
			cx += ( x - cx ) * 0.25;
			cy += ( y - cy ) * 0.25;
			dot.style.transform = 'translate3d(' + cx + 'px,' + cy + 'px,0)';
			running = Math.abs( x - cx ) > 0.1 || Math.abs( y - cy ) > 0.1;
			if ( running ) {
				window.requestAnimationFrame( tick );
			}
		}
		document.addEventListener( 'pointermove', function ( e ) {
			x = e.clientX;
			y = e.clientY;
			dot.classList.add( 'is-visible' );
			dot.classList.toggle( 'is-active', !! ( e.target.closest && e.target.closest( 'a, button, input, select, textarea, label, [role="button"], [role="tab"], summary' ) ) );
			if ( ! running ) {
				running = true;
				window.requestAnimationFrame( tick );
			}
		} );
		document.addEventListener( 'pointerleave', function () {
			dot.classList.remove( 'is-visible' );
		} );
	}

	/*
	 * Overlay: a Group marked "Open as pop-up" stays hidden until a link to
	 * its anchor (#name) is clicked. Esc, the close button or the backdrop
	 * close it; focus moves in and back. Without JS, :target shows it.
	 */
	function initOverlays() {
		var overlays = document.querySelectorAll( '.tfv-overlay[id]' );
		if ( ! overlays.length ) {
			return;
		}
		var last = null;
		function close( el ) {
			el.classList.remove( 'is-open' );
			document.body.classList.remove( 'has-tfv-overlay' );
			if ( last && last.focus ) {
				last.focus();
			}
		}
		Array.prototype.forEach.call( overlays, function ( el ) {
			el.setAttribute( 'role', 'dialog' );
			el.setAttribute( 'aria-modal', 'true' );
			el.setAttribute( 'tabindex', '-1' );
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'tfv-overlay__close';
			btn.setAttribute( 'aria-label', el.getAttribute( 'data-tfv-close' ) || 'Close' );
			btn.textContent = '\u00d7';
			btn.addEventListener( 'click', function () {
				close( el );
			} );
			el.insertBefore( btn, el.firstChild );
			el.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key ) {
					close( el );
				}
				if ( 'Tab' === e.key ) {
					var f = el.querySelectorAll( 'a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])' );
					if ( ! f.length ) {
						return;
					}
					if ( e.shiftKey && document.activeElement === f[ 0 ] ) {
						e.preventDefault();
						f[ f.length - 1 ].focus();
					} else if ( ! e.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
						e.preventDefault();
						f[ 0 ].focus();
					}
				}
			} );
			el.addEventListener( 'click', function ( e ) {
				if ( e.target === el ) {
					close( el );
				}
			} );
		} );
		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest && e.target.closest( 'a[href^="#"]' );
			if ( ! link || link.getAttribute( 'href' ).length < 2 ) {
				return;
			}
			var target = document.getElementById( decodeURIComponent( link.getAttribute( 'href' ).slice( 1 ) ) );
			if ( ! target || ! target.classList.contains( 'tfv-overlay' ) ) {
				return;
			}
			e.preventDefault();
			last = link;
			target.classList.add( 'is-open' );
			document.body.classList.add( 'has-tfv-overlay' );
			target.focus();
		} );
	}

	/* Flip card on click: Enter and Space flip it too. */
	function initFlips() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-flip="click"]' ), function ( el ) {
			function toggle( e ) {
				if ( e.target.closest( 'a, button' ) ) {
					return;
				}
				var on = el.classList.toggle( 'is-flipped' );
				el.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
			el.addEventListener( 'click', toggle );
			el.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					toggle( e );
				}
			} );
		} );
	}

	/*
	 * Scroll-driven effects that need JavaScript: words lighting up while the
	 * text passes through the viewport, stacked cards that shrink as the next
	 * card slides over them, and a video whose frame follows the scroll.
	 */
	function progressOf( el, start, end ) {
		var r = el.getBoundingClientRect();
		var vh = window.innerHeight;
		var p = ( vh * start - r.top ) / ( vh * ( start - end ) + r.height );
		return Math.max( 0, Math.min( 1, p ) );
	}

	function initScrollDriven() {
		var stacks = reduce ? [] : Array.prototype.slice.call( document.querySelectorAll( '[data-tfv-stack]' ) );
		var videos = reduce ? [] : Array.prototype.slice.call( document.querySelectorAll( '[data-tfv-video-scrub]' ) );
		stacks.forEach( function ( el ) {
			Array.prototype.forEach.call( el.children, function ( card, i ) {
				card.style.setProperty( '--tfv-stack-i', i );
			} );
		} );
		videos.forEach( function ( el ) {
			var video = el.querySelector( 'video' );
			if ( video ) {
				video.pause();
				video.removeAttribute( 'autoplay' );
				video.muted = true;
				video.preload = 'auto';
			}
		} );
		if ( ! highlights.length && ! stacks.length && ! videos.length ) {
			return;
		}
		var ticking = false;
		function update() {
			ticking = false;
			highlights.forEach( function ( el ) {
				var units = el.querySelectorAll( '.tfv-split__unit' );
				var lit = Math.round( progressOf( el, 0.85, 0.35 ) * units.length );
				for ( var i = 0; i < units.length; i++ ) {
					units[ i ].classList.toggle( 'is-lit', i < lit );
				}
			} );
			stacks.forEach( function ( el ) {
				var cards = el.children;
				for ( var k = 0; k < cards.length; k++ ) {
					var covered = 0;
					for ( var j = k + 1; j < cards.length; j++ ) {
						var top = parseFloat( getComputedStyle( cards[ j ] ).top ) || 0;
						if ( cards[ j ].getBoundingClientRect().top <= top + 1 ) {
							covered++;
						}
					}
					cards[ k ].style.transform = covered ? 'scale(' + ( 1 - covered * 0.04 ).toFixed( 3 ) + ')' : '';
					cards[ k ].style.filter = covered ? 'brightness(' + ( 1 - covered * 0.1 ).toFixed( 2 ) + ')' : '';
				}
			} );
			videos.forEach( function ( el ) {
				var video = el.querySelector( 'video' );
				if ( video && video.duration ) {
					video.currentTime = progressOf( el, 1, 0 ) * video.duration;
				}
			} );
		}
		function onScroll() {
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onScroll );
		update();
	}

	/* Cursor label: a small bubble with the block's own text follows the
	 * pointer while it is over the block (mouse and trackpad only). */
	function initCursorLabels() {
		var nodes = document.querySelectorAll( '[data-tfv-cursor-label]' );
		if ( ! nodes.length || ! window.matchMedia || ! window.matchMedia( '(pointer: fine)' ).matches ) {
			return;
		}
		var bubble = document.createElement( 'div' );
		bubble.className = 'tfv-cursor-label';
		bubble.setAttribute( 'aria-hidden', 'true' );
		document.body.appendChild( bubble );
		Array.prototype.forEach.call( nodes, function ( el ) {
			el.classList.add( 'has-tfv-cursor-label' );
			el.addEventListener( 'pointerenter', function () {
				bubble.textContent = el.getAttribute( 'data-tfv-cursor-label' );
				bubble.classList.add( 'is-visible' );
			} );
			el.addEventListener( 'pointerleave', function () {
				bubble.classList.remove( 'is-visible' );
			} );
			el.addEventListener( 'pointermove', function ( e ) {
				bubble.style.transform = 'translate3d(' + e.clientX + 'px,' + e.clientY + 'px,0)';
			} );
		} );
	}

	/*
	 * Horizontal scroll: the blocks inside move sideways while the page
	 * scrolls down. Without JS or with reduced motion they stay a row the
	 * visitor can swipe.
	 */
	function initHScroll() {
		if ( reduce ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-hscroll]' ), function ( el ) {
			var track = document.createElement( 'div' );
			track.className = 'tfv-hscroll__track';
			while ( el.firstChild ) {
				track.appendChild( el.firstChild );
			}
			el.appendChild( track );
			el.classList.add( 'is-tfv-hscroll-ready' );
			var distance = 0;
			function measure() {
				track.style.transform = '';
				distance = Math.max( 0, track.scrollWidth - el.clientWidth );
				el.style.height = ( distance + window.innerHeight ) + 'px';
				move();
			}
			function move() {
				var r = el.getBoundingClientRect();
				var span = Math.max( 1, r.height - window.innerHeight );
				var p = Math.max( 0, Math.min( 1, -r.top / span ) );
				track.style.transform = 'translate3d(' + ( -p * distance ).toFixed( 1 ) + 'px,0,0)';
			}
			var ticking = false;
			window.addEventListener( 'scroll', function () {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( function () {
						ticking = false;
						move();
					} );
				}
			}, { passive: true } );
			window.addEventListener( 'resize', measure );
			window.addEventListener( 'load', measure );
			measure();
		} );
	}

	/*
	 * Image trail: the images of the block appear along the pointer path and
	 * fade out. Touch screens and reduced motion show them as normal images.
	 */
	function initTrails() {
		if ( reduce || ! finePointer ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-trail]' ), function ( el ) {
			var imgs = Array.prototype.slice.call( el.querySelectorAll( 'img' ) );
			if ( ! imgs.length ) {
				return;
			}
			el.classList.add( 'is-tfv-trail-ready' );
			var next = 0;
			var lastX = null;
			var lastY = null;
			el.addEventListener( 'pointermove', function ( e ) {
				if ( null !== lastX && Math.hypot( e.clientX - lastX, e.clientY - lastY ) < 90 ) {
					return;
				}
				lastX = e.clientX;
				lastY = e.clientY;
				var r = el.getBoundingClientRect();
				var copy = document.createElement( 'img' );
				copy.src = imgs[ next ].currentSrc || imgs[ next ].src;
				copy.alt = '';
				copy.setAttribute( 'aria-hidden', 'true' );
				copy.className = 'tfv-trail__img';
				copy.style.left = ( e.clientX - r.left ) + 'px';
				copy.style.top = ( e.clientY - r.top ) + 'px';
				el.appendChild( copy );
				next = ( next + 1 ) % imgs.length;
				window.setTimeout( function () {
					copy.classList.add( 'is-out' );
				}, 650 );
				window.setTimeout( function () {
					copy.remove();
				}, 1300 );
			} );
		} );
	}

	/* Drag: the block follows the pointer and springs back on release. */
	function initDrag() {
		if ( reduce || ! finePointer ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-drag]' ), function ( el ) {
			var sx = 0;
			var sy = 0;
			var dragging = false;
			el.classList.add( 'is-tfv-drag-ready' );
			el.addEventListener( 'pointerdown', function ( e ) {
				if ( e.target.closest( 'a, button, input, textarea, select' ) ) {
					return;
				}
				dragging = true;
				sx = e.clientX;
				sy = e.clientY;
				el.setPointerCapture( e.pointerId );
				el.classList.add( 'is-dragging' );
			} );
			el.addEventListener( 'pointermove', function ( e ) {
				if ( dragging ) {
					el.style.translate = ( e.clientX - sx ) + 'px ' + ( e.clientY - sy ) + 'px';
				}
			} );
			function release() {
				if ( dragging ) {
					dragging = false;
					el.classList.remove( 'is-dragging' );
					el.style.translate = '';
				}
			}
			el.addEventListener( 'pointerup', release );
			el.addEventListener( 'pointercancel', release );
		} );
	}

	/*
	 * Countdown: the headings inside show days, hours, minutes, seconds
	 * until the date; without headings the block's own text is replaced.
	 */
	function initCountdowns() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-countdown]' ), function ( el ) {
			var end = Date.parse( el.getAttribute( 'data-tfv-countdown' ) );
			if ( isNaN( end ) ) {
				return;
			}
			var slots = Array.prototype.slice.call( el.querySelectorAll( 'h1, h2, h3, h4, h5, h6' ), 0, 4 );
			var timer = 0;
			function pad( n ) {
				return ( n < 10 ? '0' : '' ) + n;
			}
			function tick() {
				var left = Math.max( 0, Math.floor( ( end - Date.now() ) / 1000 ) );
				var parts = [ Math.floor( left / 86400 ), Math.floor( left / 3600 ) % 24, Math.floor( left / 60 ) % 60, left % 60 ];
				if ( slots.length ) {
					slots.forEach( function ( slot, i ) {
						var value = 0 === i ? String( parts[ 0 ] ) : pad( parts[ i ] );
						if ( slot.textContent !== value ) {
							slot.textContent = value;
						}
					} );
				} else {
					el.textContent = parts[ 0 ] + ' d ' + pad( parts[ 1 ] ) + ':' + pad( parts[ 2 ] ) + ':' + pad( parts[ 3 ] );
				}
				if ( 0 === left ) {
					el.classList.add( 'is-tfv-countdown-ended' );
					window.clearInterval( timer );
				}
			}
			el.setAttribute( 'role', 'timer' );
			tick();
			timer = window.setInterval( tick, 1000 );
		} );
	}

	/*
	 * Collapse on tap: the first block inside is the toggle; the rest hides.
	 * Without JS everything stays visible.
	 */
	function initCollapse() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-collapse]' ), function ( el ) {
			var head = el.firstElementChild;
			if ( ! head || ! head.nextElementSibling ) {
				return;
			}
			head.classList.add( 'tfv-collapse__toggle' );
			head.setAttribute( 'role', 'button' );
			head.setAttribute( 'tabindex', '0' );
			function set( closed, animate ) {
				var before = el.offsetHeight;
				el.classList.toggle( 'is-collapsed', closed );
				head.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
				if ( animate && ! reduce && el.animate ) {
					var after = el.offsetHeight;
					el.style.overflow = 'hidden';
					var a = el.animate( [ { height: before + 'px' }, { height: after + 'px' } ], { duration: 420, easing: 'cubic-bezier(.22,1,.36,1)' } );
					a.onfinish = a.oncancel = function () {
						el.style.overflow = '';
					};
				}
				window.dispatchEvent( new Event( 'resize' ) );
			}
			set( 'closed' === el.getAttribute( 'data-tfv-collapse' ), false );
			function toggle( e ) {
				if ( e.target.closest( 'a, button, input, textarea, select' ) ) {
					return;
				}
				set( ! el.classList.contains( 'is-collapsed' ), true );
			}
			head.addEventListener( 'click', toggle );
			head.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					toggle( e );
				}
			} );
		} );
	}

	/*
	 * Footer reveal: the block (or the footer template part around it) stays
	 * fixed at the bottom while the content above slides up and uncovers it.
	 * Only when it fits on the screen; otherwise it scrolls normally.
	 */
	function initFooterReveal() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-tfv-footer-reveal]' ), function ( el ) {
			var target = el;
			var parent = el.parentElement;
			if ( parent && parent.classList.contains( 'wp-block-template-part' ) && 1 === parent.children.length ) {
				target = parent;
			}
			var cover = target.previousElementSibling;
			while ( cover && /^(SCRIPT|STYLE|TEMPLATE)$/.test( cover.tagName ) ) {
				cover = cover.previousElementSibling;
			}
			if ( ! cover ) {
				return;
			}
			function opaque( node ) {
				var bg = window.getComputedStyle( node ).backgroundColor;
				return bg && 'transparent' !== bg && ! /rgba\(.*,\s*0\)$/.test( bg ) ? bg : '';
			}
			function background( node ) {
				while ( node ) {
					if ( opaque( node ) ) {
						return opaque( node );
					}
					node = node.parentElement;
				}
				return '';
			}
			var coverBg = '';
			var on = false;
			var ticking = false;
			var shift = 0;
			function move() {
				ticking = false;
				if ( ! on ) {
					shift = 0;
					target.style.transform = '';
					return;
				}
				var h = target.offsetHeight;
				// Natural position = measured position minus the current shift.
				var revealed = window.innerHeight - target.getBoundingClientRect().top + shift;
				shift = Math.max( -Math.min( h, cover.offsetHeight ), Math.min( 0, revealed - h ) );
				target.style.transform = 'translate3d(0,' + shift + 'px,0)';
			}
			function apply() {
				on = ! reduce && target.offsetHeight > 0 && target.offsetHeight < window.innerHeight * 0.9;
				target.classList.toggle( 'is-tfv-footer-reveal', on );
				cover.classList.toggle( 'tfv-footer-reveal-cover', on );
				if ( on && ( coverBg || ! opaque( cover ) ) ) {
					coverBg = coverBg || background( cover.parentElement ) || 'Canvas';
					cover.style.backgroundColor = coverBg;
				} else if ( ! on && coverBg ) {
					cover.style.backgroundColor = '';
				}
				move();
			}
			window.addEventListener( 'scroll', function () {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( move );
				}
			}, { passive: true } );
			apply();
			window.addEventListener( 'resize', apply );
		} );
	}

	function init() {
		window.tfvAnimReady = true;
		initHScroll();
		initTrails();
		initDrag();
		initCountdowns();
		initCollapse();
		initFooterReveal();
		initFlips();
		initOverlays();
		initMagnetic();
		initCursor();
		initCounters();
		initText();
		initScrollDriven();
		initCursorLabels();
		initTickers();
		root.classList.add( 'tfv-js' );
		initReveal();
		initScrollEffects();
		initVideos();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
