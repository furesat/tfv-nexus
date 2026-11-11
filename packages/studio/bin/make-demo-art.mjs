/**
 * Generates the bundled demo illustrations (assets/demo/*.jpg).
 *
 * The artwork is original, procedurally drawn SVG in a vintage travel-poster
 * style, rendered to JPEG with Playwright/Chromium. Run: node bin/make-demo-art.mjs
 * (development only – the generated files are committed).
 */
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const W = 2000;
const H = 1334;
const out = resolve( dirname( fileURLToPath( import.meta.url ) ), '../assets/demo' );
mkdirSync( out, { recursive: true } );

// Deterministic pseudo-random numbers so the art is reproducible.
function rng( seed ) {
	let s = seed;
	return () => ( ( s = ( s * 16807 ) % 2147483647 ) - 1 ) / 2147483646;
}

function ridge( y, amp, seed, fill, { steps = 14, jag = 0.5, bottom = H } = {} ) {
	const r = rng( seed );
	let d = `M0,${ bottom } L0,${ y }`;
	let px = 0;
	let py = y;
	for ( let i = 1; i <= steps; i++ ) {
		const x = ( W / steps ) * i;
		const ny = y + ( r() - 0.5 ) * 2 * amp;
		const cx = px + ( x - px ) / 2;
		d += jag > 0.8 ? ` L${ x },${ ny }` : ` Q${ cx },${ py + ( r() - 0.5 ) * amp * jag } ${ x },${ ny }`;
		px = x;
		py = ny;
	}
	return `<path d="${ d } L${ W },${ bottom } Z" fill="${ fill }"/>`;
}

function sky( top, mid, bottom ) {
	return `<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${ top }"/><stop offset=".55" stop-color="${ mid }"/><stop offset="1" stop-color="${ bottom }"/></linearGradient></defs><rect width="${ W }" height="${ H }" fill="url(#sky)"/>`;
}

function sun( x, y, r, color, halo = 0.25 ) {
	return `<circle cx="${ x }" cy="${ y }" r="${ r * 2.6 }" fill="${ color }" opacity="${ halo * 0.5 }"/><circle cx="${ x }" cy="${ y }" r="${ r * 1.7 }" fill="${ color }" opacity="${ halo }"/><circle cx="${ x }" cy="${ y }" r="${ r }" fill="${ color }"/>`;
}

function sea( y, color, light, seed, bottom = H ) {
	const r = rng( seed );
	let lines = '';
	for ( let i = 0; i < 46; i++ ) {
		const ly = y + 14 + r() * ( bottom - y - 20 );
		const depth = ( ly - y ) / ( bottom - y );
		const len = 40 + r() * 260 * ( 0.3 + depth );
		const lx = r() * W;
		lines += `<rect x="${ lx }" y="${ ly }" width="${ len }" height="${ 2 + depth * 5 }" rx="3" fill="${ light }" opacity="${ 0.18 + r() * 0.3 }"/>`;
	}
	return `<rect x="0" y="${ y }" width="${ W }" height="${ bottom - y }" fill="${ color }"/>${ lines }`;
}

function cypress( x, y, h, color ) {
	const w = h * 0.16;
	return `<path d="M${ x },${ y } C${ x - w },${ y - h * 0.3 } ${ x - w * 0.8 },${ y - h * 0.8 } ${ x },${ y - h } C${ x + w * 0.8 },${ y - h * 0.8 } ${ x + w },${ y - h * 0.3 } ${ x },${ y } Z" fill="${ color }"/>`;
}

function pine( x, y, h, color ) {
	const w = h * 0.55;
	return `<rect x="${ x - h * 0.025 }" y="${ y - h * 0.5 }" width="${ h * 0.05 }" height="${ h * 0.5 }" fill="${ color }"/><ellipse cx="${ x }" cy="${ y - h * 0.62 }" rx="${ w / 2 }" ry="${ h * 0.2 }" fill="${ color }"/><ellipse cx="${ x - w * 0.22 }" cy="${ y - h * 0.5 }" rx="${ w * 0.28 }" ry="${ h * 0.12 }" fill="${ color }"/><ellipse cx="${ x + w * 0.25 }" cy="${ y - h * 0.52 }" rx="${ w * 0.26 }" ry="${ h * 0.11 }" fill="${ color }"/>`;
}

function car( x, y, s, body, dark, light, flip = false ) {
	const t = `translate(${ x },${ y }) scale(${ flip ? -s : s },${ s })`;
	return `<g transform="${ t }">
	<ellipse cx="205" cy="96" rx="215" ry="9" fill="#000" opacity=".22"/>
	<path d="M4,70 C2,52 22,42 70,38 L150,34 C168,33 178,30 188,22 L212,6 C216,3 222,3 226,6 L250,30 L318,34 C366,37 398,48 404,66 L406,80 C406,86 402,88 396,88 L12,88 C6,88 4,84 4,78 Z" fill="${ body }"/>
	<path d="M190,24 L214,8 L240,30 L196,31 Z" fill="${ light }" opacity=".55"/>
	<path d="M250,30 C268,24 300,26 318,34 Z" fill="${ dark }"/>
	<path d="M10,66 L400,66" stroke="${ light }" stroke-width="2.5" opacity=".5"/>
	<rect x="388" y="60" width="20" height="9" rx="4" fill="${ light }"/>
	<rect x="0" y="62" width="14" height="8" rx="4" fill="#b3261e"/>
	<circle cx="92" cy="84" r="33" fill="${ dark }"/><circle cx="92" cy="84" r="19" fill="${ light }"/><circle cx="92" cy="84" r="6" fill="${ dark }"/>
	<circle cx="318" cy="84" r="33" fill="${ dark }"/><circle cx="318" cy="84" r="19" fill="${ light }"/><circle cx="318" cy="84" r="6" fill="${ dark }"/>
	</g>`;
}

function town( x, y, seed, wall, roof, shade, count = 16, unit = 46 ) {
	const r = rng( seed );
	let g = '';
	let cx = x;
	for ( let i = 0; i < count; i++ ) {
		const w = unit * ( 0.8 + r() * 0.9 );
		const h = unit * ( 0.9 + r() * 1.6 );
		g += `<rect x="${ cx }" y="${ y - h }" width="${ w }" height="${ h }" fill="${ r() > 0.5 ? wall : shade }"/>`;
		g += `<path d="M${ cx - 4 },${ y - h } L${ cx + w / 2 },${ y - h - unit * 0.42 } L${ cx + w + 4 },${ y - h } Z" fill="${ roof }"/>`;
		for ( let k = 0; k < 2; k++ ) {
			g += `<rect x="${ cx + w * ( 0.22 + k * 0.4 ) }" y="${ y - h * 0.62 }" width="${ w * 0.14 }" height="${ h * 0.2 }" fill="${ roof }" opacity=".55"/>`;
		}
		cx += w - 2;
	}
	return { svg: g, end: cx };
}

function frame( inner ) {
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${ W } ${ H }" width="${ W }" height="${ H }">
	<defs>
		<filter id="grain" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" seed="7"/><feColorMatrix values="0 0 0 0 .5  0 0 0 0 .5  0 0 0 0 .5  0 0 0 .5 0"/></filter>
		<radialGradient id="vig" cx=".5" cy=".45" r=".8"><stop offset=".55" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".32"/></radialGradient>
	</defs>
	${ inner }
	<rect width="${ W }" height="${ H }" fill="url(#vig)"/>
	<rect width="${ W }" height="${ H }" filter="url(#grain)" opacity=".2" style="mix-blend-mode:overlay"/>
	</svg>`;
}

const scenes = {
	'adria-kuestenstrasse': () => {
		const road = `<path d="M-40,${ H } C300,1120 700,1090 1020,1010 C1300,940 1500,900 1700,820 C1820,770 1900,700 2040,690 L2040,760 C1900,790 1820,850 1660,930 C1420,1040 1200,1120 1040,1334 Z" fill="#3a3531"/>
			<path d="M330,1250 C640,1150 900,1100 1180,1010 C1420,930 1640,880 1960,730" fill="none" stroke="#efe3c8" stroke-width="7" stroke-dasharray="54 46" opacity=".8"/>`;
		return sky( '#f3c98b', '#f6dcae', '#fbeed3' ) + sun( 1480, 330, 92, '#fff3d6' ) +
			ridge( 560, 60, 11, '#c9a98a', { steps: 9 } ) + ridge( 640, 46, 23, '#a98772', { steps: 11 } ) +
			sea( 700, '#2f7f8f', '#bfe6e2', 5, 1000 ) +
			`<path d="M0,760 C240,720 420,760 620,840 C820,920 1000,900 1160,960 L1160,${ H } L0,${ H } Z" fill="#6f7f4f"/>` +
			`<path d="M900,${ H } C1100,1080 1500,900 2000,640 L2000,${ H } Z" fill="#8a7a54"/>` +
			`<path d="M1300,${ H } C1500,1100 1760,930 2000,800 L2000,${ H } Z" fill="#5d6b44"/>` +
			road +
			[ 120, 210, 330, 470 ].map( ( x, i ) => cypress( x, 900 + i * 22, 250 - i * 14, '#243b2e' ) ).join( '' ) +
			pine( 1760, 760, 300, '#243b2e' ) + pine( 1900, 800, 240, '#1c3026' ) +
			car( 760, 1010, 1.25, '#8a2331', '#1c1a18', '#efe3c8' );
	},
	'altstadt-hafen': () => {
		const t1 = town( 180, 760, 3, '#f1dfc0', '#b4532f', '#e2c9a0', 22, 58 );
		const t2 = town( 80, 650, 9, '#ead3ae', '#a44a2a', '#d9bd92', 20, 44 );
		const tower = `<rect x="1090" y="330" width="74" height="330" fill="#ead3ae"/><rect x="1080" y="410" width="94" height="14" fill="#d9bd92"/><path d="M1078,330 L1127,210 L1176,330 Z" fill="#a44a2a"/><rect x="1114" y="350" width="26" height="46" rx="13" fill="#7c3a22"/>`;
		const boats = [ 300, 760, 1380 ].map( ( x, i ) => `<path d="M${ x },${ 930 + i * 40 } l190,0 l-30,34 l-130,0 Z" fill="${ [ '#f4efe4', '#8a2331', '#1e3a2b' ][ i ] }"/><rect x="${ x + 92 }" y="${ 810 + i * 40 }" width="5" height="120" fill="#3a3531"/><path d="M${ x + 97 },${ 815 + i * 40 } l70,100 l-70,0 Z" fill="#f4efe4" opacity=".9"/>` ).join( '' );
		return sky( '#8fc3d6', '#cfe6e6', '#f6ead0' ) + sun( 420, 250, 70, '#fff6df', 0.2 ) +
			ridge( 520, 70, 31, '#9db4a6', { steps: 8 } ) + t2.svg + tower + t1.svg +
			`<rect x="0" y="756" width="${ W }" height="26" fill="#cdb48a"/>` +
			sea( 782, '#2b6f86', '#cfeef0', 8 ) + boats;
	},
	inselbucht: () => {
		const isle = ( x, y, w, h, c ) => `<path d="M${ x },${ y } C${ x + w * 0.2 },${ y - h } ${ x + w * 0.75 },${ y - h * 0.9 } ${ x + w },${ y } Z" fill="${ c }"/>`;
		return sky( '#6fb6cf', '#bfe3e6', '#f3ecd2' ) + sun( 1560, 260, 80, '#fffbe8', 0.22 ) +
			isle( 200, 560, 700, 120, '#8fae9a' ) + isle( 1050, 560, 800, 150, '#7fa28f' ) +
			sea( 560, '#1f8a9a', '#d6f3ef', 4 ) +
			isle( -100, 760, 760, 190, '#56784f' ) + isle( 1300, 820, 900, 240, '#4c6c47' ) +
			`<path d="M0,1020 C300,940 700,1010 980,1120 C1200,1200 1500,1160 2000,1050 L2000,${ H } L0,${ H } Z" fill="#ead7ae"/>` +
			`<path d="M0,1120 C400,1040 900,1180 2000,1140 L2000,${ H } L0,${ H } Z" fill="#dcc391"/>` +
			`<path d="M820,720 l150,0 l-22,28 l-106,0 Z" fill="#f4efe4"/><rect x="892" y="610" width="4" height="110" fill="#3a3531"/><path d="M896,614 l60,96 l-60,0 Z" fill="#f4efe4"/>` +
			pine( 160, 1080, 420, '#22382b' ) + pine( 360, 1130, 330, '#1b2e23' ) + pine( 1800, 1110, 380, '#22382b' );
	},
	weinberge: () => {
		let rows = '';
		for ( let i = 0; i < 16; i++ ) {
			const y = 860 + i * 32;
			rows += `<path d="M-20,${ y } C500,${ y - 120 + i * 6 } 1300,${ y - 60 + i * 4 } 2020,${ y - 150 + i * 9 }" fill="none" stroke="${ i % 2 ? '#3f6138' : '#57793f' }" stroke-width="${ 14 + i * 1.6 }"/>`;
		}
		const house = `<rect x="1320" y="560" width="210" height="110" fill="#f1dfc0"/><path d="M1300,560 L1425,480 L1550,560 Z" fill="#a44a2a"/><rect x="1350" y="600" width="34" height="46" fill="#7c3a22"/><rect x="1450" y="596" width="34" height="34" fill="#7c3a22"/>`;
		return sky( '#f0b77a', '#f6d9a8', '#fbefd6' ) + sun( 560, 360, 96, '#fff1cf' ) +
			ridge( 560, 70, 41, '#b99a86', { steps: 8 } ) + ridge( 650, 60, 17, '#8f9a6c', { steps: 9 } ) +
			house + cypress( 1270, 672, 220, '#243b2e' ) + cypress( 1590, 676, 250, '#243b2e' ) + cypress( 1650, 680, 190, '#1c3026' ) +
			ridge( 700, 40, 53, '#7c8f4c', { steps: 7 } ) + `<rect x="0" y="760" width="${ W }" height="${ H - 760 }" fill="#6b8443"/>` + rows;
	},
	bergpass: () => {
		const road = `<path d="M900,${ H } C1000,1160 1500,1150 1560,1050 C1620,950 900,960 880,880 C860,800 1400,800 1420,740 C1436,694 1180,690 1160,660" fill="none" stroke="#efe6d4" stroke-width="44" stroke-linecap="round"/><path d="M900,${ H } C1000,1160 1500,1150 1560,1050 C1620,950 900,960 880,880 C860,800 1400,800 1420,740 C1436,694 1180,690 1160,660" fill="none" stroke="#3a3531" stroke-width="34" stroke-linecap="round"/>`;
		return sky( '#7fa9c4', '#c6dde2', '#f1e7d0' ) + sun( 1600, 240, 70, '#fffbe8', 0.2 ) +
			ridge( 430, 150, 61, '#b9c4c8', { steps: 10, jag: 0.9 } ) + ridge( 560, 130, 67, '#93a3a3', { steps: 9, jag: 0.9 } ) +
			ridge( 700, 90, 71, '#6f8468', { steps: 8 } ) + ridge( 820, 70, 73, '#56704d', { steps: 7 } ) +
			`<rect x="0" y="900" width="${ W }" height="${ H - 900 }" fill="#4a6443"/>` + road +
			[ 180, 320, 520, 1760, 1880 ].map( ( x, i ) => cypress( x, 1140 + ( i % 3 ) * 40, 300 - i * 20, '#1f3327' ) ).join( '' ) +
			car( 1180, 1108, 0.62, '#1e3a2b', '#141312', '#efe3c8' );
	},
	wasserfaelle: () => {
		const fall = ( x, y, w, h ) => `<rect x="${ x }" y="${ y }" width="${ w }" height="${ h }" fill="#e9f6f2" opacity=".92"/><rect x="${ x + w * 0.2 }" y="${ y }" width="${ w * 0.12 }" height="${ h }" fill="#bfe3df"/><rect x="${ x + w * 0.62 }" y="${ y }" width="${ w * 0.1 }" height="${ h }" fill="#bfe3df"/><ellipse cx="${ x + w / 2 }" cy="${ y + h }" rx="${ w * 0.9 }" ry="22" fill="#f4fbf8" opacity=".8"/>`;
		return sky( '#9fcbd0', '#d4e9df', '#eef0d6' ) +
			ridge( 420, 90, 81, '#7fa08a', { steps: 9 } ) + ridge( 520, 70, 83, '#5f8669', { steps: 8 } ) +
			`<rect x="0" y="560" width="${ W }" height="140" fill="#2fa3a0"/>` + `<rect x="0" y="690" width="${ W }" height="150" fill="#77705f"/>` +
			fall( 300, 690, 120, 150 ) + fall( 760, 690, 200, 150 ) + fall( 1280, 690, 90, 150 ) + fall( 1560, 690, 160, 150 ) +
			sea( 840, '#1f9a96', '#d6f6ee', 12, 1080 ) + `<rect x="0" y="1080" width="${ W }" height="90" fill="#6a6455"/>` +
			fall( 520, 1080, 260, 90 ) + fall( 1200, 1080, 180, 90 ) +
			sea( 1170, '#178a88', '#d6f6ee', 14 ) +
			pine( 120, 720, 380, '#1f3a2b' ) + pine( 1880, 730, 420, '#1f3a2b' ) + pine( 1050, 620, 220, '#2a4a36' );
	},
	sonnenuntergang: () => {
		let glow = '';
		for ( let i = 0; i < 26; i++ ) {
			const y = 760 + i * 22;
			const w = 60 + i * 26;
			glow += `<rect x="${ 1000 - w / 2 }" y="${ y }" width="${ w }" height="7" rx="4" fill="#ffd9a0" opacity="${ 0.8 - i * 0.022 }"/>`;
		}
		return sky( '#3b2f52', '#c8695a', '#f6c27a' ) + sun( 1000, 690, 120, '#ffe3ad', 0.3 ) +
			ridge( 700, 30, 91, '#5a3a55', { steps: 7 } ) +
			sea( 750, '#3d3458', '#f0b98a', 21 ) + glow +
			`<path d="M0,1010 C300,960 620,1040 820,1140 C940,1200 900,1280 860,${ H } L0,${ H } Z" fill="#1c1626"/>` +
			`<path d="M1340,${ H } C1420,1180 1700,1100 2000,1060 L2000,${ H } Z" fill="#1c1626"/>` +
			pine( 220, 1040, 420, '#120f1a' ) + cypress( 520, 1070, 300, '#120f1a' ) + cypress( 610, 1090, 240, '#120f1a' ) + pine( 1800, 1090, 360, '#120f1a' );
	},
	'oldtimer-cabrio': () => {
		return `<rect width="${ W }" height="${ H }" fill="#e8dfcc"/>` +
			`<circle cx="1000" cy="560" r="430" fill="#d9a441" opacity=".85"/>` +
			`<path d="M0,900 C400,860 900,880 2000,840 L2000,${ H } L0,${ H } Z" fill="#1e3a2b"/>` +
			`<rect x="0" y="1010" width="${ W }" height="10" fill="#e8dfcc" opacity=".5"/>` +
			cypress( 300, 900, 420, '#1e3a2b' ) + cypress( 420, 905, 320, '#274a37' ) + cypress( 1700, 880, 380, '#1e3a2b' ) +
			car( 420, 760, 2.85, '#8a2331', '#1b1a17', '#e8dfcc' );
	},
	'alpen-chalet': () => {
		const chalet = `<rect x="1120" y="760" width="420" height="200" fill="#6b4a33"/><rect x="1120" y="880" width="420" height="80" fill="#e9dfcc"/><path d="M1070,770 L1330,620 L1590,770 Z" fill="#3b2a20"/><rect x="1180" y="800" width="60" height="56" fill="#f4d58a"/><rect x="1300" y="800" width="60" height="56" fill="#f4d58a"/><rect x="1420" y="800" width="60" height="56" fill="#f4d58a"/><rect x="1290" y="890" width="70" height="70" fill="#3b2a20"/><rect x="1150" y="866" width="360" height="10" fill="#3b2a20"/>`;
		const snow = ( x, y, w ) => `<path d="M${ x },${ y } l${ w / 2 },${ -w * 0.5 } l${ w / 2 },${ w * 0.5 } l${ -w * 0.2 },${ -w * 0.08 } l${ -w * 0.12 },${ w * 0.12 } l${ -w * 0.16 },${ -w * 0.14 } l${ -w * 0.18 },${ w * 0.14 } Z" fill="#f6f4ee"/>`;
		return sky( '#5f86a8', '#b9cfd8', '#f0e3cf' ) + sun( 520, 300, 70, '#fff6df', 0.2 ) +
			`<path d="M-50,760 L380,250 L640,560 L900,180 L1260,640 L1500,360 L2050,800 Z" fill="#8ea0ad"/>` +
			snow( 250, 400, 260 ) + snow( 760, 350, 280 ) + snow( 1390, 490, 220 ) +
			ridge( 720, 70, 101, '#5f7f63', { steps: 8 } ) + ridge( 860, 50, 103, '#4a6a4e', { steps: 7 } ) +
			`<rect x="0" y="950" width="${ W }" height="${ H - 950 }" fill="#3f5c43"/>` + chalet +
			[ 160, 300, 470, 640, 860, 1680, 1820, 1930 ].map( ( x, i ) => `<path d="M${ x },${ 1000 + ( i % 3 ) * 30 } l-70,0 l70,-${ 300 - ( i % 4 ) * 30 } l70,${ 300 - ( i % 4 ) * 30 } Z" fill="${ i % 2 ? '#1f3a2b' : '#2a4a36' }"/>` ).join( '' ) +
			`<path d="M0,1180 C500,1120 1300,1200 2000,1140 L2000,${ H } L0,${ H } Z" fill="#35503a"/>`;
	},
};

const browser = await chromium.launch( {
	// Set PW_CHROMIUM to a Chromium binary when the bundled Playwright browser is not installed.
	executablePath: process.env.PW_CHROMIUM || undefined,
} );
const page = await browser.newPage( { viewport: { width: W, height: H }, deviceScaleFactor: 1 } );
for ( const [ name, build ] of Object.entries( scenes ) ) {
	await page.setContent( `<style>html,body{margin:0;background:#000}svg{display:block}</style>${ frame( build() ) }` );
	await page.screenshot( { path: resolve( out, `${ name }.jpg` ), type: 'jpeg', quality: 78 } );
	console.log( 'rendered', name );
}
await browser.close();
