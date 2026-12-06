<script setup lang="ts">
// Sekce formuláře: vlevo název a popis, vpravo pole ve dvou sloupcích.
defineProps<{
  title: string;
  description?: string;
}>();
</script>

<template>
  <section class="rounded-xl bg-white p-6 ring-1 ring-slate-200 sm:p-8">
    <div class="grid grid-cols-1 gap-x-10 gap-y-6 lg:grid-cols-3">
      <div>
        <h2 class="text-base font-semibold text-slate-900">{{ title }}</h2>
        <p v-if="description" class="mt-1 text-[13px] leading-[18px] text-slate-500">
          {{ description }}
        </p>
        <slot name="aside" />
      </div>
      <div class="grid grid-cols-1 content-start gap-5 sm:grid-cols-2 lg:col-span-2">
        <slot />
      </div>
    </div>
  </section>
</template>
