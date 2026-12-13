import DefaultTheme from 'vitepress/theme'
import { h } from 'vue'
import FieldDemo from './FieldDemo.vue'
import MethodMenu from './MethodMenu.vue'
import './style.css'

export default {
  extends: DefaultTheme,
  Layout: () => h(DefaultTheme.Layout, null, {
    'home-hero-image': () => h(FieldDemo),
    'sidebar-nav-before': () => h(MethodMenu)
  })
}
