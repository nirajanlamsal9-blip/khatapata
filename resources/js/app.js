import '@fontsource-variable/source-sans-3/wght.css'
import '../css/styles.css'
import '../css/more.css'
import '../css/progress.css'
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import AppLayout from './layouts/AppLayout.vue'
import RootLayout from './layouts/RootLayout.vue'

const pages = import.meta.glob('./pages/**/*.vue')
/** These draw their own frame; every other page sits inside the menu and the bar at the top. */
const BARE = /^(public|auth)\/|^(Organizations|NewCompany)$/

createInertiaApp({
  resolve: async name => {
    const page = (await pages[`./pages/${name}.vue`]()).default
    page.layout ??= BARE.test(name) ? RootLayout : [RootLayout, AppLayout]
    return page
  },
  title: title => (title ? `${title} · Khatapataapp` : 'Khatapataapp: accounting for businesses in Nepal'),
  progress: { color: '#7a3589', includeCSS: false },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .directive('focus', { mounted: (el, { value }) => value !== false && el.focus() })
      .mount(el)
  }
})
