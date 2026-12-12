/** Test the separate disposable editor account. No writes outside local CI. */
import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import { chromium } from 'playwright'
const { WP_BASE_URL: base, WP_USER, WP_PASS, TREE_JSON, TFV_LAB } = process.env
assert.equal(TFV_LAB, 'disposable')
assert.equal(base, 'http://localhost:18996')
const markup = JSON.parse(await readFile(TREE_JSON, 'utf8'))
const browser = await chromium.launch()
try {
  const page = await browser.newPage()
  await page.goto(base + '/wp-login.php')
  await page.fill('#user_login', WP_USER)
  await page.fill('#user_pass', WP_PASS)
  await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.click('#wp-submit')])
  for (const [name, content] of Object.entries(markup)) {
    await page.goto(base + '/wp-admin/post-new.php?post_type=page')
    await page.waitForFunction(
      () =>
        window.wp?.data?.select('core/editor')?.getCurrentPostId() > 0 &&
        window.wp.blocks.getBlockTypes().length > 50,
    )
    const id = await page.evaluate(
      async ({ name, content }) => {
        const blocks = wp.blocks.parse(content)
        const block = blocks[0].innerBlocks[0].innerBlocks[0]
        if (block.name !== 'core/heading') throw Error('Missing native heading')
        const editor = wp.data.dispatch('core/block-editor')
        editor.resetBlocks(blocks)
        editor.updateBlockAttributes(block.clientId, { content: name })
        const post = wp.data.dispatch('core/editor')
        post.editPost({ title: name, status: 'draft' })
        await post.savePost()
        return wp.data.select('core/editor').getCurrentPostId()
      },
      { name, content },
    )
    assert.ok(Number.isInteger(id) && id > 0)
    await page.goto(base + '/wp-admin/post.php?post=' + id + '&action=edit')
    await page.waitForFunction(() => window.wp?.data?.select('core/block-editor')?.getBlocks()?.length > 0)
    const result = await page.evaluate(() => {
      const block = wp.data.select('core/block-editor').getBlocks()[0].innerBlocks[0].innerBlocks[0]
      return [
        wp.data.select('core/editor').getEditedPostAttribute('status'),
        block.isValid,
        String(block.attributes.content),
      ]
    })
    assert.deepEqual(result, ['draft', true, name])
    console.log('Editor saved and reopened', name)
  }
} finally {
  await browser.close()
}
