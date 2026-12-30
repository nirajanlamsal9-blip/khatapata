// Runs before first paint so dark mode never flashes white.
try {
  var t = localStorage.getItem('kp-theme')
  document.documentElement.dataset.theme = t === 'dark' || t === 'light' ? t : matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
} catch (e) { document.documentElement.dataset.theme = 'light' }
