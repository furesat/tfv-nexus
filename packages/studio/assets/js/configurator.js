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
		var options = all( '[data-tfv-cfg-option]', root );
		var byCode = {};
		options.forEach( function ( o ) {
			byCode[ o.getAttribute( 'data-tfv-cfg-option' ) ] = o;
		} );
		var stage = root.querySelector( '.tfv-cfg__image' );
		var thumbs = root.querySelector( '[data-tfv-cfg-thumbs]' );
		var notice = root.querySelector( '[data-tfv-cfg-notice]' );
		var summary = root.querySelector( '[data-tfv-cfg-summary]' );
		var total = root.querySelector( '[data-tfv-cfg-total]' );
		var message = root.querySelector( '[data-tfv-cfg-message]' );
		var undoButton = root.querySelector( '[data-tfv-cfg-undo]' );
		var history = [];
		var current = [];
		var lastImageStep = null;
		var shown = '';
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
		function apply( codes ) {
			options.forEach( function ( o ) {
				input( o ).checked = codes.indexOf( o.getAttribute( 'data-tfv-cfg-option' ) ) !== -1;
			} );
			fillSingles( [] );
		}
		function conflicts( a, b ) {
			var ca = a.getAttribute( 'data-tfv-cfg-option' );
			var cb = b.getAttribute( 'data-tfv-cfg-option' );
			return words( a.getAttribute( 'data-excludes' ) ).indexOf( cb ) !== -1 || words( b.getAttribute( 'data-excludes' ) ).indexOf( ca ) !== -1;
		}
		// A single-choice step must always have a choice: take the first option
		// that does not clash with the rest of the configuration.
		function fillSingles( avoid ) {
			steps.forEach( function ( step ) {
				if ( 'single' !== step.getAttribute( 'data-tfv-cfg-step' ) ) {
					return;
				}
				var own = all( '[data-tfv-cfg-option]', step );
				if ( own.some( function ( o ) {
					return input( o ).checked;
				} ) ) {
					return;
				}
				var others = chosen();
				var pick = own.filter( function ( o ) {
					return avoid.indexOf( o ) === -1 && ! others.some( function ( c ) {
						return conflicts( o, c );
					} );
				} )[ 0 ] || own[ 0 ];
				if ( pick ) {
					input( pick ).checked = true;
				}
			} );
		}
		// Rules after the visitor picked or cleared an option.
		function resolve( changed ) {
			var notes = [];
			if ( ! input( changed ).checked ) {
				return notes;
			}
			var removed = chosen().filter( function ( o ) {
				return o !== changed && conflicts( o, changed );
			} );
			removed.forEach( function ( o ) {
				input( o ).checked = false;
			} );
			if ( removed.length ) {
				notes.push( format( t.removed || '%1$s: %2$s', label( changed ), removed.map( label ).join( ', ' ) ) );
			}
			var added = [];
			words( changed.getAttribute( 'data-requires' ) ).forEach( function ( code ) {
				var o = byCode[ code ];
				if ( o && ! input( o ).checked ) {
					var out = chosen().filter( function ( c ) {
						return c !== changed && conflicts( c, o );
					} );
					out.forEach( function ( c ) {
						input( c ).checked = false;
					} );
					if ( out.length ) {
						notes.push( format( t.removed || '%1$s: %2$s', label( o ), out.map( label ).join( ', ' ) ) );
					}
					input( o ).checked = true;
					added.push( label( o ) );
				}
			} );
			if ( added.length ) {
				notes.push( format( t.added || '%s', added.join( ', ' ) ) );
			}
			fillSingles( removed );
			return notes;
		}
		function images() {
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
						return { list: JSON.parse( pick.getAttribute( 'data-images' ) ), exact: true };
					} catch ( e ) {}
				}
				// The visitor just chose something without a picture: never show
				// a picture of another choice instead, show the standard view.
				if ( source[ i ] === ( lastImageStep || source[ 0 ] ) ) {
					return { list: data.base || [], exact: false };
				}
			}
			return { list: data.base || [], exact: ! source.length };
		}
		function show( list, at ) {
			var img = list[ at ];
			if ( ! img || ! stage || 'IMG' !== stage.tagName ) {
				return;
			}
			stage.src = img.src;
			stage.alt = img.alt || '';
			all( 'button', thumbs ).forEach( function ( b, i ) {
				b.setAttribute( 'aria-current', i === at ? 'true' : 'false' );
			} );
		}
		function renderImages() {
			var set = images();
			var signature = JSON.stringify( set.list );
			if ( notice ) {
				notice.hidden = set.exact || ! set.list.length;
				notice.textContent = t.noImage || '';
			}
			if ( signature === shown ) {
				return;
			}
			shown = signature;
			thumbs.innerHTML = '';
			if ( set.list.length > 1 ) {
				set.list.forEach( function ( img, i ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tfv-cfg__thumb';
					b.setAttribute( 'aria-label', format( t.imageOf || '%1$d / %2$d', i + 1, set.list.length ) );
					var pic = document.createElement( 'img' );
					pic.src = img.thumb || img.src;
					pic.alt = '';
					pic.loading = 'lazy';
					b.appendChild( pic );
					b.addEventListener( 'click', function () {
						show( set.list, i );
					} );
					thumbs.appendChild( b );
				} );
			}
			show( set.list, 0 );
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

		var initial = snapshot();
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
