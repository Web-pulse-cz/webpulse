<script setup lang="ts">
import { definePageMeta } from '#imports';

const route = useRoute();

definePageMeta({
  middleware: 'sanctum:auth',
});
</script>

<template>
  <ContactDetail :key="String(route.params.id)" :contact-id="String(route.params.id)" />
</template>
