import { readFileSync, readdirSync } from 'node:fs'

const docs = new URL('../', import.meta.url)
const read = file => readFileSync(new URL(file, docs), 'utf8').replaceAll('\r\n', '\n')
const entries = new Map()
const sources = new Map()

// Each name has one URL, including methods shared by several classes.
for (const file of readdirSync(new URL('reference/', docs)).filter(f => f.endsWith('.md'))) {
  const [intro, ...sections] = read('reference/' + file).split('\n## ')
  const guide = intro.match(/\[Guide\]\(([^)]+)\)/)?.[1]
  for (const section of sections) {
    const [, title, name, owner, body] = section.match(/^((?:\w+::)?(\w+))\(\)\n\n\*\*(\w+)\*\*([\s\S]*)$/)
    const slug = name.toLowerCase()
    const source = file + '#' + title.replace('::', '').toLowerCase()
    sources.set(source, { slug, owner })
    if (!entries.has(slug)) entries.set(slug, { name, slug, variants: [], recipes: [] })
    entries.get(slug).variants.push({ owner, body, guide, source })
  }
}

// Reuse the full, tested recipes where the author explicitly lists the method.
for (const section of read('cookbook.md').split('\n### ').slice(1)) {
  const [title, ...lines] = section.split('\n## ')[0].trim().split('\n')
  const links = lines.pop()
  const methods = new Set()
  for (const [, target] of links.matchAll(/\]\(reference\/([^)]+)\)/g)) {
    const entry = sources.get(target)
    if (!entry) throw new Error('Unknown recipe method ' + target)
    methods.add(entry.slug)
  }
  for (const slug of methods) entries.get(slug).recipes.push({ title, body: lines.join('\n').trim() })
}

export const catalogue = [...entries.values()].sort((a, b) => a.slug.localeCompare(b.slug, 'en'))
export const methodNames = catalogue.map(entry => entry.name)

// VitePress reads the filesystem for search, so dynamic routes have no HTML here.
// Index one result per name. The grouped reference already indexes the full text.
export function methodSearchSections(file) {
  const slug = file.replaceAll('\\', '/').match(/\/methods\/(\w+)\.md$/)?.[1]
  const method = entries.get(slug)
  if (!method) return undefined
  return [{
    titles: ['Methods', method.name + '()'],
    text: [...method.variants.map(item => item.owner), ...method.recipes.map(item => item.title)].join(' ')
  }]
}

function relativeLinks(markdown) {
  return markdown.replace(/\]\(([\w-]+\.md#[\w-]+)\)/g, (_, source) => {
    const target = sources.get(source)
    return target ? '](./' + target.slug + '.md#' + target.owner.toLowerCase() + ')' : '](../reference/' + source + ')'
  })
}

export function methodPages() {
  return catalogue.map(({ name, slug, variants, recipes }, i) => {
    const nav = ['[All methods](../methods.md)', '[Run examples](../getting-started.md#running-examples)']
    const sections = variants.map(({ owner, body, guide, source }) => {
      nav.push('[' + owner + '](#' + owner.toLowerCase() + ')')
      const details = body.trim().replace(/^· /, '')
      const links = ['[Reference](../reference/' + source + ')']
      if (guide) links.push('[Guide](' + guide + ')')
      return '## ' + owner + '\n\n' + relativeLinks(details) + '\n\n' + links.join(' · ')
    })
    if (recipes.length) {
      nav.push('[Recipes](#recipes)')
      sections.push('## Recipes\n\n' + recipes.map(({ title, body }) => '### ' + title + '\n\n' + body).join('\n\n'))
    }
    const adjacent = index => catalogue[index] && { text: catalogue[index].name + '()', link: '/methods/' + catalogue[index].slug }
    const meta = { prev: adjacent(i - 1) || false, next: adjacent(i + 1) || false, editLink: false }
    const content = ['---', ...Object.entries(meta).map(([key, val]) => key + ': ' + JSON.stringify(val)), '---'].join('\n')
      + '\n# ' + name + '()\n\n' + nav.join(' · ') + '\n\n' + sections.join('\n\n')
    return { params: { method: slug }, content }
  })
}

// Keep the original Markdown usable on GitHub, where generated pages do not exist.
export function linkMethods(md) {
  md.core.ruler.before('block', 'method-links', state => {
    if (state.env.relativePath === 'methods.md') {
      state.src = state.src.replace(/^- `(\w+)\(\)` · /gm, (_, name) =>
        '- [`' + name + '()`](./methods/' + name.toLowerCase() + '.md) · ')
    } else if (state.env.relativePath?.startsWith('reference/')) {
      state.src = state.src.replace(/^(## (?:\w+::)?(\w+)\(\)\n\n\*\*\w+\*\*.*)$/gm,
        (_, heading, name) => heading + ' · [Method page](../methods/' + name.toLowerCase() + '.md)')
    }
  })
}
