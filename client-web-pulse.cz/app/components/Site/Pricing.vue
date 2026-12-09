<script setup lang="ts">
const copy = useSiteCopy();
// Zvýrazněný tarif (prostřední „Web s rezervacemi“)
const FEATURED = 1;
</script>

<template>
  <section id="cenik" class="section border-y border-[#E4E1D8] bg-white">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">{{
          copy.pricing.eyebrow
        }}</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          {{ copy.pricing.title }}
        </h2>
        <p v-if="copy.pricing.note" class="m-0 text-[15px] text-brand-muted">
          {{ copy.pricing.note }}
        </p>
      </div>
      <div class="grid items-stretch gap-6 md:grid-cols-3 md:gap-5">
        <div
          v-for="(plan, index) in copy.pricing.plans"
          :key="plan.title"
          class="reveal relative flex flex-col gap-[18px] rounded-[28px] px-8 py-9"
          :class="index === FEATURED ? 'bg-brand-ink text-white' : 'border border-[#E4E1D8]'"
        >
          <span
            v-if="plan.badge"
            class="absolute -top-3.5 left-8 rounded-full bg-brand-accent px-3.5 py-1.5 text-[13px] font-bold text-brand-ink"
          >
            {{ plan.badge }}
          </span>
          <h3 class="m-0 text-[22px]" :class="index === FEATURED ? '!text-white' : ''">
            {{ plan.title }}
          </h3>
          <div>
            <strong class="font-heading text-[40px] font-extrabold">{{ plan.price }}</strong>
            <span
              v-if="plan.priceSuffix"
              :class="index === FEATURED ? 'text-[#B7BDCB]' : 'text-brand-muted'"
            >
              {{ plan.priceSuffix }}
            </span>
          </div>
          <p
            class="m-0 text-[15px] leading-relaxed"
            :class="index === FEATURED ? 'text-[#B7BDCB]' : 'text-brand-muted'"
          >
            {{ plan.text }}
          </p>
          <ul class="m-0 flex list-none flex-col gap-2.5 p-0 text-[15px]">
            <li v-for="feature in plan.features" :key="feature" class="flex gap-2.5">
              <span :class="index === FEATURED ? 'text-brand-accent' : 'text-brand'">✓</span>
              {{ feature }}
            </li>
          </ul>
          <a
            href="#kontakt"
            class="mt-auto rounded-full py-3.5 text-center font-semibold transition-colors"
            :class="
              index === FEATURED
                ? 'bg-brand-accent font-bold text-brand-ink hover:bg-white'
                : 'border-[1.5px] border-brand-ink text-brand-ink hover:bg-brand-ink hover:text-white'
            "
          >
            {{ plan.cta }}
          </a>
        </div>
      </div>
    </div>
  </section>
</template>
