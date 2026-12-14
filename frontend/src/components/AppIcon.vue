<script setup>
defineProps({ name: { type: String, default: 'book' } })
const paths = {
  home: 'M3 10 12 3l9 7v11h-6v-7H9v7H3Z',
  book: 'M12 5v16M3 3h5a4 4 0 0 1 4 2 4 4 0 0 1 4-2h5v16h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3Z',
  users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
  file: 'M14 2H4v20h16V8ZM14 2v6h6M8 13h8M8 17h5',
  chart: 'M3 3v18h18M7 16v-5M12 16V7M17 16v-8',
  check: 'm5 12 4 4L19 6',
  clock: 'M12 8v4l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
  plus: 'M12 5v14M5 12h14',
  arrow: 'M5 12h14m-6-6 6 6-6 6',
  menu: 'M3 6h18M3 12h18M3 18h18',
  refresh: 'M20 7V3m0 4h-4M4 17v4m0-4h4M20 7A9 9 0 0 0 4 8M4 17a9 9 0 0 0 16-1',
}
</script>
<template><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="paths[name] || paths.book" /></svg></template>
