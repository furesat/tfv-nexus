import { execFileSync } from 'node:child_process'
import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'

const details = {
  hospitality: 'The loft faces east. The garden room opens onto a private terrace. Both sleep two.',
  automotive:
    'Day one crosses the high pass. Day two follows the river. The last leg runs south to the harbour.',
  architecture:
    'Lime plaster lines the court. Inside, oak shutters fold into the wall to open the workshop to the garden.',
  editorial:
    'By noon the boats have rounded the point. I fold the map and set off toward the blue house on the far side.',
  commerce: '30 × 40 cm fits a narrow wall. Choose 50 × 70 cm to bring out the bends in the road.',
  corporate:
    'Members tend their own vines and bring the harvest to a common press. Each farm holds one vote.',
  art: 'The light slips below the pier. For a moment its reflection is brighter than the sky.',
}

export function preview(d, document, reference = false) {
  const input = JSON.stringify({
    asset: d.asset,
    brand: d.brand,
    task: d.task,
    details: details[d.id],
    document,
  })
  const result = JSON.parse(
    execFileSync('php', [fileURLToPath(new URL('./preview.php', import.meta.url))], {
      input,
      timeout: 15000,
      encoding: 'utf8',
      env: {
        ...process.env,
        ...(reference && process.env.TFV_REFERENCE_ROOT
          ? { WP_ROOT: process.env.TFV_REFERENCE_ROOT, WP_HOST: 'localhost:18997' }
          : {}),
      },
    }),
  )
  const font = (name) =>
    readFileSync(
      new URL(
        '../../../packages/studio/assets/fonts/' + name + '-latin-wght-normal.woff2',
        import.meta.url,
      ),
    ).toString('base64')
  // Shared preview shell. Only repository fixtures enter this renderer.
  const html = `<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>${d.brand}</title><style>
@font-face{font-family:Display;src:url(data:font/woff2;base64,${font(d.font)});font-weight:100 900}
@font-face{font-family:Body;src:url(data:font/woff2;base64,${font('dm-sans')});font-weight:100 900}
*{box-sizing:border-box}body{margin:0;background:${d.paper};color:${d.ink};font:18px/1.5 Body,sans-serif}
header,footer{margin:0 4vw;padding:18px 0;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid currentColor}
header strong{font:600 26px Display,serif;letter-spacing:-.03em}
a{color:inherit;text-underline-offset:5px;display:inline-block}nav{font-size:16px}
h1,p,figure,h2{margin:0}h1{font:inherit;letter-spacing:inherit}
figure{height:100%;position:relative}img{position:absolute;width:100%;height:100%;object-fit:cover;object-position:center ${
    d.id === 'hospitality' ? '32%' : '50%'
  }}
.wp-block-button a{padding:14px 0;font-size:18px;text-decoration:none;border-bottom:2px solid currentColor}
#details{padding:6vw 4vw;min-height:44vh;border-top:1px solid currentColor}
#details h2{font:500 clamp(32px,5vw,64px)/1.2 Display,serif}#details p{max-width:48ch;margin-top:24px}
footer{border-top:1px solid currentColor;font-size:16px}
${result.css}
</style><header id="top"><strong>${d.brand}</strong><nav><a href="#details">Details</a></nav></header>
<main>${result.html}</main><footer>${d.brand}<a href="#top">Back to top</a></footer></html>`
  return { ...result, html }
}
