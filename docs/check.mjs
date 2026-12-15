import { load } from 'cheerio'
import { readFileSync, readdirSync } from 'node:fs'
import { join } from 'node:path'
import { pathToFileURL } from 'node:url'
import { catalogue } from './.vitepress/method-pages.mjs'

const root = '.vitepress/dist'
const site = new URL('https://chipslays.github.io/collection/')
const pages = new Map()
const methods = new Set()
const methodPages = new Set()
const links = []
const errors = new Set()

for (const path of readdirSync(root, { recursive: true })) {
  if (!path.endsWith('.html')) continue
  const url = new URL(path.replaceAll('\\', '/'), site)
  const $ = load(readFileSync(join(root, path), 'utf8'))
  const ids = new Set()
  $('[id]').each((_, node) => {
    const id = $(node).attr('id')
    if (ids.has(id)) errors.add(`${path}: duplicate #${id}`)
    ids.add(id)
  })
  pages.set(url.pathname, ids)
  if (url.pathname === site.pathname + 'methods.html') {
    $('.vp-doc a[href*="methods/"]').each((_, node) => methodPages.add(new URL($(node).attr('href'), url).pathname))
  }
  if (url.pathname.startsWith(site.pathname + 'methods/')) {
    if (!$('.methods a[aria-current="page"]').length) errors.add('No selected menu entry for ' + path)
    if ($('.vp-doc .language-php').length < 2) errors.add('Expected at least two examples for ' + path)
  }
  if (url.pathname.includes('/reference/')) {
    $('.vp-doc h2[id]').each((_, node) => methods.add(url.pathname + '#' + $(node).attr('id')))
  }
  $('a[href]').each((_, node) => links.push([url, $(node).attr('href')]))
}

const readme = readFileSync('../README.md', 'utf8')
const docsUrl = JSON.parse(readFileSync('../composer.json', 'utf8')).support.docs
const markdownHrefs = [...readme.matchAll(/\]\(([^)]+)\)/g)].map(([, href]) => href)
const htmlHrefs = load(readme)('a[href]').map((_, node) => node.attribs.href).get()
const readmeHrefs = new Set([...markdownHrefs, ...htmlHrefs])
if (docsUrl !== site.href || !readmeHrefs.has(docsUrl)) throw new Error('Documentation URLs disagree')
for (const href of readmeHrefs) {
  if (href.startsWith('docs/')) errors.add('Use the published site in README: ' + href)
  if (href.startsWith(site.origin)) links.push([site, href])
}

for (const [from, href] of links) {
  const url = new URL(href, from)
  if (url.origin !== site.origin) continue
  let path = url.pathname
  if (path.endsWith('/')) path += 'index.html'
  if (!path.endsWith('.html')) path += '.html'
  const ids = pages.get(path)
  if (!ids || (url.hash && !ids.has(decodeURIComponent(url.hash.slice(1))))) {
    errors.add(`${from.pathname} → ${href}`)
  }
}

const chunks = join(root, 'assets/chunks')
const index = readdirSync(chunks).find(file => file.startsWith('@localSearchIndexroot.'))
if (!index) throw new Error('Missing local search index')
const data = JSON.parse((await import(pathToFileURL(join(chunks, index)))).default)
const indexed = new Set(Object.values(data.documentIds))
for (const { slug, variants } of catalogue) {
  const path = site.pathname + 'methods/' + slug + '.html'
  if (!methodPages.has(path)) errors.add('Missing from method index ' + path)
  if (!indexed.has(path)) errors.add('Missing from search ' + path)
  for (const { owner } of variants) {
    if (!pages.get(path)?.has(owner.toLowerCase())) errors.add('Missing ' + owner + ' on ' + path)
  }
}
if (!methods.size) throw new Error('Empty API reference')
for (const method of methods) {
  if (!indexed.has(method)) errors.add(`Search missing ${method}`)
}
if (errors.size) throw new Error([...errors].join('\n'))
console.log(`Verified ${pages.size} pages, ${links.length} links, ${methods.size} methods and ${indexed.size} search entries.`)
