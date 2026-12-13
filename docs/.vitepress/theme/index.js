import DefaultTheme from 'vitepress/theme'
import { h } from 'vue'
import MethodMenu from './MethodMenu.vue'
import './style.css'

export default {
  extends: DefaultTheme,
  Layout: () => h(DefaultTheme.Layout, null, {
    'sidebar-nav-before': () => h(MethodMenu)
  })
}
