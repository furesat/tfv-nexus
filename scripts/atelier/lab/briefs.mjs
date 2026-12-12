import { compose, displayScale } from '../compose.mjs'

// Synthetic briefs. The illustrations and fonts belong to the existing demo library.
// Layouts are art-directed inputs for comparison, never shipped as industry defaults.
export const briefs = [
  [
    'hospitality',
    'Haus Fenn',
    'Couples seeking a quiet break',
    'stillness',
    'Check the rooms',
    'Eight rooms above the tree line. Breakfast arrives at your door in a basket of warm bread and butter.',
    'Wake with the ridge.',
    'alpen-chalet',
    'Chalet among firs below snowy peaks',
    'cormorant-garamond',
    '#f6f1e4',
    '#203832',
    '#744222',
    't t i i|b b i i|a a i i',
    'i i i i i i|t t t b b a',
    'i i|t t|b a',
    'i|t|b|a',
    'wide horizon and quiet lower register',
  ],
  [
    'automotive',
    'Corsa 68',
    'Vintage road tour drivers',
    'momentum',
    'See the route',
    'From the pass to the coast. Three days of switchbacks, long lunches and a final run beside the water.',
    'Take the long way.',
    'oldtimer-cabrio',
    'Red roadster against an ochre sun',
    'space-grotesk',
    '#211e1a',
    '#fff3d4',
    '#ffad7c',
    'i i t t|i i b b|i i a a',
    't t t t t|b b i i i|a a i i i',
    't t|i i|b a',
    't|i|b|a',
    'slanted type over a racing stripe',
  ],
  [
    'architecture',
    'Mauer Büro',
    'Private clients comparing studios',
    'precision',
    'View project notes',
    'A courtyard shelters the winter garden. A narrow stair draws afternoon light down to the workshop.',
    'A house in section',
    'altstadt-hafen',
    'Harbour houses and a bell tower',
    'manrope',
    '#eeeae2',
    '#202521',
    '#4b5348',
    't t t|i i b|i i a',
    't t . i i i|. b b i i i|. a a i i i',
    't t|i i|b a',
    't|b|i|a',
    'offset plan around a void',
  ],
  [
    'editorial',
    'Soundings',
    'Readers of slow travel essays',
    'curiosity',
    'Read the essay',
    'At first light only the gulls answer. By seven, sails begin to write a second coastline across the bay.',
    'The other shore',
    'inselbucht',
    'White sails crossing a turquoise inlet',
    'newsreader',
    '#fffbef',
    '#1a283b',
    '#7b3b26',
    't t i|b b i|a a i',
    't t t t|i i b b|. . a a',
    't t|i b|i a',
    'i|t|b|a',
    'italic masthead followed by an illustrated lead',
  ],
  [
    'commerce',
    'Field Press',
    'Print collectors choosing a size',
    'tactility',
    'Compare sizes',
    'Mountain Pass, a numbered print on uncoated stock. Available in two sizes, supplied unframed.',
    'Mountain Pass',
    'bergpass',
    'A road winding along a green slope',
    'jost',
    '#e8e4d4',
    '#243326',
    '#534921',
    't t|i i|b a',
    'i i i t t|i i i b b|i i i a a',
    'i i|t t|b a',
    'i|t|a|b',
    'mounted print with purchase information alongside',
  ],
  [
    'corporate',
    'Terra Union',
    'Wine growers reviewing a cooperative',
    'trust',
    'Explore membership',
    'Our growers share a cellar, a harvest calendar and a vote on how the next vintage is made.',
    'A shared harvest',
    'weinberge',
    'A farmhouse surrounded by vines',
    'fraunces',
    '#122f2a',
    '#fbf3d9',
    '#c7daa2',
    'i t|i b|i a',
    'b b t t t|i i i a a',
    't t|b b|i a',
    't|b|a|i',
    'statement beside the cooperative charter',
  ],
  [
    'art',
    'Phase Room',
    'Visitors exploring a digital exhibition',
    'disorientation',
    'Enter the work',
    'A sequence of stills tracks the last minutes before dark. Follow the pier until the horizon disappears.',
    'Afterimage',
    'sonnenuntergang',
    'A jetty at sunset beneath rings of light',
    'outfit',
    '#1c142e',
    '#f5eaff',
    '#f8b8ce',
    't t|i i|b a',
    'i i i i i|t t t t t|a a . b b',
    'i i|t t|a b',
    'i|t|a|b',
    'an eclipse cut through a monumental title',
  ],
].map(
  ([
    id,
    brand,
    audience,
    feeling,
    task,
    proof,
    title,
    asset,
    alt,
    font,
    paper,
    ink,
    accent,
    base,
    proposal,
    tablet,
    mobile,
    signature,
  ]) => ({
    id,
    brand,
    audience,
    feeling,
    task,
    proof,
    title,
    asset,
    alt,
    font,
    paper,
    ink,
    accent,
    base,
    proposal,
    tablet,
    mobile,
    signature,
    basis: 'synthetic client brief, intuition',
  }),
)

const region = (id, node) => ({ id, document: { schema: 'tfv.design-ir.v1', nodes: [node] } })
export function concepts(d, media) {
  const regions = [
    region('t', { type: 'heading', level: 1, text: d.title }),
    region('i', { type: 'image', media_id: media, alt: d.alt }),
    region('b', { type: 'paragraph', text: d.proof }),
    region('a', { type: 'buttons', items: [{ text: d.task, url: '#details' }] }),
  ]
  const directions = [
    [d.base, 't t|i i|b a', 't|i|b|a', 'opening spread', 'scan the summary then jump to details'],
    [d.proposal, d.tablet, d.mobile, d.signature, 'follow the visual lead to ' + d.task],
    [
      'b b i i|t t i i|a a i i',
      'b b|t t|i a',
      'b|t|a|i',
      'proof before identity',
      'read the specifics before committing',
    ],
    ['a t t|i i i|b b .', 'a t|i i|b b', 'a|t|b|i', 'action as entry', 'skip directly to the decision'],
  ]
  return directions.map(([base, tablet, mobile, signature, interaction], n) => {
    const selected = n === 1
    const plans = { base: base.split('|'), tablet: tablet.split('|'), mobile: mobile.split('|') }
    const share = (k) =>
      Math.max(
        ...plans[k].map((row) => row.split(' ').filter((x) => x === 't').length / row.split(' ').length),
      )
    const scale = (k) =>
      displayScale({
        text: d.title,
        share: share(k) * 0.82,
        emWidth: 0.57,
        lines: share(k) > 0.8 ? 1 : 2,
        min: k === 'mobile' ? 32 : 36,
        max: k === 'mobile' ? 70 : 156,
      })
    const styles = {
      t: {
        base: {
          'font-family': 'Display, serif',
          'font-size': scale('base'),
          'line-height': '0.97',
          'font-weight': '500',
          'letter-spacing': '-0.045em',
        },
        tablet: { 'font-size': scale('tablet') },
        mobile: { 'font-size': scale('mobile') },
      },
      b: { base: { 'max-width': '34ch', 'font-size': 'clamp(17px, 1.6vw, 23px)', 'line-height': '1.45' } },
      i: { base: { 'align-self': 'stretch', 'min-height': '260px' }, mobile: { 'min-height': '220px' } },
      a: { base: { color: d.accent, 'font-weight': '600' } },
    }
    const surface = {
      base: {
        background: d.paper,
        color: d.ink,
        'align-items': 'center',
        gap: 'clamp(20px, 3vw, 56px)',
        padding: '4vw',
        'min-height': '76vh',
      },
      mobile: { padding: '24px', gap: '22px', 'min-height': 'auto' },
    }
    if (selected) {
      switch (d.id) {
        case 'hospitality':
          styles.i.base.height = '48vh'
          styles.i.mobile.height = '32vh'
          styles.i.base['aspect-ratio'] = 'auto'
          break
        case 'automotive':
          Object.assign(styles.t.base, {
            'text-transform': 'uppercase',
            'font-style': 'italic',
            'font-weight': '700',
            'border-bottom': '8px solid ' + d.accent,
            'padding-bottom': '20px',
          })
          break
        case 'architecture':
          styles.b.base['border-top'] = '1px solid ' + d.ink
          styles.t.tablet['text-align'] = 'right'
          styles.b.base['padding-top'] = '20px'
          break
        case 'editorial':
          Object.assign(styles.t.base, { 'text-align': 'center', 'font-style': 'italic' })
          styles.b.base['font-size'] = 'clamp(20px, 2.4vw, 40px)'
          styles.t.mobile['font-size'] = 'clamp(44px, 13vw, 64px)'
          styles.i.mobile.height = '28vh'
          break
        case 'commerce':
          Object.assign(styles.i.base, {
            padding: '3vw',
            background: '#fffdf7',
            'box-shadow': '0 14px 30px rgba(0,0,0,0.12)',
          })
          break
        case 'corporate':
          styles.i.base.height = '36vh'
          styles.b.base['font-size'] = 'clamp(19px, 2vw, 32px)'
          styles.a.base['text-align'] = 'center'
          break
        case 'art':
          Object.assign(styles.i.base, { height: '40vh', 'clip-path': 'ellipse(46% 50% at 50% 50%)' })
          styles.t.base['text-align'] = 'center'
          surface.base.background = 'radial-gradient(circle at 50% 30%, #542955, ' + d.paper + ' 68%)'
          break
      }
    }
    return { signature, interaction, story: base, document: compose({ regions, plans, surface, styles }) }
  })
}
