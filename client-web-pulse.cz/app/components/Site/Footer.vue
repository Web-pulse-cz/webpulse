<script setup lang="ts">
const copy = useSiteCopy();
</script>

<template>
  <footer class="bg-brand-dark py-8">
    <div class="container-x flex flex-wrap items-center justify-between gap-4 text-sm">
      <span class="text-[#B7BDCB]">{{ copy.footer.company }}</span>
      <div class="flex gap-6 font-semibold">
        <a
          v-for="link in copy.footer.links"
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
