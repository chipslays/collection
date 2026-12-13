<script setup>
import { computed, ref, watch } from 'vue'
import { useData, withBase } from 'vitepress'

const { theme, page } = useData()
const active = computed(() => page.value.relativePath.match(/^methods\/(\w+)\.md$/)?.[1])
const query = ref('')
const expanded = ref(false)
const initial = name => name[0] === '_' ? 'Magic' : name[0].toUpperCase()
const selected = ref('A')
const groups = computed(() => {
  const result = new Map()
  const term = query.value.toLowerCase().trim().replace(/\(\)$/, '')
  for (const name of theme.value.methodNames) {
    if (!name.toLowerCase().includes(term)) continue
    const key = initial(name)
    if (!result.has(key)) result.set(key, [])
    result.get(key).push(name)
  }
  return result
})

watch(() => page.value.relativePath, path => {
  expanded.value = path === 'methods.md' || !!active.value
  selected.value = active.value ? initial(active.value) : 'A'
  query.value = ''
}, { immediate: true })
</script>

<template>
  <section class="methods" aria-label="Method navigation">
    <button class="toggle" :aria-expanded="expanded" @click="expanded = !expanded">
      Methods <span>{{ theme.methodNames.length }} {{ expanded ? '−' : '+' }}</span>
    </button>
    <div v-if="expanded">
      <a class="index" :href="withBase('/methods.html')">All methods A–Z</a>
      <input v-model="query" type="search" aria-label="Filter methods" placeholder="Filter methods…">
      <p v-if="!groups.size">No matching methods</p>
      <div v-if="!query" class="letters" role="group" aria-label="Choose initial">
        <button v-for="[letter, names] in groups" :key="letter" :aria-pressed="selected === letter"
          :title="letter + ' · ' + names.length + ' methods'" @click="selected = letter">
          {{ letter === 'Magic' ? '__' : letter }}
        </button>
      </div>
      <template v-for="[letter, names] in groups" :key="letter">
        <template v-if="query || selected === letter">
          <a v-for="name in names" :key="name" :href="withBase('/methods/' + name.toLowerCase() + '.html')"
            :aria-current="active === name.toLowerCase() ? 'page' : undefined">{{ name }}()</a>
        </template>
      </template>
    </div>
  </section>
</template>

<style scoped>
.methods { padding: 8px 0 12px; border-bottom: 1px solid var(--vp-c-divider); font-size: 14px; }
button { display: flex; width: 100%; justify-content: space-between; font-weight: 600; padding: 5px 0; }
span, p { color: var(--vp-c-text-2); font-size: 12px; }
input { width: 100%; background: var(--vp-c-bg); border: 1px solid var(--vp-c-divider); border-radius: 6px; padding: 6px 9px; margin: 6px 0; }
a { display: block; padding: 4px 8px; overflow-wrap: anywhere; font: 13px/1.75 var(--vp-font-family-mono); color: var(--vp-c-text-2); }
a.index { padding-left: 0; font: inherit; }
.letters { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 2px; margin: 4px 0 12px; }
.letters button { justify-content: center; border-radius: 5px; font-size: 13px; }
.letters button:hover { background: var(--vp-c-default-soft); }
.letters button[aria-pressed=true] { color: white; background: var(--vp-c-brand-3); }
a[aria-current] { border-radius: 6px; background: var(--vp-c-brand-soft); }
a:hover, a[aria-current], button:hover, a.index { color: var(--vp-c-brand-1); }
:is(input, a, button):focus-visible { outline: 2px solid var(--vp-c-brand-1); }
</style>
