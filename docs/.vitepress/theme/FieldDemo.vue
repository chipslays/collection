<script setup>
import { ref } from 'vue'

const keyed = ref(true)
const users = [
  { id: 7, profile: { name: 'Ada' } },
  { id: 9, profile: { name: 'Zoe' } }
]
</script>

<template>
  <section class="demo" aria-label="Try wildcard keys">
    <div class="bar">
      <strong>users</strong>
      <button :aria-pressed="!keyed" @click="keyed = false">By position</button>
      <button :aria-pressed="keyed" @click="keyed = true">By ID</button>
    </div>
    <div v-for="(user, i) of users" :key="user.id" class="row">
      <span :class="{ bright: !keyed }">{{ i }}</span>
      <span>id <b :class="{ bright: keyed }">{{ user.id }}</b></span>
      <span>profile.name <b>{{ user.profile.name }}</b></span>
    </div>
    <div class="expression">$team-&gt;get(<em>'users.<b>{{ keyed ? '*[id]' : '*' }}</b>.profile.name'</em>)</div>
    <div aria-live="polite">
      <div v-for="(user, i) of users" :key="user.id" class="result">
        <b class="bright">{{ keyed ? user.id : i }}</b> =&gt; '{{ user.profile.name }}'
      </div>
    </div>
  </section>
</template>

<style scoped>
.demo {
  margin: auto;
  width: min(100%, 470px);
  border-radius: 18px;
  padding: clamp(14px, 2vw, 26px);
  background: #101f2a;
  color: #b6c8d6;
  font: clamp(11px, 1.15vw, 15px)/1.8 var(--vp-font-family-mono);
  box-shadow: 0 24px 60px -22px #083a464d;
  text-align: left;
}
.bar, .row { display: flex; align-items: center; gap: 5%; }
.bar { margin-bottom: 20px; gap: 4px; }
strong { margin-right: auto; color: white; }
button { padding: 4px 10px; font: 600 12px/1.6 var(--vp-font-family-base); border-radius: 7px; }
button[aria-pressed=true] { color: #8af3d1; background: #204342; }
button:focus-visible { outline: 2px solid white; }
.row { padding: 6px 0; border-top: 1px solid #ffffff15; }
.row span:first-child { width: 18%; }
b { color: #fff; }
.bright { color: #7decc7; }
.expression { background: #203440; color: #c4d8ff; margin: 16px -6px; padding: 10px; border-radius: 8px; overflow-wrap: anywhere; }
em { color: #8af3d1; font-style: normal; }
.result { color: #f4d699; }
</style>
