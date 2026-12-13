import { defineConfig } from 'vitepress'
import { readdirSync } from 'node:fs'
import { methodNames, linkMethods, methodSearchSections } from './method-pages.mjs'

const pages = names => names.map(([text, path]) => ({ text, link: '/' + path }))
const reference = readdirSync(new URL('../reference/', import.meta.url))
  .filter(name => name.endsWith('.md')).sort().map(name => {
    const slug = name.slice(0, -3)
    const text = ({ streams: 'LazyCollection', selectors: 'Path', support: 'Exceptions & proxies' })[slug] || slug[0].toUpperCase() + slug.slice(1)
    return [text, 'reference/' + slug]
  })

export default defineConfig({
  title: 'Collection',
  description: 'Work with PHP arrays, nested data and streams. Search methods, follow guides and try tested examples.',
  base: '/collection/',
  sitemap: { hostname: 'https://chipslays.github.io/collection/' },
  markdown: {
    config: linkMethods,
    // Keep GitHub fragments, including leading underscores on PHP magic methods.
    anchor: { slugify: text => text.trim().toLowerCase().replace(/[^\p{L}\p{N}_ -]/gu, '').replaceAll(' ', '-') }
  },
  themeConfig: {
    methodNames,
    search: {
      provider: 'local',
      options: { miniSearch: { _splitIntoSections: methodSearchSections } }
    },
    socialLinks: [{ icon: 'github', link: 'https://github.com/chipslays/collection' }],
    nav: pages([['Docs', 'README'], ['Recipes', 'cookbook'], ['Methods', 'methods'], ['2.1.0', 'whats-new']]),
    editLink: { pattern: 'https://github.com/chipslays/collection/edit/main/docs/:path' },
    outline: { level: [2, 3] },
    sidebar: [
      { text: 'Start here', items: pages([['Overview','README'],['Getting started','getting-started'],['Choose a method','choosing'],['Cookbook','cookbook'],['Troubleshooting','troubleshooting']]) },
      { text: 'Guides', items: pages([['Paths & wildcards','paths'],['Lazy collections','lazy'],['Read & write','reading-writing'],['Filter & find','filtering'],['Transform','transforming'],['Reshape & cast','reshaping'],['Sort & group','sorting-grouping'],['Aggregate','aggregates'],['Slice & batch','slicing'],['Combine & join','combining'],['Pipelines','pipelines']]) },
      { text: 'API reference', collapsed: false, items: pages([['Method index','methods'], ...reference]) },
      { text: 'Beyond the basics', items: pages([['Extensions','advanced'],['Performance','performance'],['Integrations','integrations'],['Coming from Laravel','laravel'],["What's new",'whats-new']]) }
    ]
  }
})
