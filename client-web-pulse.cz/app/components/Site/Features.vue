<script setup lang="ts">
const copy = useSiteCopy();
</script>

<template>
  <section id="funkce" class="section">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">{{
          copy.features.eyebrow
        }}</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          {{ copy.features.title }}
        </h2>
        <p class="m-0 text-[17px] leading-relaxed text-brand-muted">
          {{ copy.features.text }}
        </p>
      </div>
      <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="(feature, index) in copy.features.items"
          :key="feature.title"
          class="reveal flex flex-col gap-2.5 rounded-3xl border border-[#E4E1D8] bg-white p-7"
        >
          <strong class="text-[13px] text-brand">{{ String(index + 1).padStart(2, '0') }}</strong>
          <h3 class="m-0 text-[21px]">{{ feature.title }}</h3>
          <p class="m-0 text-[15px] leading-relaxed text-brand-muted">{{ feature.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
