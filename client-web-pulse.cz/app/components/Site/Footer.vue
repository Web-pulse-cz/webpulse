<script setup lang="ts">
const LINKS = [
  { label: 'Pro koho', to: '#obory' },
  { label: 'Ceník', to: '#cenik' },
  { label: 'Kontakt', to: '#kontakt' },
];
</script>

<template>
  <footer class="bg-brand-dark py-8">
    <div class="container-x flex flex-wrap items-center justify-between gap-4 text-sm">
      <span class="text-[#B7BDCB]">© 2026 Martin Hanzl · Web Pulse · IČO 11634031 · Praha</span>
      <div class="flex gap-6 font-semibold">
        <a
          v-for="link in LINKS"
          :key="link.to"
          :href="link.to"
          class="text-[#DDE2EC] transition-colors hover:text-brand-accent"
        >
          {{ link.label }}
        </a>
      </div>
    </div>
  </footer>
</template>
