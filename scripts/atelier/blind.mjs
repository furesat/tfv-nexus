import { randomInt, createHash } from 'node:crypto'
import { mkdir, readFile, writeFile } from 'node:fs/promises'
import { join } from 'node:path'
import { VIEWPORTS } from './capture.mjs'

// Only the controller keeps the key. Send the two folders and task to an isolated reviewer.
// A tie, stale packet or unreasoned vote cannot authorize a change.
export async function blindPair({ before, after, out }) {
  await mkdir(out, { mode: 0o700 })
  const swap = randomInt(2),
    keys = {}
  for (const [i, dir] of [before, after].entries()) {
    const label = ['X', 'Y'][i ^ swap]
    const path = join(out, label)
    await mkdir(path, { mode: 0o700 })
    const manifest = JSON.parse(await readFile(join(dir, 'capture.json'), 'utf8'))
    if (manifest.status !== 'CAPTURED' || manifest.viewports?.length !== 3) throw Error('Missing capture')
    keys[label] = []
    for (const [j, { name, width, height }] of VIEWPORTS.entries()) {
      const data = await readFile(join(dir, name + '.png'))
      const sha = createHash('sha256').update(data).digest('hex')
      if (
        data.length < 24 ||
        data.readUInt32BE(16) !== width ||
        data.readUInt32BE(20) !== height ||
        sha !== manifest.viewports[j].sha256
      )
        throw Error('Changed screenshot')
      keys[label].push(sha)
      await writeFile(join(path, name + '.png'), data, { mode: 0o600, flag: 'wx' })
    }
  }
  const task =
    'Inspect X and Y at all widths. Give the first focus, intended action, distinctive features, repeated conventions and a specific weakness. Choose X, Y or tie on visible evidence only.'
  await writeFile(join(out, 'task.txt'), task, { mode: 0o600, flag: 'wx' })
  return ({ choice, observation }) => ({
    before: keys[swap ? 'Y' : 'X'],
    after: keys[swap ? 'X' : 'Y'],
    keep: choice === (swap ? 'X' : 'Y') ? 'after' : 'before',
    observation,
  })
}

// Resolve the exact private capture pair in the controller. Never give the
// evaluator the before/after order, version identifiers or the attempts array.
export function blindReviewer({ out, attempts, review }) {
  if (typeof review !== 'function') throw Error('A separate reviewer is required')
  return async ({ before, after, round, signal }) => {
    signal.throwIfAborted()
    const find = (hashes) => {
      const match = attempts.find(
        (a) => a.images.length === VIEWPORTS.length && a.images.every((hash, i) => hash === hashes[i]),
      )
      if (!match) throw Error('No matching capture for review')
      return join(out, 'capture-' + match.round)
    }
    const dir = join(out, 'blind-' + round)
    const decode = await blindPair({ before: find(before), after: find(after), out: dir })
    const expected = decode({ choice: 'tie' })
    if (!expected.before.every((hash, i) => hash === before[i] && expected.after[i] === after[i]))
      throw Error('Review packet drift')
    signal.throwIfAborted()
    const vote = await review({ dir, signal })
    signal.throwIfAborted()
    return decode(vote)
  }
}
