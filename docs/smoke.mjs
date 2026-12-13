import assert from 'node:assert/strict'
import { once } from 'node:events'
import { fileURLToPath } from 'node:url'
import { chromium } from 'playwright'
import { serve } from 'vitepress'

const preview = await serve({ root: fileURLToPath(new URL('.', import.meta.url)), port: 0 })
const server = preview.server
let browser
try {
  if (!server.listening) await once(server, 'listening')
  const baseURL = 'http://localhost:' + server.address().port + '/collection/'
  browser = await chromium.launch({ channel: process.env.DOCS_BROWSER })
  for (const width of [1440, 390]) {
    const page = await browser.newPage({ baseURL, viewport: { width, height: 900 } })
    const errors = []
    page.on('pageerror', error => errors.push(error.message))
    page.setDefaultTimeout(10000)
    for (const path of ['./', 'README.html', 'methods.html', 'lazy.html', 'reference/streams.html#csv', 'cookbook.html']) {
      const response = await page.goto(path)
      assert.equal(response.status(), 200, path)
      await page.locator('.vp-doc').first().waitFor()
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), path + ' overflows')
      if (path === 'methods.html') {
        if (width < 960) await page.locator('.VPLocalNav .menu').click()
        const menu = page.getByRole('region', { name: 'Method navigation' })
        await menu.getByRole('button', { name: 'W', exact: true }).click()
        await menu.getByRole('link', { name: 'where()', exact: true }).waitFor()
        await menu.getByRole('searchbox').fill('mappath')
        await menu.getByRole('link', { name: 'mapPath()', exact: true }).click()
        await page.waitForURL('**/methods/mappath.html')
        await page.locator('.vp-doc #collection').waitFor()
        await page.locator('.vp-doc #lazycollection').waitFor()
        assert.ok(await page.locator('.vp-doc .language-php').count() >= 4)
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
      }
      if (path === './') {
        await page.getByRole('button', { name: 'By position' }).click()
        await page.locator('.expression').getByText('*', { exact: true }).waitFor()
        await page.getByRole('button', { name: 'By ID' }).click()
        await page.locator('.expression').getByText('*[id]', { exact: true }).waitFor()
        await page.locator('.vp-code-group label').filter({ hasText: 'CSV' }).click()
        await page.locator('.vp-code-group .active').getByText('strict_int', { exact: false }).first().waitFor()
      }
    }
    await page.locator('.VPNavBarSearch button').first().click()
    await page.locator('#localsearch-input').fill('remapStrict')
    await page.locator('.VPLocalSearchBox a[href*="methods/remapstrict.html"]').first().click()
    await page.waitForURL('**/methods/remapstrict.html')
    await page.locator('.vp-doc #recipes').waitFor()
    assert.deepEqual(errors, [])
    await page.close()
    console.log('Passed navigation, layout, demo and search at ' + width + 'px')
  }
} finally {
  await browser?.close()
  server.close()
}
