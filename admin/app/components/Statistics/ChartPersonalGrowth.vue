<script setup lang="ts">
defineProps({
  items: {
    type: Object,
    required: true,
  },
  activities: {
    type: Object,
    required: false,
    default: () => ({}),
  },
});
</script>

<template>
  <StatisticsActivityHeatmap
    title="Osobní růst po dnech"
    description="Kolikrát jste v daném dni udělal každou aktivitu. Čím sytější barva, tím víc."
    :series="items.personal?.series ?? []"
    :axis="items.personal?.axis ?? []"
  />
</template>
