<script setup lang="ts">
import { computed } from 'vue';

const SEGMENT_STYLES = [
  {
    bg: 'bg-[#FBF3EC]',
    color: '#B4532A',
    icon: 'M7 3v8a2 2 0 0 0 2 2v8M5 3v5M9 3v5M17 3c-1.7 0-3 2-3 5s1.3 5 3 5v8',
  },
  {
    bg: 'bg-brand-soft',
    color: '#2F5BEA',
    icon: 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.4 2.4-2.6-.4-.4-2.6z',
  },
  {
    bg: 'bg-[#F6EEF5]',
    color: '#8E3A7E',
    icon: 'M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12M9 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0zM9 18a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
  },
  {
    bg: 'bg-[#EDF6F0]',
    color: '#1F7A45',
    icon: 'M3 21h18M5 21V8l7-5 7 5v13M10 21v-6h4v6',
  },
];

const copy = useSiteCopy();
const segments = computed(() =>
  copy.value.services.items.map((item, i) => ({ ...item, ...SEGMENT_STYLES[i]! })),
);
</script>

<template>
  <section id="obory" class="section border-y border-[#E4E1D8] bg-white">
    <div class="container-x">
      <div class="reveal mb-12 flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">{{
          copy.services.eyebrow
        }}</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          {{ copy.services.title }}
        </h2>
      </div>
      <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="segment in segments"
          :key="segment.title"
          class="reveal flex flex-col gap-3.5 rounded-3xl p-7"
          :class="segment.bg"
        >
          <span class="grid size-12 place-items-center rounded-[14px] bg-white">
            <svg
              class="size-6"
              viewBox="0 0 24 24"
              fill="none"
              :stroke="segment.color"
              stroke-width="1.8"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path :d="segment.icon" />
            </svg>
          </span>
          <h3 class="m-0 text-[22px]">{{ segment.title }}</h3>
          <p class="m-0 text-[15px] leading-relaxed text-brand-muted">{{ segment.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
