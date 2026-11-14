/**
 * Animation Studio – adds an "Animation" panel to every block.
 *
 * Settings are stored in the `tfvAnimation` attribute and applied on the
 * server (see includes/class-animations.php), so static core and third-party
 * blocks never fail validation because of them.
 */
import { __ } from '@wordpress/i18n';
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	ToggleControl,
	TextControl,
	Button,
	Flex,
} from '@wordpress/components';

const EXCLUDED = [
	'core/freeform',
	'core/html',
	'core/shortcode',
	'core/block',
	'core/template-part',
	'core/nextpage',
	'core/more',
	'tfv/scroll-progress',
];

const EASINGS = {
	smooth: 'cubic-bezier(.22,.61,.36,1)',
	gentle: 'cubic-bezier(.4,0,.2,1)',
	expo: 'cubic-bezier(.16,1,.3,1)',
	linear: 'linear',
	spring: 'linear(0, 0.009, 0.035 2.1%, 0.141, 0.281 6.7%, 0.723 12.9%, 0.938 16.7%, 1.017, 1.077, 1.121, 1.149 24.3%, 1.159, 1.163, 1.161, 1.154 29.9%, 1.129 32.8%, 1.051 39.6%, 1.017 43.1%, 0.991, 0.977 51%, 0.974 53.8%, 0.975 57.1%, 0.997 69.8%, 1.003 76.9%, 1.004 83.8%, 1)',
	'soft-spring': 'linear(0, 0.06 3%, 0.29 9%, 0.62 17%, 0.87 26%, 1.01 36%, 1.05 44%, 1.04 52%, 1.01 64%, 1)',
};

const DEFAULTS = {
	entrance: '',
	hover: '',
	duration: 700,
	delay: 0,
	easing: 'smooth',
	trigger: 'scroll',
	replay: false,
	mobile: true,
	stagger: 0,
	parallax: 0,
	distance: 36,
	blur: 12,
	hoverDuration: 450,
	hoverStrength: 50,
	loop: '',
	loopDuration: 3000,
	loopStrength: 50,
	magnetic: 0,
	press: '',
	overlay: '',
	flip: '',
	hscroll: false,
	hscrollItem: 420,
	imageTrail: false,
	footerReveal: false,
	collapse: '',
	countdown: '',
	drag: false,
	stack: false,
	stackTop: 96,
	stackOffset: 16,
	videoScrub: false,
	cursorLabel: '',
	scrollFrom: { opacity: 0, scale: 0.9, y: 60, rotate: 0 },
	scrollTo: { opacity: 1, scale: 1, y: 0, rotate: 0 },
	counter: false,
	counterDuration: 2000,
	text: '',
	textStagger: 40,
	ticker: '',
	tickerSpeed: 60,
	tickerPause: true,
	scrollEffect: '',
	scrollIntensity: 60,
	scrollStart: 15,
	scrollEnd: 85,
};

function isSupported( name ) {
	return ! EXCLUDED.includes( name );
}

addFilter(
	'blocks.registerBlockType',
	'tfv-studio/animation-attribute',
	( settings, name ) => {
		if ( ! isSupported( name ) ) {
			return settings;
		}
		return {
			...settings,
			attributes: {
				...settings.attributes,
				tfvAnimation: { type: 'object' },
			},
		};
	}
);

/**
 * Plays the configured entrance once on the block's element in the canvas.
 *
 * @param {string} clientId Block client ID.
 * @param {Object} anim     Animation settings.
 */
function playPreview( clientId, anim ) {
	const frame = document.querySelector( 'iframe[name="editor-canvas"]' );
	const doc = frame?.contentDocument || document;
	const element = doc.getElementById( `block-${ clientId }` );
	if ( ! element || ! anim.entrance ) {
		return;
	}
	const cleanup = () => {
		element.classList.remove( 'tfv-anim-preview' );
		element.removeAttribute( 'data-tfv-anim' );
		element.style.removeProperty( '--tfv-anim-duration' );
		element.style.removeProperty( '--tfv-anim-delay' );
		element.style.removeProperty( '--tfv-anim-ease' );
		element.style.removeProperty( '--tfv-anim-distance' );
		element.style.removeProperty( '--tfv-anim-blur' );
	};
	cleanup();
	// Force a reflow so the animation restarts when the button is pressed again.
	void element.offsetWidth; // eslint-disable-line no-void
	element.setAttribute( 'data-tfv-anim', anim.entrance );
	element.style.setProperty( '--tfv-anim-duration', `${ anim.duration }ms` );
	element.style.setProperty( '--tfv-anim-delay', `${ anim.delay }ms` );
	element.style.setProperty(
		'--tfv-anim-ease',
		EASINGS[ anim.easing ] || EASINGS.smooth
	);
	element.style.setProperty( '--tfv-anim-distance', `${ anim.distance }px` );
	element.style.setProperty( '--tfv-anim-blur', `${ anim.blur }px` );
	element.classList.add( 'tfv-anim-preview' );
	window.setTimeout( cleanup, anim.duration + anim.delay + 150 );
}

/**
 * Previews the hover treatment in the editor without moving the pointer.
 *
 * @param {string} clientId Block client ID.
 * @param {Object} anim     Animation settings.
 */
function playHoverPreview( clientId, anim ) {
	const frame = document.querySelector( 'iframe[name="editor-canvas"]' );
	const doc = frame?.contentDocument || document;
	const element = doc.getElementById( `block-${ clientId }` );
	if ( ! element || ! anim.hover ) {
		return;
	}
	const strength = anim.hoverStrength;
	const className = `tfv-hover-${ anim.hover }`;
	const css = {
		'--tfv-hover-duration': `${ anim.hoverDuration }ms`,
		'--tfv-hover-y': `${ 2 + Math.round( strength * 0.12 ) }px`,
		'--tfv-hover-scale': ( 1.01 + strength * 0.0006 ).toFixed( 3 ),
		'--tfv-hover-tilt': `${ ( 1 + strength * 0.05 ).toFixed( 2 ) }deg`,
		'--tfv-hover-pan': `${ 2 + Math.round( strength * 0.12 ) }%`,
		'--tfv-hover-ring': `${ 1 + Math.round( strength * 0.04 ) }px`,
		'--tfv-hover-brightness': ( 1.02 + strength * 0.0018 ).toFixed( 3 ),
		'--tfv-hover-gray': ( strength / 100 ).toFixed( 2 ),
	};
	Object.entries( css ).forEach( ( [ key, value ] ) =>
		element.style.setProperty( key, value )
	);
	element.classList.add( className, 'tfv-hover-preview' );
	window.setTimeout( () => {
		element.classList.remove( className, 'tfv-hover-preview' );
		Object.keys( css ).forEach( ( key ) =>
			element.style.removeProperty( key )
		);
	}, anim.hoverDuration + 350 );
}

/**
 * Demonstrates a scroll transform in the canvas without changing saved content.
 *
 * @param {string} clientId Block client ID.
 * @param {Object} anim     Animation settings.
 */
function previewScrollTransform( clientId, anim ) {
	const frame = document.querySelector( 'iframe[name="editor-canvas"]' );
	const doc = frame?.contentDocument || document;
	const el = doc.getElementById( `block-${ clientId }` );
	if ( ! el || ! anim.scrollEffect ) {
		return;
	}
	const intensity = anim.scrollIntensity / 100;
	const vars = [
		'--tfv-scroll-y',
		'--tfv-scroll-scale',
		'--tfv-scroll-rotation',
		'--tfv-scroll-opacity',
	];
	const clean = () => {
		el.removeAttribute( 'data-tfv-scroll-effect' );
		vars.forEach( ( property ) => el.style.removeProperty( property ) );
	};
	clean();
	el.setAttribute( 'data-tfv-scroll-effect', anim.scrollEffect );
	const start = window.performance.now();
	const tick = ( now ) => {
		if ( ! el.isConnected ) {
			return;
		}
		const p = Math.min( 1, ( now - start ) / 1200 );
		const eased = p * p * ( 3 - 2 * p );
		let y = 0;
		let scale = 1;
		let rotation = 0;
		let opacity = 1;
		switch ( anim.scrollEffect ) {
			case 'custom':
				opacity = anim.scrollFrom.opacity + ( anim.scrollTo.opacity - anim.scrollFrom.opacity ) * eased;
				scale = anim.scrollFrom.scale + ( anim.scrollTo.scale - anim.scrollFrom.scale ) * eased;
				y = anim.scrollFrom.y + ( anim.scrollTo.y - anim.scrollFrom.y ) * eased;
				rotation = anim.scrollFrom.rotate + ( anim.scrollTo.rotate - anim.scrollFrom.rotate ) * eased;
				break;
			case 'zoom':
				scale = 1 - 0.14 * intensity * ( 1 - eased );
				break;
			case 'drift':
				y = 120 * intensity * ( 1 - 2 * eased );
				break;
			case 'rotate':
				rotation = 14 * intensity * ( 2 * eased - 1 );
				break;
			case 'fade':
				opacity = 1 - 0.8 * intensity * ( 1 - eased );
				break;
			case 'cinematic':
				y = 80 * intensity * ( 1 - 2 * eased );
				scale = 1 - 0.13 * intensity * ( 1 - eased );
				opacity = 1 - 0.5 * intensity * ( 1 - eased );
				break;
		}
		el.style.setProperty( '--tfv-scroll-y', `${ y.toFixed( 1 ) }px` );
		el.style.setProperty( '--tfv-scroll-scale', scale.toFixed( 4 ) );
		el.style.setProperty(
			'--tfv-scroll-rotation',
			`${ rotation.toFixed( 2 ) }deg`
		);
		el.style.setProperty( '--tfv-scroll-opacity', opacity.toFixed( 4 ) );
		if ( p < 1 ) {
			window.requestAnimationFrame( tick );
		} else {
			window.setTimeout( clean, 250 );
		}
	};
	window.requestAnimationFrame( tick );
}

const withAnimationPanel = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		if (
			! isSupported( props.name ) ||
			window.tfvStudio?.animationsEnabled === false
		) {
			return <BlockEdit { ...props } />;
		}
		const stored = props.attributes.tfvAnimation;
		const anim = { ...DEFAULTS, ...( stored || {} ) };
		const active = !! (
			anim.entrance ||
			anim.hover ||
			anim.loop ||
			anim.ticker ||
			anim.text ||
			anim.counter ||
			anim.magnetic ||
			anim.press ||
			anim.overlay ||
			anim.flip ||
			anim.stack ||
			anim.hscroll ||
			anim.imageTrail ||
			anim.drag ||
			anim.footerReveal ||
			anim.collapse ||
			anim.countdown ||
			anim.videoScrub ||
			anim.cursorLabel ||
			anim.parallax ||
			anim.scrollEffect
		);

		const update = ( patch ) => {
			const next = { ...anim, ...patch };
			const isEmpty =
				! next.entrance &&
				! next.hover &&
				! next.loop &&
				! next.ticker &&
				! next.text &&
				! next.counter &&
				! next.magnetic &&
				! next.press &&
				! next.overlay &&
				! next.flip &&
				! next.stack &&
				! next.hscroll &&
				! next.imageTrail &&
				! next.drag &&
				! next.footerReveal &&
				! next.collapse &&
				! next.countdown &&
				! next.videoScrub &&
				! next.cursorLabel &&
				! next.parallax &&
				! next.scrollEffect;
			props.setAttributes( { tfvAnimation: isEmpty ? undefined : next } );
		};

		return (
			<>
				<BlockEdit { ...props } />
				<InspectorControls>
					<PanelBody
						title={ __( 'Animation', 'tfv-dynamic-studio' ) }
						initialOpen={ false }
						className="tfv-animation-panel"
					>
						<SelectControl
							label={ __(
								'Entrance effect',
								'tfv-dynamic-studio'
							) }
							value={ anim.entrance }
							options={ [
								{
									label: __( 'None', 'tfv-dynamic-studio' ),
									value: '',
								},
								{
									label: __(
										'Fade in',
										'tfv-dynamic-studio'
									),
									value: 'fade',
								},
								{
									label: __(
										'Slide up',
										'tfv-dynamic-studio'
									),
									value: 'slide-up',
								},
								{
									label: __(
										'Slide in from right',
										'tfv-dynamic-studio'
									),
									value: 'slide-left',
								},
								{
									label: __(
										'Slide in from left',
										'tfv-dynamic-studio'
									),
									value: 'slide-right',
								},
								{
									label: __(
										'Scale in',
										'tfv-dynamic-studio'
									),
									value: 'scale',
								},
								{
									label: __( 'Reveal', 'tfv-dynamic-studio' ),
									value: 'reveal',
								},
								{
									label: __(
										'Slide down',
										'tfv-dynamic-studio'
									),
									value: 'slide-down',
								},
								{
									label: __(
										'Soft blur in',
										'tfv-dynamic-studio'
									),
									value: 'blur-in',
								},
								{
									label: __(
										'Wipe from left',
										'tfv-dynamic-studio'
									),
									value: 'wipe-left',
								},
								{
									label: __(
										'Wipe from right',
										'tfv-dynamic-studio'
									),
									value: 'wipe-right',
								},
								{
									label: __(
										'Zoom out',
										'tfv-dynamic-studio'
									),
									value: 'zoom-out',
								},
								{
									label: __(
										'3D flip up',
										'tfv-dynamic-studio'
									),
									value: 'flip-up',
								},
								{
									label: __(
										'Rotate in',
										'tfv-dynamic-studio'
									),
									value: 'rotate-in',
								},
								{
									label: __(
										'Soft bounce',
										'tfv-dynamic-studio'
									),
									value: 'bounce-soft',
								},
							] }
							onChange={ ( entrance ) => update( { entrance } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ anim.entrance && (
							<>
								<SelectControl
									label={ __(
										'Trigger',
										'tfv-dynamic-studio'
									) }
									value={ anim.trigger }
									options={ [
										{
											label: __(
												'When scrolled into view',
												'tfv-dynamic-studio'
											),
											value: 'scroll',
										},
										{
											label: __(
												'On page load',
												'tfv-dynamic-studio'
											),
											value: 'load',
										},
									] }
									onChange={ ( trigger ) =>
										update( { trigger } )
									}
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<RangeControl
									label={ __(
										'Duration (ms)',
										'tfv-dynamic-studio'
									) }
									value={ anim.duration }
									onChange={ ( duration ) =>
										update( { duration: duration || 700 } )
									}
									min={ 100 }
									max={ 3000 }
									step={ 50 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<RangeControl
									label={ __(
										'Delay (ms)',
										'tfv-dynamic-studio'
									) }
									value={ anim.delay }
									onChange={ ( delay ) =>
										update( { delay: delay || 0 } )
									}
									min={ 0 }
									max={ 3000 }
									step={ 50 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<SelectControl
									label={ __(
										'Easing',
										'tfv-dynamic-studio'
									) }
									value={ anim.easing }
									options={ [
										{
											label: __(
												'Smooth',
												'tfv-dynamic-studio'
											),
											value: 'smooth',
										},
										{
											label: __(
												'Gentle',
												'tfv-dynamic-studio'
											),
											value: 'gentle',
										},
										{
											label: __(
												'Expressive',
												'tfv-dynamic-studio'
											),
											value: 'expo',
										},
										{
											label: __(
												'Linear',
												'tfv-dynamic-studio'
											),
											value: 'linear',
										},
										{
											label: __( 'Spring (bouncy)', 'tfv-dynamic-studio' ),
											value: 'spring',
										},
										{
											label: __( 'Spring (soft)', 'tfv-dynamic-studio' ),
											value: 'soft-spring',
										},
									] }
									onChange={ ( easing ) =>
										update( { easing } )
									}
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>

								<RangeControl
									label={ __(
										'Entrance distance (px)',
										'tfv-dynamic-studio'
									) }
									value={ anim.distance }
									onChange={ ( distance ) =>
										update( { distance } )
									}
									min={ 0 }
									max={ 120 }
									step={ 4 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								{ anim.entrance === 'blur-in' && (
									<RangeControl
										label={ __(
											'Blur radius (px)',
											'tfv-dynamic-studio'
										) }
										value={ anim.blur }
										onChange={ ( blur ) =>
											update( { blur } )
										}
										min={ 0 }
										max={ 24 }
										step={ 2 }
										__nextHasNoMarginBottom
										__next40pxDefaultSize
									/>
								) }
								<RangeControl
									label={ __(
										'Stagger children (ms)',
										'tfv-dynamic-studio'
									) }
									help={ __(
										'Animates the items inside this block one after another (cards, columns, images). 0 animates the block as a whole.',
										'tfv-dynamic-studio'
									) }
									value={ anim.stagger }
									onChange={ ( stagger ) =>
										update( { stagger: stagger || 0 } )
									}
									min={ 0 }
									max={ 600 }
									step={ 20 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								{ anim.trigger === 'scroll' && (
									<ToggleControl
										label={ __(
											'Replay every time it enters the view',
											'tfv-dynamic-studio'
										) }
										checked={ anim.replay }
										onChange={ ( replay ) =>
											update( { replay } )
										}
										__nextHasNoMarginBottom
									/>
								) }
							</>
						) }
						<SelectControl
							label={ __( 'Hover effect', 'tfv-dynamic-studio' ) }
							value={ anim.hover }
							options={ [
								{
									label: __( 'None', 'tfv-dynamic-studio' ),
									value: '',
								},
								{
									label: __( 'Lift', 'tfv-dynamic-studio' ),
									value: 'lift',
								},
								{
									label: __( 'Scale', 'tfv-dynamic-studio' ),
									value: 'scale',
								},
								{
									label: __(
										'Image zoom',
										'tfv-dynamic-studio'
									),
									value: 'zoom',
								},
								{
									label: __(
										'Accent glow',
										'tfv-dynamic-studio'
									),
									value: 'glow',
								},
								{
									label: __(
										'Soft float',
										'tfv-dynamic-studio'
									),
									value: 'float',
								},
								{
									label: __(
										'Gentle tilt',
										'tfv-dynamic-studio'
									),
									value: 'tilt',
								},
								{
									label: __(
										'Brighten',
										'tfv-dynamic-studio'
									),
									value: 'brighten',
								},
								{
									label: __(
										'Color on hover',
										'tfv-dynamic-studio'
									),
									value: 'desaturate',
								},
								{
									label: __(
										'Accent outline',
										'tfv-dynamic-studio'
									),
									value: 'outline',
								},
								{
									label: __(
										'Image pan',
										'tfv-dynamic-studio'
									),
									value: 'image-pan',
								},
							] }
							onChange={ ( hover ) => update( { hover } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>

						{ anim.hover && (
							<>
								<RangeControl
									label={ __(
										'Hover duration (ms)',
										'tfv-dynamic-studio'
									) }
									value={ anim.hoverDuration }
									onChange={ ( hoverDuration ) =>
										update( { hoverDuration } )
									}
									min={ 100 }
									max={ 1500 }
									step={ 50 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<RangeControl
									label={ __(
										'Hover strength (%)',
										'tfv-dynamic-studio'
									) }
									value={ anim.hoverStrength }
									onChange={ ( hoverStrength ) =>
										update( { hoverStrength } )
									}
									min={ 0 }
									max={ 100 }
									step={ 5 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
							</>
						) }
						{ 'core/group' === props.name && (
							<>
								<ToggleControl
									label={ __( 'Scroll the blocks inside sideways', 'tfv-dynamic-studio' ) }
									help={ __(
										'While the visitor scrolls down, the blocks inside (e.g. tour cards) move from right to left. Without motion they become a swipeable row.',
										'tfv-dynamic-studio'
									) }
									checked={ anim.hscroll }
									onChange={ ( hscroll ) => update( { hscroll } ) }
									__nextHasNoMarginBottom
								/>
								{ anim.hscroll && (
									<RangeControl
										label={ __( 'Width of each block (px)', 'tfv-dynamic-studio' ) }
										value={ anim.hscrollItem }
										onChange={ ( hscrollItem ) => update( { hscrollItem } ) }
										min={ 200 }
										max={ 1200 }
										step={ 20 }
										__nextHasNoMarginBottom
										__next40pxDefaultSize
									/>
								) }
								<SelectControl
									label={ __( 'Collapse on tap', 'tfv-dynamic-studio' ) }
									help={ __(
										'A tap on the first block inside (e.g. the heading) shrinks the group to that block; another tap opens it again. In the editor everything stays visible.',
										'tfv-dynamic-studio'
									) }
									value={ anim.collapse }
									options={ [
										{ label: __( 'Off', 'tfv-dynamic-studio' ), value: '' },
										{ label: __( 'Starts open', 'tfv-dynamic-studio' ), value: 'open' },
										{ label: __( 'Starts closed', 'tfv-dynamic-studio' ), value: 'closed' },
									] }
									onChange={ ( collapse ) => update( { collapse } ) }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<ToggleControl
									label={ __( 'Reveal from behind (footer)', 'tfv-dynamic-studio' ) }
									help={ __(
										'Use on the last block of the page or the footer: it stays fixed while the content above slides up and uncovers it. If the block is taller than the screen it scrolls normally.',
										'tfv-dynamic-studio'
									) }
									checked={ anim.footerReveal }
									onChange={ ( footerReveal ) => update( { footerReveal } ) }
									__nextHasNoMarginBottom
								/>
								<ToggleControl
									label={ __( 'Image trail', 'tfv-dynamic-studio' ) }
									help={ __(
										'The images inside this group appear along the mouse path and fade out. Replace them like any image. On phones they show as normal images.',
										'tfv-dynamic-studio'
									) }
									checked={ anim.imageTrail }
									onChange={ ( imageTrail ) => update( { imageTrail } ) }
									__nextHasNoMarginBottom
								/>
								<ToggleControl
									label={ __( 'Stack the blocks inside on scroll', 'tfv-dynamic-studio' ) }
									help={ __(
										'Each block inside (e.g. a card) stays at the top while the next one slides over it and the earlier ones shrink slightly.',
										'tfv-dynamic-studio'
									) }
									checked={ anim.stack }
									onChange={ ( stack ) => update( { stack } ) }
									__nextHasNoMarginBottom
								/>
								{ anim.stack && (
									<>
										<RangeControl
											label={ __( 'Distance from the top (px)', 'tfv-dynamic-studio' ) }
											value={ anim.stackTop }
											onChange={ ( stackTop ) => update( { stackTop } ) }
											min={ 0 }
											max={ 400 }
											step={ 4 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Offset between cards (px)', 'tfv-dynamic-studio' ) }
											value={ anim.stackOffset }
											onChange={ ( stackOffset ) => update( { stackOffset } ) }
											min={ 0 }
											max={ 80 }
											step={ 2 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
									</>
								) }
							</>
						) }
						{ 'core/video' === props.name && (
							<ToggleControl
								label={ __( 'Play the video with the scroll', 'tfv-dynamic-studio' ) }
								help={ __(
									'The video moves forward and back as the visitor scrolls past it. Works best with short, muted clips.',
									'tfv-dynamic-studio'
								) }
								checked={ anim.videoScrub }
								onChange={ ( videoScrub ) => update( { videoScrub } ) }
								__nextHasNoMarginBottom
							/>
						) }
						<ToggleControl
							label={ __( 'Draggable', 'tfv-dynamic-studio' ) }
							help={ __(
								'Visitors can drag the block with the mouse; it springs back when released.',
								'tfv-dynamic-studio'
							) }
							checked={ anim.drag }
							onChange={ ( drag ) => update( { drag } ) }
							__nextHasNoMarginBottom
						/>
						<TextControl
							type="datetime-local"
							label={ __( 'Countdown to', 'tfv-dynamic-studio' ) }
							help={ __(
								'Date and time in the site time zone. The headings inside count down in this order: days, hours, minutes, seconds (use 2 to 4 headings; the paragraphs under them are your labels). Without headings the block shows e.g. “12 d 04:33:10”. Empty = off.',
								'tfv-dynamic-studio'
							) }
							value={ anim.countdown }
							onChange={ ( countdown ) => update( { countdown: ( countdown || '' ).slice( 0, 16 ) } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						<TextControl
							label={ __( 'Cursor label', 'tfv-dynamic-studio' ) }
							help={ __(
								'Short text that follows the mouse pointer while it is over this block, e.g. “Ansehen”. Empty = off.',
								'tfv-dynamic-studio'
							) }
							value={ anim.cursorLabel }
							maxLength={ 30 }
							onChange={ ( cursorLabel ) => update( { cursorLabel } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ 'core/group' === props.name && (
							<SelectControl
								label={ __( 'Flip card', 'tfv-dynamic-studio' ) }
								help={ __(
									'The first block inside is the front, the second the back. On the website the card turns over; in the editor both sides stay visible so you can edit them.',
									'tfv-dynamic-studio'
								) }
								value={ anim.flip }
								options={ [
									{ label: __( 'Off', 'tfv-dynamic-studio' ), value: '' },
									{ label: __( 'Turn on hover', 'tfv-dynamic-studio' ), value: 'hover' },
									{ label: __( 'Turn on click or tap', 'tfv-dynamic-studio' ), value: 'click' },
								] }
								onChange={ ( flip ) => update( { flip } ) }
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						) }
						{ 'core/group' === props.name && (
							<SelectControl
								label={ __( 'Open as pop-up', 'tfv-dynamic-studio' ) }
								help={ __(
									'On the website this group stays hidden until a button or link pointing to #anchor is clicked (set the anchor under Advanced → HTML anchor). In the editor it stays visible so you can edit it.',
									'tfv-dynamic-studio'
								) }
								value={ anim.overlay }
								options={ [
									{ label: __( 'No, show in the page', 'tfv-dynamic-studio' ), value: '' },
									{ label: __( 'Pop-up in the centre', 'tfv-dynamic-studio' ), value: 'center' },
									{ label: __( 'Panel from the side', 'tfv-dynamic-studio' ), value: 'drawer' },
								] }
								onChange={ ( overlay ) => update( { overlay } ) }
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						) }
						<SelectControl
							label={ __( 'Press effect', 'tfv-dynamic-studio' ) }
							value={ anim.press }
							options={ [
								{ label: __( 'None', 'tfv-dynamic-studio' ), value: '' },
								{ label: __( 'Shrink a little', 'tfv-dynamic-studio' ), value: 'shrink' },
								{ label: __( 'Push in', 'tfv-dynamic-studio' ), value: 'push' },
							] }
							onChange={ ( press ) => update( { press } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						<RangeControl
							label={ __( 'Magnetic (%)', 'tfv-dynamic-studio' ) }
							help={ __(
								'The block leans toward the mouse pointer, e.g. a button. 0 is off.',
								'tfv-dynamic-studio'
							) }
							value={ anim.magnetic }
							onChange={ ( magnetic ) => update( { magnetic } ) }
							min={ 0 }
							max={ 100 }
							step={ 5 }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						<ToggleControl
							label={ __( 'Count up numbers', 'tfv-dynamic-studio' ) }
							help={ __(
								'Numbers in this block count up from 0 when it comes into view, in the format you typed (1.250+, 4,8, 98 %).',
								'tfv-dynamic-studio'
							) }
							checked={ anim.counter }
							onChange={ ( counter ) => update( { counter } ) }
							__nextHasNoMarginBottom
						/>
						{ anim.counter && (
							<RangeControl
								label={ __( 'Counting time (ms)', 'tfv-dynamic-studio' ) }
								value={ anim.counterDuration }
								onChange={ ( counterDuration ) => update( { counterDuration } ) }
								min={ 300 }
								max={ 6000 }
								step={ 100 }
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						) }
						<SelectControl
							label={ __( 'Text effect', 'tfv-dynamic-studio' ) }
							help={ __(
								'The text appears word by word or letter by letter when it comes into view. Duration, delay and easing come from the entrance settings.',
								'tfv-dynamic-studio'
							) }
							value={ anim.text }
							options={ [
								{ label: __( 'None', 'tfv-dynamic-studio' ), value: '' },
								{ label: __( 'Word by word', 'tfv-dynamic-studio' ), value: 'words' },
								{ label: __( 'Line by line', 'tfv-dynamic-studio' ), value: 'lines' },
								{ label: __( 'Letter by letter', 'tfv-dynamic-studio' ), value: 'letters' },
								{ label: __( 'Typewriter', 'tfv-dynamic-studio' ), value: 'typewriter' },
								{ label: __( 'Words light up while scrolling', 'tfv-dynamic-studio' ), value: 'highlight' },
								{ label: __( 'Scramble (letters decode)', 'tfv-dynamic-studio' ), value: 'scramble' },
							] }
							onChange={ ( text ) => update( { text } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ anim.text && (
							<RangeControl
								label={ __( 'Time between words, lines or letters (ms)', 'tfv-dynamic-studio' ) }
								value={ anim.textStagger }
								onChange={ ( textStagger ) => update( { textStagger } ) }
								min={ 10 }
								max={ 300 }
								step={ 5 }
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						) }
						<SelectControl
							label={ __( 'Ticker', 'tfv-dynamic-studio' ) }
							help={ __(
								'The blocks inside scroll endlessly, like a logo or text band. Use it on a Row or Group.',
								'tfv-dynamic-studio'
							) }
							value={ anim.ticker }
							options={ [
								{ label: __( 'Off', 'tfv-dynamic-studio' ), value: '' },
								{ label: __( 'Scroll to the left', 'tfv-dynamic-studio' ), value: 'left' },
								{ label: __( 'Scroll to the right', 'tfv-dynamic-studio' ), value: 'right' },
							] }
							onChange={ ( ticker ) => update( { ticker } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ anim.ticker && (
							<>
								<RangeControl
									label={ __( 'Ticker speed (px per second)', 'tfv-dynamic-studio' ) }
									value={ anim.tickerSpeed }
									onChange={ ( tickerSpeed ) => update( { tickerSpeed } ) }
									min={ 10 }
									max={ 300 }
									step={ 5 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<ToggleControl
									label={ __( 'Pause on hover', 'tfv-dynamic-studio' ) }
									checked={ anim.tickerPause }
									onChange={ ( tickerPause ) => update( { tickerPause } ) }
									__nextHasNoMarginBottom
								/>
							</>
						) }
						<SelectControl
							label={ __( 'Loop effect', 'tfv-dynamic-studio' ) }
							help={ __(
								'Plays continuously. Visitors who prefer reduced motion see the block still.',
								'tfv-dynamic-studio'
							) }
							value={ anim.loop }
							options={ [
								{ label: __( 'None', 'tfv-dynamic-studio' ), value: '' },
								{ label: __( 'Float', 'tfv-dynamic-studio' ), value: 'float' },
								{ label: __( 'Pulse', 'tfv-dynamic-studio' ), value: 'pulse' },
								{ label: __( 'Spin', 'tfv-dynamic-studio' ), value: 'spin' },
								{ label: __( 'Wiggle', 'tfv-dynamic-studio' ), value: 'wiggle' },
								{ label: __( 'Bounce', 'tfv-dynamic-studio' ), value: 'bounce' },
							] }
							onChange={ ( loop ) => update( { loop } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ anim.loop && (
							<>
								<RangeControl
									label={ __( 'Loop duration (ms)', 'tfv-dynamic-studio' ) }
									value={ anim.loopDuration }
									onChange={ ( loopDuration ) => update( { loopDuration } ) }
									min={ 600 }
									max={ 12000 }
									step={ 100 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								{ 'spin' !== anim.loop && (
									<RangeControl
										label={ __( 'Loop strength (%)', 'tfv-dynamic-studio' ) }
										value={ anim.loopStrength }
										onChange={ ( loopStrength ) => update( { loopStrength } ) }
										min={ 0 }
										max={ 100 }
										step={ 5 }
										__nextHasNoMarginBottom
										__next40pxDefaultSize
									/>
								) }
							</>
						) }
						<RangeControl
							label={ __(
								'Parallax strength',
								'tfv-dynamic-studio'
							) }
							help={ __(
								'Subtle vertical drift while scrolling. Desktop only.',
								'tfv-dynamic-studio'
							) }
							value={ anim.parallax }
							onChange={ ( parallax ) =>
								update( { parallax: parallax || 0 } )
							}
							min={ 0 }
							max={ 40 }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						<SelectControl
							label={ __(
								'Scroll transform',
								'tfv-dynamic-studio'
							) }
							help={ __(
								'Continuous motion linked to scrolling, inspired by Framer. Applies while the block crosses the viewport.',
								'tfv-dynamic-studio'
							) }
							value={ anim.scrollEffect }
							options={ [
								{
									label: __( 'None', 'tfv-dynamic-studio' ),
									value: '',
								},
								{
									label: __(
										'Scroll zoom',
										'tfv-dynamic-studio'
									),
									value: 'zoom',
								},
								{
									label: __(
										'Vertical drift',
										'tfv-dynamic-studio'
									),
									value: 'drift',
								},
								{
									label: __(
										'Gentle rotation',
										'tfv-dynamic-studio'
									),
									value: 'rotate',
								},
								{
									label: __(
										'Opacity fade',
										'tfv-dynamic-studio'
									),
									value: 'fade',
								},
								{
									label: __(
										'Cinematic depth',
										'tfv-dynamic-studio'
									),
									value: 'cinematic',
								},
								{
									label: __( 'Custom values', 'tfv-dynamic-studio' ),
									value: 'custom',
								},
							] }
							onChange={ ( scrollEffect ) =>
								update( { scrollEffect } )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						{ anim.scrollEffect && (
							<>
								{ 'custom' === anim.scrollEffect && (
									<fieldset className="tfv-anim-scroll-values">
										<legend>{ __( 'At the start', 'tfv-dynamic-studio' ) }</legend>
										<RangeControl
											label={ __( 'Opacity', 'tfv-dynamic-studio' ) }
											value={ anim.scrollFrom.opacity }
											onChange={ ( v ) => update( { scrollFrom: { ...anim.scrollFrom, opacity: v } } ) }
											min={ 0 }
											max={ 1 }
											step={ 0.05 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Scale', 'tfv-dynamic-studio' ) }
											value={ anim.scrollFrom.scale }
											onChange={ ( v ) => update( { scrollFrom: { ...anim.scrollFrom, scale: v } } ) }
											min={ 0.5 }
											max={ 1.5 }
											step={ 0.01 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Move up/down (px)', 'tfv-dynamic-studio' ) }
											value={ anim.scrollFrom.y }
											onChange={ ( v ) => update( { scrollFrom: { ...anim.scrollFrom, y: v } } ) }
											min={ -400 }
											max={ 400 }
											step={ 5 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Rotate (deg)', 'tfv-dynamic-studio' ) }
											value={ anim.scrollFrom.rotate }
											onChange={ ( v ) => update( { scrollFrom: { ...anim.scrollFrom, rotate: v } } ) }
											min={ -180 }
											max={ 180 }
											step={ 1 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
									</fieldset>
								) }
								{ 'custom' === anim.scrollEffect && (
									<fieldset className="tfv-anim-scroll-values">
										<legend>{ __( 'At the end', 'tfv-dynamic-studio' ) }</legend>
										<RangeControl
											label={ __( 'Opacity', 'tfv-dynamic-studio' ) }
											value={ anim.scrollTo.opacity }
											onChange={ ( v ) => update( { scrollTo: { ...anim.scrollTo, opacity: v } } ) }
											min={ 0 }
											max={ 1 }
											step={ 0.05 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Scale', 'tfv-dynamic-studio' ) }
											value={ anim.scrollTo.scale }
											onChange={ ( v ) => update( { scrollTo: { ...anim.scrollTo, scale: v } } ) }
											min={ 0.5 }
											max={ 1.5 }
											step={ 0.01 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Move up/down (px)', 'tfv-dynamic-studio' ) }
											value={ anim.scrollTo.y }
											onChange={ ( v ) => update( { scrollTo: { ...anim.scrollTo, y: v } } ) }
											min={ -400 }
											max={ 400 }
											step={ 5 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
										<RangeControl
											label={ __( 'Rotate (deg)', 'tfv-dynamic-studio' ) }
											value={ anim.scrollTo.rotate }
											onChange={ ( v ) => update( { scrollTo: { ...anim.scrollTo, rotate: v } } ) }
											min={ -180 }
											max={ 180 }
											step={ 1 }
											__nextHasNoMarginBottom
											__next40pxDefaultSize
										/>
									</fieldset>
								) }
								<RangeControl
									label={ __(
										'Scroll intensity (%)',
										'tfv-dynamic-studio'
									) }
									value={ anim.scrollIntensity }
									onChange={ ( scrollIntensity ) =>
										update( { scrollIntensity } )
									}
									min={ 0 }
									max={ 100 }
									step={ 5 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<RangeControl
									label={ __(
										'Scroll start (%)',
										'tfv-dynamic-studio'
									) }
									help={ __(
										'0 = entering from the bottom; 100 = leaving at the top.',
										'tfv-dynamic-studio'
									) }
									value={ anim.scrollStart }
									onChange={ ( scrollStart ) =>
										update( {
											scrollStart,
											scrollEnd: Math.max(
												scrollStart + 10,
												anim.scrollEnd
											),
										} )
									}
									min={ 0 }
									max={ 90 }
									step={ 5 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
								<RangeControl
									label={ __(
										'Scroll end (%)',
										'tfv-dynamic-studio'
									) }
									value={ anim.scrollEnd }
									onChange={ ( scrollEnd ) =>
										update( {
											scrollEnd: Math.max(
												anim.scrollStart + 10,
												scrollEnd
											),
										} )
									}
									min={ Math.max(
										anim.scrollStart + 10,
										10
									) }
									max={ 100 }
									step={ 5 }
									__nextHasNoMarginBottom
									__next40pxDefaultSize
								/>
							</>
						) }
						{ active && (
							<ToggleControl
								label={ __(
									'Enable on mobile',
									'tfv-dynamic-studio'
								) }
								checked={ anim.mobile }
								onChange={ ( mobile ) => update( { mobile } ) }
								__nextHasNoMarginBottom
							/>
						) }
						<Flex justify="flex-start" gap={ 2 }>
							{ anim.entrance && (
								<Button
									variant="secondary"
									onClick={ () =>
										playPreview( props.clientId, anim )
									}
									__next40pxDefaultSize
								>
									{ __(
										'Play preview',
										'tfv-dynamic-studio'
									) }
								</Button>
							) }

							{ anim.hover && (
								<Button
									variant="secondary"
									onClick={ () =>
										playHoverPreview( props.clientId, anim )
									}
									__next40pxDefaultSize
								>
									{ __(
										'Preview hover',
										'tfv-dynamic-studio'
									) }
								</Button>
							) }
							{ anim.scrollEffect && (
								<Button
									variant="secondary"
									onClick={ () =>
										previewScrollTransform(
											props.clientId,
											anim
										)
									}
									__next40pxDefaultSize
								>
									{ __(
										'Preview scroll',
										'tfv-dynamic-studio'
									) }
								</Button>
							) }
							{ active && (
								<Button
									variant="tertiary"
									isDestructive
									onClick={ () =>
										props.setAttributes( {
											tfvAnimation: undefined,
										} )
									}
									__next40pxDefaultSize
								>
									{ __(
										'Remove animation',
										'tfv-dynamic-studio'
									) }
								</Button>
							) }
						</Flex>
						<p className="tfv-animation-panel__note">
							{ __(
								'Animations are skipped automatically for visitors who prefer reduced motion.',
								'tfv-dynamic-studio'
							) }
						</p>
					</PanelBody>
				</InspectorControls>
			</>
		);
	},
	'withTfvAnimationPanel'
);

addFilter(
	'editor.BlockEdit',
	'tfv-studio/animation-panel',
	withAnimationPanel
);
