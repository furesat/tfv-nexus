import { briefs, concepts } from './briefs.mjs'
import { preview } from './render.mjs'
import { explore } from '../reflection.mjs'
import assert from 'node:assert/strict'
for (const d of briefs) {
  const options = concepts(d, 1)
  const analysis = explore(d, options)
  assert.equal(new Set(analysis.map((a) => a.structure)).size, 4)
  for (const [i, c] of options.entries()) {
    const { html, markup, audit } = preview(d, c.document)
    assert.ok(html.includes('data:image/jpeg;base64,') && markup.includes('wp:image'))
    assert.equal(audit, 100)
    console.log(d.id, i, audit)
  }
}
