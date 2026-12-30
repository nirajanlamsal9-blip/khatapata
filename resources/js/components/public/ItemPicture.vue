<script setup>
/** The little drawing on each tile. */
defineProps(['name'])
</script>

<template>
  <template v-if="name === 'Rice 5 kg'">
    <path d="M-14-13q14 6 28 0l4 33q-18 7-36 0z" fill="#fffaf0" />
    <path d="M4-11q6 0 10-2l4 33q-6 3-12 3z" fill="#d9c08a" opacity=".6" />
    <path d="M-14-13q14 6 28 0l-3-6q-11 4-22 0z" fill="#c79a4e" />
    <path d="M-10 1q10 4 20 0l1 12q-11 4-22 0z" fill="#2f7436" />
  </template>
  <template v-else-if="name === 'Oil 1 L'">
    <path d="M-5-22h10v8H-5z" fill="#ad3b24" />
    <path d="M-5-14H5l7 10v22a4 4 0 0 1-4 4H-8a4 4 0 0 1-4-4V-4z" fill="#f6b21f" />
    <path d="M5-14l7 10v22a4 4 0 0 1-4 4H4z" fill="#cf8508" opacity=".55" />
    <path d="M-12 2h24v12h-24z" fill="#fff8e2" />
    <path d="M-8-3v22" stroke="#fff" stroke-opacity=".6" stroke-width="2.500" stroke-linecap="round" />
  </template>
  <template v-else-if="name === 'Tea 250 g'">
    <path d="M-13-17h26v38h-26z" fill="#37843f" />
    <path d="M5-17h8v38H5z" fill="#1f5527" opacity=".6" />
    <path d="M-13-17h26v8h-26z" fill="#efc268" />
    <path d="M0-4c9 3 9 13 0 18-9-5-9-15 0-18z" fill="#dff2d6" />
    <path d="M0-1v13" stroke="#37843f" stroke-width="1.500" />
  </template>
  <template v-else-if="name === 'Noodles'">
    <path d="M-20-12h40v30h-40z" fill="#dd5136" />
    <path d="M8-12h12v30H8z" fill="#a83117" opacity=".5" />
    <path d="M-20-12h40v4h-40zM-20 14h40v4h-40z" fill="#8f2812" opacity=".55" />
    <ellipse cy="3" rx="12" ry="8" fill="#ffefc0" />
    <path d="M-8 5q3-6 6 0t5 0 5 0M-8 1q3-6 6 0t5 0 5 0" fill="none" stroke="#e0a32a" stroke-width="2" stroke-linecap="round" />
  </template>
  <template v-else-if="name === 'Soap'">
    <rect x="-20" y="-7" width="40" height="25" rx="9" fill="#4fa9c8" />
    <rect x="-20" y="-9" width="40" height="23" rx="9" fill="#7cc8e0" />
    <rect x="-13" y="-4" width="26" height="12" rx="6" fill="#e9f8fd" />
    <circle cx="14" cy="-16" r="4.500" fill="#fff" opacity=".9" />
    <circle cx="5" cy="-20" r="2.500" fill="#fff" opacity=".9" />
  </template>
  <template v-else-if="name === 'Biscuit'">
    <circle cy="3" r="18" fill="#b8772d" />
    <circle cy="1.500" r="17.500" fill="#dea057" />
    <circle cy="1.500" r="13" fill="#eebd7c" />
    <g fill="#6d3d12">
      <circle cx="-5" cy="-4" r="2.200" />
      <circle cx="6" cy="-2" r="2.200" />
      <circle cy="7" r="2.200" />
      <circle cx="-8" cy="5" r="1.600" />
      <circle cx="8" cy="7" r="1.600" />
    </g>
  </template>
  <template v-else-if="name === 'Milk 500 ml'">
    <path d="M-12-8l5-10H7l5 10v28h-24z" fill="#fff" />
    <path d="M4-8l3-10 5 10v28H4z" fill="#c3cfe6" />
    <path d="M-7-22H7v5H-7z" fill="#3f6fc0" />
    <path d="M-12 3q6-5 12 0t12 0v10h-24z" fill="#3f6fc0" />
  </template>
  <template v-else-if="name === 'Juice 1 L'">
    <path d="M3-24l7-3" stroke="#d9553a" stroke-width="3" stroke-linecap="round" />
    <path d="M3-24v10" stroke="#d9553a" stroke-width="3" />
    <path d="M-13-14h26v35h-26z" fill="#f08a2c" />
    <path d="M6-14h7v35H6z" fill="#bd5c0d" opacity=".6" />
    <circle cx="-2" cy="4" r="8" fill="#fff3dc" />
    <path d="M-2-3v14M-9 4H5M-7-1l10 10M3-1L-7 9" stroke="#f08a2c" stroke-width="1.500" />
  </template>
  <template v-else-if="name === 'Toothpaste'">
    <path d="M-21-6h32l6 4v12l-6 4h-32z" fill="#fff" />
    <path d="M-21-6h7v20h-7z" fill="#c04f4f" />
    <path d="M17-3h6v14h-6z" fill="#c04f4f" />
    <path d="M-14 4h25l6 3v3l-6 4h-25z" fill="#37a083" />
  </template>
</template>
