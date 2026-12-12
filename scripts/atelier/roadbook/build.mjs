import { readFileSync, writeFileSync, mkdirSync } from 'node:fs'
import { execFileSync } from 'node:child_process'
import { fileURLToPath } from 'node:url'
import { join } from 'node:path'
import { briefs, concepts } from '../lab/briefs.mjs'
import { compose } from '../compose.mjs'
import { direct } from '../direct.mjs'

const read = (name) => readFileSync(new URL(name, import.meta.url), 'utf8')
const dna = {
  ...briefs.find((x) => x.id === 'automotive'),
  proof: 'From the Julian Alps to the Adriatic. Three days of switchbacks, long lunches and a final run beside the water.',
}
const reference = concepts(dna, 1)[1]
const revised = compose({
  regions: reference.document.content,
  plans: {
    base: ['t t i i i', 'b b i i i', 'a a i i i'],
    tablet: ['t t', 'i i', 'b a'],
    mobile: ['t', 'i', 'b', 'a'],
  },
  surface: {
    base: { padding: '5vw 4vw', gap: '2vw 4vw', 'align-items': 'start' },
    tablet: { gap: '24px', 'align-items': 'center' },
    mobile: { padding: '32px 5vw', gap: '22px' },
  },
  styles: {
    t: {
      base: {
        'font-family': 'Display, sans-serif',
        'font-weight': '700',
        'font-size': 'clamp(64px, 7.55vw, 145px)',
        'letter-spacing': '-0.073em',
        'line-height': '0.91',
        'font-style': 'italic',
        'text-transform': 'uppercase',
      },
      tablet: { 'font-size': '9vw' },
      mobile: { 'font-size': '14.4vw' },
    },
    b: { base: { 'font-size': 'clamp(18px, 1.5vw, 26px)', 'max-width': '31ch', 'line-height': '1.4' } },
    i: {
      base: { 'align-self': 'stretch', 'min-height': '390px', 'border-bottom': '10px solid #ba331a' },
      tablet: { height: '48vw', 'min-height': '280px' },
      mobile: { height: '55vw', 'min-height': '180px', 'border-bottom': '5px solid #ba331a' },
    },
    a: {
      base: { 'align-self': 'start' },
      tablet: { 'align-self': 'center', 'justify-self': 'end' },
      mobile: { 'justify-self': 'start' },
    },
  },
})
const proposal = {
  signature: 'Rally number and chequered flag',
  story: 'A poster folds into a pocket roadbook',
  interaction: 'Read the route, open stops, tick off packing',
  document: revised,
}
const root = process.argv[2]
mkdirSync(root, { recursive: true })
for (const [arm, direction] of [
  ['reference', reference],
  ['proposal', proposal],
]) {
  const next = arm === 'proposal'
  const paper = next ? '#f8f2e5' : dna.paper,
    ink = next ? '#201e1a' : dna.ink,
    accent = next ? '#b82f16' : dna.accent
  const doc = direct({ dna: { ...dna, paper, ink, accent }, choices: [direction] }).directions[0].document
  const raw = execFileSync('php', [fileURLToPath(new URL('compile.php', import.meta.url))], {
    env: { ...process.env, WP_ROOT: next ? process.env.WP_ROOT : process.env.TFV_REFERENCE_ROOT },
    input: JSON.stringify(doc),
    encoding: 'utf8',
    timeout: 30000,
  })
  if (raw.includes('/Users/') || raw.includes('localhost:') || raw.includes('127.0.0.1'))
    throw Error('Local URL in export')
  const { pages, css, alts } = JSON.parse(raw)
  const theme = '/wordpress/wp-content/themes/roadbook'
  const steps = ['', '/templates', '/parts'].map((s) => ({ step: 'mkdir', path: theme + s }))
  const file = (name, data) => steps.push({ step: 'writeFile', path: theme + '/' + name, data })
  const asset = (name, path) =>
    file(name, {
      resource: 'url',
      url:
        'https://raw.githubusercontent.com/furesat/tfv-nexus/067587e7ab3cfaf40281a5da4c1bf157f4dc81d3/packages/studio/assets/' +
        path,
    })
  for (const slug of Object.keys(alts)) asset(slug + '.jpg', 'demo/' + slug + '.jpg')
  asset('display.woff2', 'fonts/space-grotesk-latin-wght-normal.woff2')
  asset('body.woff2', 'fonts/dm-sans-latin-wght-normal.woff2')
  file('content.json', JSON.stringify({ pages, alts }))
  file(
    'theme.json',
    JSON.stringify({
      version: 3,
      settings: {
        layout: { contentSize: '100%', wideSize: '100%' },
        color: {
          palette: [
            { name: 'Paper', slug: 'paper', color: paper },
            { name: 'Ink', slug: 'ink', color: ink },
            { name: 'Accent', slug: 'accent', color: accent },
          ],
        },
      },
      styles: { spacing: { blockGap: '0px' } },
    }),
  )
  file(
    'style.css',
    read('style.css') +
      '\n:root{--ink:' +
      ink +
      ';--accent:' +
      accent +
      ';--paper:' +
      paper +
      '}\n' +
      css +
      '\n' +
      (next ? read('poster.css') : ''),
  )
  file('checklist.js', read('checklist.js'))
  file(
    'functions.php',
    `<?php
add_action('wp_enqueue_scripts',static function(){
 wp_enqueue_style('roadbook',get_stylesheet_uri(),[],null);
 wp_enqueue_script('packing',get_stylesheet_directory_uri().'/checklist.js',[],null,true);
},30);
`,
  )
  file('parts/header.html', '<!-- wp:site-title {"level":0} /-->')
  file(
    'parts/footer.html',
    '<!-- wp:paragraph --><p>Corsa 68</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Alps to Adriatic</p><!-- /wp:paragraph -->',
  )
  const template =
    '<!-- wp:template-part {"slug":"header","tagName":"header"} /--><!-- wp:group {"tagName":"main","layout":{"type":"default"}} --><main class="wp-block-group"><!-- wp:post-content {"layout":{"type":"default"}} /--></main><!-- /wp:group --><!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->'
  file('templates/index.html', template)
  file('templates/page.html', template)
  steps.push(
    { step: 'activateTheme', themeFolderName: 'roadbook' },
    { step: 'runPHP', code: read('install.php') },
  )
  writeFileSync(
    join(root, arm + '.json'),
    JSON.stringify({ landingPage: '/', login: false, steps }, null, 2) + '\n',
  )
}
