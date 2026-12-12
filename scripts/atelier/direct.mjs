#!/usr/bin/env node
/** Local design-first handoff. No remote fetch, site choice or publishing. */
import { readFile, stat } from 'node:fs/promises'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'
import { compose } from './compose.mjs'
import { explore, contrast } from './reflection.mjs'

export function direct({ dna, choices, references = [], palettes = [] }) {
  if (!Array.isArray(choices) || choices.length !== 4)
    throw Error('Provide the four owner-facing directions')
  if (!Array.isArray(palettes) || palettes.length > 16) throw Error('Palette budget exceeded')
  const candidates = choices.map((c) => ({ ...c, document: c.document ?? compose(c.composition) }))
  const notes = explore(dna, candidates, references)
  return {
    paletteChecks: palettes.map(({ paper, ink, accent }) => ({
      paper,
      ink,
      accent,
      text: contrast(paper, ink),
      accentText: contrast(paper, accent),
    })),
    directions: notes.map(({ structure, ...review }, i) => ({
      id: 'direction-' + (i + 1),
      structure_sha256: structure,
      review,
      document: candidates[i].document,
    })),
    next: 'Complete project-design-choice, then send the selected document and run_id to atelier-preview-creative. Resolve blockers before any guarded draft.',
    visual_status: 'NOT_RUN',
    publish_authority: 'NOT_GRANTED',
  }
}
if (process.argv[1] && pathToFileURL(resolve(process.argv[1])).href === import.meta.url) {
  const file = process.argv[2]
  if (!file || (await stat(file)).size > 1200000)
    throw Error('Usage: node direct.mjs BRIEF.json (max 1.2MB)')
  console.log(JSON.stringify(direct(JSON.parse(await readFile(file, 'utf8'))), null, 2))
}
