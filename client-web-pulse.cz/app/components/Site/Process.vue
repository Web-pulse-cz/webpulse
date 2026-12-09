<script setup lang="ts">
const copy = useSiteCopy();
</script>

<template>
  <section id="proces" class="section">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">{{
          copy.process.eyebrow
        }}</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          {{ copy.process.title }}
        </h2>
      </div>
      <div class="grid gap-8 md:grid-cols-3 md:gap-5">
        <div
          v-for="(step, index) in copy.process.steps"
          :key="step.title"
          class="reveal flex flex-col gap-2.5 border-t-[3px] border-brand-ink pt-[22px]"
        >
          <span class="font-heading text-[40px] font-extrabold leading-none text-brand">
            {{ index + 1 }}
          </span>
          <h3 class="m-0 text-[21px]">{{ step.title }}</h3>
          <p class="m-0 text-[15px] leading-relaxed text-brand-muted">{{ step.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
