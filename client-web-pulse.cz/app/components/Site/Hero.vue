<script setup lang="ts">
const copy = useSiteCopy();
</script>

<template>
  <section id="uvod" class="section">
    <div class="container-x grid items-center gap-14 lg:grid-cols-[1.1fr_0.9fr]">
      <div class="flex flex-col items-start gap-6">
        <span
          class="inline-flex items-center gap-2 rounded-full border border-[#E4E1D8] bg-white px-3.5 py-1.5 text-sm font-semibold text-[#3B4150]"
        >
          <span class="sonar-ring relative inline-block size-2 rounded-full bg-[#1F9D55]" />
          {{ copy.hero.badge }}
        </span>
        <h1 class="m-0 text-[clamp(42px,5vw,68px)] leading-[1.02]">
          {{ copy.hero.title }}
        </h1>
        <p class="m-0 max-w-[34em] text-pretty text-[19px] leading-relaxed text-brand-muted">
          {{ copy.hero.text }}
        </p>
        <div class="flex flex-wrap gap-3">
          <a
            href="#kontakt"
            class="rounded-full bg-brand px-7 py-4 font-semibold text-white transition-colors hover:bg-brand-ink"
          >
            {{ copy.hero.cta }}
          </a>
          <a
            href="#funkce"
            class="rounded-full border border-[#D9D5CA] bg-white px-6 py-[15px] font-semibold text-brand-ink transition-colors hover:border-brand-ink"
          >
            {{ copy.hero.secondary }}
          </a>
        </div>
        <div class="mt-3 flex flex-wrap gap-9">
          <div v-for="stat in copy.hero.stats" :key="stat.label" class="flex flex-col">
            <strong class="font-heading text-[30px] font-extrabold">{{ stat.value }}</strong>
            <span class="text-sm text-brand-muted">{{ stat.label }}</span>
          </div>
        </div>
      </div>

      <!-- Ukázka: web s denním menu + mobil s administrací -->
      <div class="relative h-[460px] sm:h-[520px]" aria-hidden="true">
        <div
          class="absolute right-0 top-0 h-[380px] w-full overflow-hidden rounded-3xl border border-[#E4E1D8] bg-white shadow-[0_30px_60px_rgb(18_21_28/0.10)] sm:h-[420px] sm:w-[88%]"
        >
          <div class="flex h-9 items-center gap-1.5 bg-[#F1EFE9] px-3.5">
            <span class="size-2.5 rounded-full bg-[#D9D5CA]" />
            <span class="size-2.5 rounded-full bg-[#D9D5CA]" />
            <span class="size-2.5 rounded-full bg-[#D9D5CA]" />
            <span class="ml-3 rounded-md bg-white px-3 py-0.5 text-xs text-brand-muted">
              {{ copy.hero.mock.domain }}
            </span>
          </div>
          <div class="flex flex-col gap-4 px-7 py-7 sm:pl-[170px]">
            <span class="text-xs font-bold tracking-[0.08em] text-[#B4532A]">{{
              copy.hero.mock.label
            }}</span>
            <h3 class="m-0 text-[26px]">{{ copy.hero.mock.title }}</h3>
            <div class="flex flex-col gap-3 text-[15px]">
              <div
                v-for="(item, index) in copy.hero.mock.menu"
                :key="item.name"
                class="flex justify-between gap-3"
                :class="
                  index < copy.hero.mock.menu.length - 1
                    ? 'border-b border-dashed border-[#E4E1D8] pb-3'
                    : ''
                "
              >
                <span>{{ item.name }}</span>
                <strong>{{ item.price }}</strong>
              </div>
            </div>
            <span
              class="mt-2 self-start rounded-full bg-brand-ink px-[18px] py-2.5 text-sm font-semibold text-white"
            >
              {{ copy.hero.mock.book }}
            </span>
          </div>
        </div>

        <div
          class="floaty absolute bottom-0 left-0 hidden h-[380px] w-[210px] rounded-[34px] bg-brand-ink p-2.5 shadow-[0_30px_60px_rgb(18_21_28/0.25)] sm:block"
        >
          <div class="flex h-full flex-col gap-3 rounded-[26px] bg-white px-4 py-[22px]">
            <span class="text-[11px] font-bold tracking-[0.06em] text-brand-muted">{{
              copy.hero.mock.admin
            }}</span>
            <strong class="font-heading text-[17px]">{{ copy.hero.mock.edit }}</strong>
            <div class="rounded-[10px] border-[1.5px] border-brand px-2.5 py-2 text-xs">
              {{ copy.hero.mock.editItem }}
            </div>
            <div
              class="rounded-[10px] border border-[#E4E1D8] px-2.5 py-2 text-xs text-brand-muted"
            >
              {{ copy.hero.mock.editPrice }}
            </div>
            <div
              class="rounded-[10px] border border-[#E4E1D8] px-2.5 py-2 text-xs text-brand-muted"
            >
              {{ copy.hero.mock.add }}
            </div>
            <span
              class="mt-auto rounded-[10px] bg-brand py-2.5 text-center text-[13px] font-semibold text-white"
            >
              {{ copy.hero.mock.save }}
            </span>
          </div>
        </div>

        <div
          class="absolute bottom-6 right-6 flex items-center gap-2.5 rounded-2xl bg-brand-accent px-[18px] py-3.5 text-sm font-semibold text-brand-ink shadow-[0_16px_32px_rgb(18_21_28/0.15)]"
        >
          <svg
            class="size-[18px]"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <path d="M20 6 9 17l-5-5" />
          </svg>
          {{ copy.hero.mock.notification }}
        </div>
      </div>
    </div>
  </section>
</template>
