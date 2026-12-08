<script setup lang="ts">
import { computed, ref } from 'vue';
import type { DemoDefinition } from '~/../app/composables/useDemos';
import { useRestaurantContent } from '~/../app/composables/useRestaurantContent';
import { useStockImages } from '~/../app/composables/useStockImages';

const props = defineProps<{ demo: DemoDefinition }>();
const ph = useStockImages().get('restaurant');
const { menu, specials, dishes } = useRestaurantContent();

const base = computed(() => `/demo/${props.demo.slug}`);
const telHref = computed(() => `tel:${props.demo.phone.replace(/\s/g, '')}`);

const activeCat = ref(menu[0].key);
const activeMenu = computed(() => menu.find((c) => c.key === activeCat.value) ?? menu[0]);

// Dnešní otevírací doba pro lištu v hero
const HOURS = [
  '11:00–22:00',
  '11:00–23:00',
  '11:00–23:00',
  '11:00–23:00',
  '11:00–23:00',
  '11:00–24:00',
  '11:00–24:00',
];
const todayHours = HOURS[new Date().getDay()];

const facts = [
  { value: '35', label: 'let v Michalské ulici' },
  { value: '120+', label: 'vín ve vlastním sklepě' },
  { value: '4×', label: 'ročně nové sezónní menu' },
];
</script>

<template>
  <div class="bg-brand-cream text-brand-ink">
    <!-- 1. HERO — fotografie přes celou plochu, text dole -->
    <section class="relative flex min-h-[100svh] flex-col overflow-hidden bg-brand-dark text-white">
      <ThemeParallax :image="ph.hero" :speed="0.18">
        <div class="absolute inset-0 bg-brand-dark/35" />
        <div
          class="absolute inset-0 bg-gradient-to-t from-brand-dark via-brand-dark/50 to-brand-dark/20"
        />
      </ThemeParallax>

      <div class="container-x relative z-10 flex flex-1 flex-col justify-end pb-12 pt-40">
        <div class="grid items-end gap-10 lg:grid-cols-12">
          <div class="lg:col-span-8">
            <p class="reveal flex items-center gap-3 text-sm font-medium text-white/75">
              <span class="h-px w-10 bg-brand" />
              {{ demo.tagline }} · Praha 1
            </p>
            <h1 class="reveal mt-6 text-[52px] font-light text-white sm:text-7xl lg:text-[104px]">
              Sezónní kuchyně,<br />
              <em class="font-normal italic text-brand">která má čas.</em>
            </h1>
          </div>
          <div class="reveal lg:col-span-4 lg:pb-4">
            <p class="text-lg leading-relaxed text-white/75">
              Vaříme z toho, co právě roste u farmářů v okolí Prahy. Ke každému talíři najdeme víno
              z našeho sklepa.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
              <NuxtLink
                :to="`${base}/kontakt`"
                class="inline-flex items-center gap-2 rounded-full bg-brand px-7 py-3.5 font-semibold text-white transition-colors hover:bg-white hover:text-brand-ink"
              >
                Rezervovat stůl
                <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
              </NuxtLink>
              <NuxtLink
                :to="`${base}/menu`"
                class="inline-flex items-center rounded-full px-7 py-3.5 font-semibold text-white ring-1 ring-inset ring-white/40 transition-colors hover:bg-white/10"
              >
                Prohlédnout menu
              </NuxtLink>
            </div>
          </div>
        </div>

        <!-- Info lišta -->
        <dl
          class="reveal mt-16 grid grid-cols-2 gap-y-6 border-t border-white/15 pt-6 text-sm lg:grid-cols-4"
        >
          <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-brand">schedule</span>
            <div>
              <dt class="text-white/55">Dnes otevřeno</dt>
              <dd class="font-medium">{{ todayHours }}</dd>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-brand">location_on</span>
            <div>
              <dt class="text-white/55">Adresa</dt>
              <dd class="font-medium">{{ demo.address }}</dd>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-brand">call</span>
            <div>
              <dt class="text-white/55">Rezervace</dt>
              <dd class="font-medium">
                <a :href="telHref" class="hover:text-brand">{{ demo.phone }}</a>
              </dd>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-brand">workspace_premium</span>
            <div>
              <dt class="text-white/55">Ocenění</dt>
              <dd class="font-medium">Bib Gourmand 2023</dd>
            </div>
          </div>
        </dl>
      </div>
    </section>

    <!-- 2. O NÁS — editoriální úvod -->
    <section class="py-24 lg:py-32">
      <div class="container-x">
        <div class="grid gap-14 lg:grid-cols-12">
          <div class="lg:col-span-7">
            <p class="reveal text-sm font-semibold uppercase tracking-[0.2em] text-brand">
              O restauraci
            </p>
            <p
              class="font-serif-display reveal mt-6 text-3xl font-light leading-[1.25] tracking-tight sm:text-4xl lg:text-[44px]"
            >
              Savoria je malá restaurace v srdci Starého Města. Žádné velké gesto, jen
              <em class="italic text-brand">poctivé řemeslo</em>, suroviny od lidí, které známe
              jménem, a servis, u kterého nikam nespěcháte.
            </p>
            <div class="reveal mt-10 flex flex-wrap items-center gap-6">
              <NuxtLink
                :to="`${base}/o-nas`"
                class="group inline-flex items-center gap-2 font-semibold text-brand-ink"
              >
                Náš příběh
                <span
                  class="material-symbols-outlined text-[20px] text-brand transition-transform group-hover:translate-x-1"
                  >arrow_forward</span
                >
              </NuxtLink>
              <NuxtLink
                :to="`${base}/kuchari`"
                class="group inline-flex items-center gap-2 font-semibold text-brand-ink"
              >
                Kdo u nás vaří
                <span
                  class="material-symbols-outlined text-[20px] text-brand transition-transform group-hover:translate-x-1"
                  >arrow_forward</span
                >
              </NuxtLink>
            </div>
          </div>

          <dl class="reveal grid content-end gap-8 lg:col-span-4 lg:col-start-9">
            <div v-for="f in facts" :key="f.label" class="border-t border-brand-ink/15 pt-5">
              <dt class="sr-only">{{ f.label }}</dt>
              <dd class="font-serif-display text-5xl font-light text-brand-ink">{{ f.value }}</dd>
              <dd class="mt-1 text-brand-muted">{{ f.label }}</dd>
            </div>
          </dl>
        </div>

        <!-- Fotky -->
        <div class="mt-20 grid gap-5 sm:grid-cols-12">
          <figure class="reveal sm:col-span-7">
            <img
              :src="ph.aboutMain"
              alt="Servírovaný pokrm"
              class="aspect-[4/3] w-full rounded-2xl object-cover"
              loading="lazy"
            />
          </figure>
          <figure class="reveal sm:col-span-5 sm:mt-24">
            <img
              :src="ph.aboutSecondary"
              alt="Kuchař při přípravě"
              class="aspect-[4/5] w-full rounded-2xl object-cover"
              loading="lazy"
            />
            <figcaption class="mt-4 text-sm text-brand-muted">
              Kuchyně je otevřená do sálu — uvidíte, jak se váš talíř skládá.
            </figcaption>
          </figure>
        </div>
      </div>
    </section>

    <!-- 3. MENU — typografický lístek s fotkou -->
    <section class="bg-brand-soft py-24 lg:py-32">
      <div class="container-x">
        <div class="grid gap-14 lg:grid-cols-12">
          <div class="relative lg:col-span-5">
            <div class="lg:sticky lg:top-28">
              <img
                :src="ph.choose"
                alt="Prostřený stůl"
                class="aspect-[4/5] w-full rounded-2xl object-cover"
                loading="lazy"
              />
              <div
                class="absolute bottom-5 left-5 right-5 rounded-xl bg-brand-cream/95 p-5 shadow-lg backdrop-blur lg:bottom-5"
              >
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand">
                  Polední menu
                </p>
                <p class="mt-1 flex items-baseline justify-between gap-4">
                  <span class="font-serif-display text-xl">Po–Pá 11:30–14:30</span>
                  <span class="font-semibold">od 189 Kč</span>
                </p>
              </div>
            </div>
          </div>

          <div class="lg:col-span-7">
            <p class="reveal text-sm font-semibold uppercase tracking-[0.2em] text-brand">
              Jídelní lístek
            </p>
            <h2 class="reveal mt-4 text-5xl sm:text-6xl">Co se teď vaří</h2>

            <div
              class="reveal -mx-1 mt-10 flex gap-x-7 overflow-x-auto border-b border-brand-ink/15 px-1"
              style="scrollbar-width: none"
              role="tablist"
              aria-label="Kategorie menu"
            >
              <button
                v-for="cat in menu"
                :key="cat.key"
                type="button"
                role="tab"
                :aria-selected="activeCat === cat.key"
                class="-mb-px shrink-0 whitespace-nowrap border-b-2 pb-3 text-[15px] font-semibold transition-colors"
                :class="
                  activeCat === cat.key
                    ? 'border-brand text-brand-ink'
                    : 'border-transparent text-brand-muted hover:text-brand-ink'
                "
                @click="activeCat = cat.key"
              >
                {{ cat.label }}
              </button>
            </div>

            <ul class="mt-4 divide-y divide-brand-ink/10" role="tabpanel">
              <li v-for="item in activeMenu.items" :key="item.name" class="py-6">
                <div class="flex items-baseline gap-4">
                  <h3 class="text-2xl">{{ item.name }}</h3>
                  <span
                    class="min-w-6 flex-1 translate-y-[-5px] border-b border-dotted border-brand-ink/30"
                    aria-hidden="true"
                  />
                  <span class="shrink-0 font-semibold tabular-nums">{{ item.price }}</span>
                </div>
                <p class="mt-1.5 text-brand-muted">{{ item.desc }}</p>
              </li>
            </ul>

            <NuxtLink
              :to="`${base}/menu`"
              class="mt-8 inline-flex items-center gap-2 rounded-full bg-brand-dark px-7 py-3.5 font-semibold text-white transition-colors hover:bg-brand"
            >
              Celý jídelní lístek
              <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </NuxtLink>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. NEJOBLÍBENĚJŠÍ — bento mřížka -->
    <section class="py-24 lg:py-32">
      <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
          <div>
            <p class="reveal text-sm font-semibold uppercase tracking-[0.2em] text-brand">
              Speciality
            </p>
            <h2 class="reveal mt-4 max-w-2xl text-5xl sm:text-6xl">
              Na tohle se k nám hosté vracejí
            </h2>
          </div>
          <NuxtLink
            :to="`${base}/galerie`"
            class="reveal group inline-flex items-center gap-2 font-semibold"
          >
            Galerie
            <span
              class="material-symbols-outlined text-[20px] text-brand transition-transform group-hover:translate-x-1"
              >arrow_forward</span
            >
          </NuxtLink>
        </div>

        <div class="mt-14 grid auto-rows-[260px] gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <article
            v-for="(dish, i) in dishes.slice(0, 5)"
            :key="dish.name"
            class="reveal group relative overflow-hidden rounded-2xl bg-brand-dark"
            :class="i === 0 ? 'sm:col-span-2 sm:row-span-2' : ''"
          >
            <img
              :src="dish.image"
              :alt="dish.name"
              class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-105"
              loading="lazy"
            />
            <div
              class="absolute inset-0 bg-gradient-to-t from-brand-dark/85 via-brand-dark/10 to-transparent"
            />
            <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-6">
              <div>
                <h3 class="text-white" :class="i === 0 ? 'text-4xl' : 'text-[22px] leading-tight'">
                  {{ dish.name }}
                </h3>
                <p v-if="i === 0" class="mt-1 text-sm text-white/70">{{ dish.ingredients }}</p>
              </div>
              <span
                class="shrink-0 rounded-full bg-brand-cream px-3 py-1 text-sm font-semibold text-brand-ink"
                >{{ dish.price }}</span
              >
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- 5. DOPORUČENÍ ŠÉFKUCHAŘE — tmavá sekce -->
    <section class="bg-brand-dark py-24 text-white lg:py-32">
      <div class="container-x">
        <div class="grid gap-14 lg:grid-cols-12">
          <div class="lg:col-span-4">
            <p class="reveal text-sm font-semibold uppercase tracking-[0.2em] text-brand">
              Tento týden
            </p>
            <h2 class="reveal mt-4 text-5xl text-white sm:text-6xl">
              Šéfkuchař <em class="italic text-brand">doporučuje</em>
            </h2>
            <p class="reveal mt-6 text-lg leading-relaxed text-white/65">
              Krátká nabídka z toho nejlepšího, co nám tento týden dovezli. Jakmile dojde, dojde.
            </p>
          </div>

          <ul
            class="divide-y divide-white/10 border-y border-white/10 lg:col-span-7 lg:col-start-6"
          >
            <li
              v-for="s in specials"
              :key="s.name"
              class="reveal group flex items-center gap-4 py-6 sm:gap-6"
            >
              <img
                :src="s.image"
                :alt="s.name"
                class="size-20 shrink-0 rounded-xl object-cover sm:size-28"
                loading="lazy"
              />
              <div class="min-w-0 flex-1">
                <h3 class="text-xl text-white sm:text-3xl">{{ s.name }}</h3>
                <p class="mt-1 text-sm text-white/55 sm:text-base">{{ s.ingredients }}</p>
              </div>
              <div class="shrink-0 text-right">
                <p v-if="s.oldPrice" class="text-sm text-white/40 line-through">
                  {{ s.oldPrice }}
                </p>
                <p class="text-xl font-semibold text-brand">{{ s.price }}</p>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </section>

    <!-- 6. REFERENCE -->
    <section class="py-24 lg:py-32">
      <div class="container-x">
        <figure class="reveal mx-auto max-w-4xl text-center">
          <div class="flex justify-center gap-1 text-brand" aria-label="Hodnocení 5 z 5">
            <span
              v-for="n in 5"
              :key="n"
              class="material-symbols-outlined"
              style="font-variation-settings: 'FILL' 1"
              aria-hidden="true"
              >star</span
            >
          </div>
          <blockquote
            class="font-serif-display mt-8 text-3xl font-light leading-snug tracking-tight sm:text-[42px]"
          >
            „Přišli jsme na jednu večeři a od té doby slavíme každé výročí tady. Tatarák, víno,
            obsluha — všechno sedí.“
          </blockquote>
          <figcaption class="mt-8 text-brand-muted">
            <span class="font-semibold text-brand-ink">Hana a Petr</span> · hosté od roku 2019
          </figcaption>
        </figure>
      </div>
    </section>

    <!-- 7. REZERVACE -->
    <div class="bg-brand-soft">
      <ThemeSectionReservation
        :demo="props.demo"
        subtitle="Rezervace"
        title="Rezervujte si stůl"
        text="Vyberte den, počet osob a čas — volné stoly vidíte hned a rezervaci máte za minutu."
      />
    </div>
  </div>
</template>
