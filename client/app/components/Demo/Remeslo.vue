<script setup lang="ts">
import { computed, ref } from 'vue';
import type { DemoDefinition } from '~/../app/composables/useDemos';
import { useStockImages } from '~/../app/composables/useStockImages';

const props = defineProps<{ demo: DemoDefinition }>();
const telHref = computed(() => `tel:${props.demo.phone.replace(/\s/g, '')}`);
const ph = useStockImages().get('remeslo');

const services = [
  {
    icon: 'electrical_services',
    title: 'Elektroinstalace',
    text: 'Kompletní elektroinstalace novostaveb i rekonstrukce — rozvaděče, zásuvky, světla i datové rozvody.',
  },
  {
    icon: 'plumbing',
    title: 'Voda a odpady',
    text: 'Rozvody vody a odpadů, výměna baterií, umyvadel, WC i připojení myček a praček.',
  },
  {
    icon: 'mode_heat',
    title: 'Topení a kotle',
    text: 'Montáž a servis kotlů, radiátorů a podlahového vytápění. Postaráme se i o pravidelný servis.',
  },
  {
    icon: 'emergency',
    title: 'Havarijní servis 24/7',
    text: 'Prasklá voda nebo výpadek proudu? Přijedeme co nejdříve — i o víkendu a svátcích.',
  },
  {
    icon: 'solar_power',
    title: 'Chytrá domácnost & FVE',
    text: 'Chytré vypínače, termostaty a fotovoltaika na klíč. Ušetříte energii i starosti.',
  },
  {
    icon: 'fact_check',
    title: 'Revize a certifikace',
    text: 'Revize elektro i plynu s platnou zprávou pro pojišťovnu, kolaudaci i klidný spánek.',
  },
];

const chooseFeatures = [
  'Certifikovaní elektrikáři a instalatéři',
  'Revizní technik pro elektro i plyn',
  'Doprava a cenová nabídka zdarma',
  'Záruka na práci i materiál',
];

const pricing = [
  {
    name: 'Drobné opravy',
    price: 'od 490 Kč',
    desc: 'Pro rychlé opravy a jednotlivé úkony u vás doma.',
    featured: false,
    features: [
      'Výjezd technika',
      'Oprava do jedné hodiny',
      'Drobný spojovací materiál',
      'Cena známá předem',
    ],
  },
  {
    name: 'Montáž & instalace',
    price: 'od 2 900 Kč',
    desc: 'Nejčastější volba pro byty, domy i provozovny.',
    featured: true,
    features: [
      'Elektro, voda i topení',
      'Montáž zařízení a rozvodů',
      'Odzkoušení a předání',
      'Úklid pracoviště',
      'Záruka na práci i materiál',
    ],
  },
  {
    name: 'Rekonstrukce',
    price: 'od 12 900 Kč',
    desc: 'Kompletní rekonstrukce rozvodů na klíč.',
    featured: false,
    features: [
      'Vše z Montáže',
      'Nové rozvody elektro i vody',
      'Rozvaděč a jištění',
      'Revizní zpráva',
      'Následný servis',
    ],
  },
];

const blogPosts = [
  {
    title: 'Jak poznat, že potřebujete nový rozvaděč',
    category: 'Elektro',
    date: '14. ledna 2025',
    image: ph.blog[0],
  },
  {
    title: 'Kapající kohoutek: kdy stačí těsnění a kdy výměna',
    category: 'Voda',
    date: '3. února 2025',
    image: ph.blog[1],
  },
  {
    title: 'Vyplatí se fotovoltaika v roce 2025?',
    category: 'Úspory',
    date: '26. února 2025',
    image: ph.blog[2],
  },
];

// Before / After comparison slider
const pos = ref(55);

const guarantees = [
  { icon: 'request_quote', title: 'Cena předem', text: 'Písemně, než začneme.' },
  { icon: 'schedule', title: 'Havárie do 2 hodin', text: 'Ostatní do 3 pracovních dnů.' },
  { icon: 'verified', title: 'Záruka 3 roky', text: 'Na práci i materiál.' },
  { icon: 'cleaning_services', title: 'Uklizeno po nás', text: 'Zakrýváme, vysáváme, odvážíme.' },
];

const steps = [
  {
    title: 'Zavoláte nebo napíšete',
    text: 'Popíšete problém, klidně pošlete fotku. Ozveme se ještě ten den.',
  },
  {
    title: 'Prohlídka a pevná cena',
    text: 'Přijedeme, změříme a pošleme rozpočet. Prohlídka je zdarma.',
  },
  {
    title: 'Práce v domluvený den',
    text: 'Dorazíme včas, s materiálem. Pracoviště zakryjeme a po sobě uklidíme.',
  },
  {
    title: 'Předání a revize',
    text: 'Vše odzkoušíme, předáme dokumentaci a u elektra i revizní zprávu.',
  },
];

const areas = [
  'Brno-město',
  'Brno-venkov',
  'Kuřim',
  'Šlapanice',
  'Modřice',
  'Rosice',
  'Tišnov',
  'Blansko',
  'Vyškov',
  'Slavkov u Brna',
];
</script>

<template>
  <div class="bg-brand-cream text-brand-ink">
    <!-- 1. HERO -->
    <section class="relative overflow-hidden">
      <div
        class="container-x grid gap-12 pb-16 pt-32 lg:grid-cols-12 lg:items-center lg:pb-24 lg:pt-44"
      >
        <div class="lg:col-span-6">
          <p
            class="reveal inline-flex items-center gap-2 rounded-full bg-brand-dark px-4 py-2 text-sm font-semibold text-white"
          >
            <span class="relative flex size-2">
              <span
                class="absolute inline-flex size-full animate-ping rounded-full bg-brand-accent opacity-75"
              />
              <span class="relative inline-flex size-2 rounded-full bg-brand-accent" />
            </span>
            Dnes ještě volné termíny · Brno a okolí
          </p>
          <h1 class="font-wide reveal mt-7 text-5xl leading-[0.98] sm:text-6xl lg:text-[76px]">
            Elektřina, voda, topení.
            <span class="text-brand">Jeden telefon.</span>
          </h1>
          <p class="reveal mt-7 max-w-xl text-lg leading-relaxed text-brand-muted">
            Elektrikáři a instalatéři pod jednou střechou. Od kapajícího kohoutku po kompletní
            rekonstrukci — s cenou předem a zárukou 3 roky.
          </p>
          <div class="reveal mt-9 flex flex-wrap gap-3">
            <a
              href="#contact"
              class="inline-flex items-center gap-2 rounded-xl bg-brand px-7 py-4 font-bold text-white transition-colors hover:bg-brand-dark"
            >
              Nezávazná poptávka
              <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
            <a
              :href="telHref"
              class="inline-flex items-center gap-3 rounded-xl bg-white px-6 py-4 font-bold ring-1 ring-inset ring-brand-ink/15 transition-colors hover:ring-brand-ink"
            >
              <span class="material-symbols-outlined text-brand">call</span>
              {{ demo.phone }}
            </a>
          </div>
          <div class="reveal mt-10 flex items-center gap-4 text-sm">
            <div class="flex text-brand-accent">
              <span
                v-for="n in 5"
                :key="n"
                class="material-symbols-outlined text-[20px]"
                style="font-variation-settings: 'FILL' 1"
                aria-hidden="true"
                >star</span
              >
            </div>
            <p class="text-brand-muted">
              <strong class="text-brand-ink">4,9 z 5</strong> · přes 3 500 dokončených zakázek
            </p>
          </div>
        </div>

        <div class="reveal relative lg:col-span-6">
          <img
            :src="ph.hero"
            alt="Řemeslníci při práci"
            class="aspect-[4/5] w-full rounded-3xl object-cover sm:aspect-[5/4] lg:aspect-[4/5]"
          />
          <!-- Havarijní karta -->
          <a
            :href="telHref"
            class="absolute -bottom-6 left-4 right-4 flex items-center gap-4 rounded-2xl bg-brand-accent p-5 text-brand-dark shadow-xl transition-transform hover:-translate-y-0.5 sm:left-auto sm:right-6 sm:w-80 lg:-left-10 lg:right-auto"
          >
            <span
              class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-dark text-brand-accent"
            >
              <span class="material-symbols-outlined">emergency</span>
            </span>
            <span>
              <span class="block text-sm font-semibold">Havárie? Nonstop linka</span>
              <span class="block text-xl font-extrabold">{{ demo.phone }}</span>
            </span>
          </a>
          <div
            class="absolute right-4 top-4 rounded-2xl bg-white/95 px-5 py-4 shadow-lg backdrop-blur"
          >
            <p class="font-wide text-3xl font-extrabold leading-none">
              <ThemeCounter :to="15" /> let
            </p>
            <p class="mt-1 text-sm text-brand-muted">v oboru</p>
          </div>
        </div>
      </div>

      <!-- Záruky -->
      <div class="border-y border-brand-ink/10 bg-white">
        <div class="container-x grid grid-cols-2 lg:grid-cols-4">
          <div
            v-for="(g, i) in guarantees"
            :key="g.title"
            class="reveal flex items-start gap-4 py-7"
            :class="[
              i % 2 === 1 ? 'pl-5 lg:pl-0' : '',
              i > 0 ? 'lg:border-l lg:border-brand-ink/10 lg:pl-8' : '',
            ]"
          >
            <span class="material-symbols-outlined text-[28px] text-brand">{{ g.icon }}</span>
            <div>
              <p class="font-bold">{{ g.title }}</p>
              <p class="mt-0.5 text-sm text-brand-muted">{{ g.text }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. SLUŽBY -->
    <section class="py-24 lg:py-28">
      <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
          <div class="max-w-2xl">
            <p class="reveal text-sm font-bold uppercase tracking-[0.18em] text-brand">Služby</p>
            <h2 class="reveal mt-4 text-4xl leading-[1.05] sm:text-5xl">
              Všechno kolem domu i firmy
            </h2>
          </div>
          <p class="reveal max-w-sm text-brand-muted">
            Od zásuvky po kotel. Nemusíte shánět tři firmy — domluvíte se s námi a je hotovo.
          </p>
        </div>

        <div
          class="mt-14 grid gap-px overflow-hidden rounded-3xl bg-brand-ink/10 sm:grid-cols-2 lg:grid-cols-3"
        >
          <article
            v-for="(s, i) in services"
            :key="s.title"
            class="reveal group relative flex flex-col p-8 transition-colors"
            :class="
              s.icon === 'emergency'
                ? 'bg-brand-dark text-white'
                : 'bg-white hover:bg-brand-soft/60'
            "
          >
            <div class="flex items-start justify-between">
              <span
                class="flex size-14 items-center justify-center rounded-2xl"
                :class="
                  s.icon === 'emergency'
                    ? 'bg-brand-accent text-brand-dark'
                    : 'bg-brand-cream text-brand'
                "
              >
                <span class="material-symbols-outlined text-[30px]">{{ s.icon }}</span>
              </span>
              <span
                class="font-wide text-sm font-bold"
                :class="s.icon === 'emergency' ? 'text-white/40' : 'text-brand-ink/30'"
                >{{ String(i + 1).padStart(2, '0') }}</span
              >
            </div>
            <h3 class="mt-8 text-2xl" :class="s.icon === 'emergency' ? 'text-white' : ''">
              {{ s.title }}
            </h3>
            <p
              class="mt-3 leading-relaxed"
              :class="s.icon === 'emergency' ? 'text-white/70' : 'text-brand-muted'"
            >
              {{ s.text }}
            </p>
            <NuxtLink
              :to="`/demo/${demo.slug}/sluzby`"
              class="mt-6 inline-flex items-center gap-1.5 text-sm font-bold"
              :class="s.icon === 'emergency' ? 'text-brand-accent' : 'text-brand'"
            >
              Více o službě
              <span
                class="material-symbols-outlined text-[18px] transition-transform group-hover:translate-x-1"
                >arrow_forward</span
              >
            </NuxtLink>
          </article>
        </div>
      </div>
    </section>

    <!-- 3. JAK TO PROBÍHÁ -->
    <section class="bg-brand-dark py-24 text-white lg:py-28">
      <div class="container-x">
        <div class="grid gap-14 lg:grid-cols-12">
          <div class="lg:col-span-5">
            <p class="reveal text-sm font-bold uppercase tracking-[0.18em] text-brand-accent">
              Jak to probíhá
            </p>
            <h2 class="reveal mt-4 text-4xl leading-[1.05] text-white sm:text-5xl">
              Bez překvapení. Od telefonu po předání.
            </h2>
            <ul class="reveal mt-10 space-y-3">
              <li
                v-for="f in chooseFeatures"
                :key="f"
                class="flex items-center gap-3 text-white/80"
              >
                <span class="material-symbols-outlined text-[22px] text-brand-accent"
                  >check_circle</span
                >
                {{ f }}
              </li>
            </ul>
            <img
              :src="ph.choose"
              alt="Instalatérská práce"
              class="reveal mt-10 hidden aspect-[16/10] w-full rounded-2xl object-cover lg:block"
              loading="lazy"
            />
          </div>

          <ol class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
            <li
              v-for="(st, i) in steps"
              :key="st.title"
              class="reveal flex flex-col rounded-2xl bg-white/[0.06] p-7 ring-1 ring-inset ring-white/10"
            >
              <span class="font-wide text-5xl font-extrabold text-brand-accent">{{ i + 1 }}</span>
              <h3 class="mt-6 text-xl text-white">{{ st.title }}</h3>
              <p class="mt-2 leading-relaxed text-white/65">{{ st.text }}</p>
            </li>
            <li class="reveal rounded-2xl bg-brand p-7 sm:col-span-2">
              <div class="flex flex-wrap items-center justify-between gap-5">
                <div>
                  <h3 class="text-2xl text-white">Prohlídka a rozpočet zdarma</h3>
                  <p class="mt-1 text-white/80">Platíte až za odvedenou práci.</p>
                </div>
                <a
                  href="#contact"
                  class="inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 font-bold text-brand-ink transition-colors hover:bg-brand-dark hover:text-white"
                >
                  Domluvit prohlídku
                  <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </a>
              </div>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- 4. PŘED A PO -->
    <section class="py-24 lg:py-28">
      <div class="container-x">
        <div class="grid items-center gap-14 lg:grid-cols-12">
          <div class="lg:col-span-4">
            <p class="reveal text-sm font-bold uppercase tracking-[0.18em] text-brand">Před a po</p>
            <h2 class="reveal mt-4 text-4xl leading-[1.05] sm:text-5xl">Výsledek mluví za nás</h2>
            <p class="reveal mt-6 text-lg leading-relaxed text-brand-muted">
              Rozvaděč v rodinném domě v Kuřimi: z plastové krabice z 80. let na nový rozvaděč s
              proudovými chrániči a přepěťovou ochranou. Hotovo za jeden den.
            </p>
            <NuxtLink
              :to="`/demo/${demo.slug}/reference`"
              class="reveal mt-8 inline-flex items-center gap-2 font-bold text-brand"
            >
              Další reference
              <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </NuxtLink>
          </div>

          <div class="reveal lg:col-span-8">
            <div class="relative aspect-[16/10] overflow-hidden rounded-3xl">
              <img
                :src="ph.work[0]"
                alt="Stav před zásahem"
                class="absolute inset-0 size-full object-cover"
                loading="lazy"
              />
              <img
                :src="ph.work[1]"
                alt="Stav po zásahu"
                class="absolute inset-0 size-full object-cover"
                :style="{ clipPath: `inset(0 ${100 - pos}% 0 0)` }"
                loading="lazy"
              />
              <span
                class="absolute left-4 top-4 rounded-lg bg-brand-dark px-3 py-1.5 text-xs font-bold text-white"
                >Po</span
              >
              <span
                class="absolute right-4 top-4 rounded-lg bg-white px-3 py-1.5 text-xs font-bold text-brand-ink"
                >Před</span
              >
              <span
                class="pointer-events-none absolute inset-y-0 w-1 -translate-x-1/2 bg-brand-accent"
                :style="{ left: `${pos}%` }"
              >
                <span
                  class="absolute left-1/2 top-1/2 flex size-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-brand-accent text-brand-dark shadow-lg"
                >
                  <span class="material-symbols-outlined">code</span>
                </span>
              </span>
              <input
                v-model.number="pos"
                type="range"
                min="0"
                max="100"
                aria-label="Porovnat stav před a po"
                class="absolute inset-0 size-full cursor-ew-resize opacity-0"
              />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 5. CENÍK -->
    <section class="bg-white py-24 lg:py-28">
      <div class="container-x">
        <div class="mx-auto max-w-2xl text-center">
          <p class="reveal text-sm font-bold uppercase tracking-[0.18em] text-brand">
            Orientační ceník
          </p>
          <h2 class="reveal mt-4 text-4xl leading-[1.05] sm:text-5xl">Férové ceny, žádné triky</h2>
          <p class="reveal mt-5 text-lg text-brand-muted">
            Přesnou cenu vždy potvrdíme písemně po prohlídce nebo podle fotek.
          </p>
        </div>

        <div class="mt-14 grid items-stretch gap-6 lg:grid-cols-3">
          <div
            v-for="p in pricing"
            :key="p.name"
            class="reveal relative flex flex-col rounded-3xl p-8"
            :class="p.featured ? 'bg-brand-dark text-white' : 'bg-brand-cream'"
          >
            <span
              v-if="p.featured"
              class="absolute right-6 top-6 rounded-full bg-brand-accent px-3 py-1 text-xs font-bold text-brand-dark"
              >Nejčastější</span
            >
            <h3 class="text-xl" :class="p.featured ? 'text-white' : ''">{{ p.name }}</h3>
            <p class="mt-2 text-sm" :class="p.featured ? 'text-white/65' : 'text-brand-muted'">
              {{ p.desc }}
            </p>
            <p
              class="font-wide mt-8 text-4xl font-extrabold"
              :class="p.featured ? 'text-brand-accent' : 'text-brand-ink'"
            >
              {{ p.price }}
            </p>
            <ul
              class="mt-8 flex-1 space-y-3 border-t pt-8"
              :class="p.featured ? 'border-white/10' : 'border-brand-ink/10'"
            >
              <li
                v-for="feat in p.features"
                :key="feat"
                class="flex items-center gap-3 text-[15px]"
              >
                <span
                  class="material-symbols-outlined text-[20px]"
                  :class="p.featured ? 'text-brand-accent' : 'text-brand'"
                  >check</span
                >
                <span :class="p.featured ? 'text-white/85' : ''">{{ feat }}</span>
              </li>
            </ul>
            <a
              href="#contact"
              class="mt-8 inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3.5 font-bold transition-colors"
              :class="
                p.featured
                  ? 'bg-brand text-white hover:bg-white hover:text-brand-ink'
                  : 'bg-white text-brand-ink ring-1 ring-inset ring-brand-ink/15 hover:ring-brand-ink'
              "
            >
              Poptat
              <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. KDE PŮSOBÍME + HAVARIJNÍ PÁS -->
    <section class="py-24 lg:py-28">
      <div class="container-x">
        <div class="grid gap-6 lg:grid-cols-12">
          <div class="reveal rounded-3xl bg-white p-8 sm:p-10 lg:col-span-7">
            <p class="text-sm font-bold uppercase tracking-[0.18em] text-brand">Kde působíme</p>
            <h2 class="mt-4 text-3xl leading-[1.1] sm:text-4xl">Brno a okolí do 40 km</h2>
            <p class="mt-4 text-brand-muted">
              Doprava v rámci Brna je zdarma, okolí účtujeme 12 Kč/km.
            </p>
            <ul class="mt-8 flex flex-wrap gap-2">
              <li
                v-for="a in areas"
                :key="a"
                class="rounded-full bg-brand-cream px-4 py-2 text-sm font-semibold"
              >
                {{ a }}
              </li>
            </ul>
          </div>
          <a
            :href="telHref"
            class="reveal group relative flex flex-col justify-between overflow-hidden rounded-3xl bg-brand-accent p-8 text-brand-dark sm:p-10 lg:col-span-5"
          >
            <span class="material-symbols-outlined text-[44px]">emergency</span>
            <div class="mt-10">
              <h2 class="text-3xl leading-[1.1] sm:text-4xl">Teče voda nebo vypadl proud?</h2>
              <p class="mt-3 font-medium">Nonstop pohotovost, i o víkendu a svátcích.</p>
              <p class="font-wide mt-6 flex items-center gap-3 text-3xl font-extrabold">
                {{ demo.phone }}
                <span
                  class="material-symbols-outlined transition-transform group-hover:translate-x-1"
                  >arrow_forward</span
                >
              </p>
            </div>
          </a>
        </div>
      </div>
    </section>

    <!-- 7. BLOG -->
    <section class="bg-white py-24 lg:py-28">
      <div class="container-x">
        <div class="flex flex-wrap items-end justify-between gap-6">
          <div>
            <p class="reveal text-sm font-bold uppercase tracking-[0.18em] text-brand">Poradna</p>
            <h2 class="reveal mt-4 text-4xl leading-[1.05] sm:text-5xl">Rady a tipy pro váš dům</h2>
          </div>
          <NuxtLink
            :to="`/demo/${demo.slug}/blog`"
            class="reveal inline-flex items-center gap-2 font-bold text-brand"
          >
            Všechny články
            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
          </NuxtLink>
        </div>
        <div class="mt-12 grid gap-8 md:grid-cols-3">
          <NuxtLink
            v-for="post in blogPosts"
            :key="post.title"
            :to="`/demo/${demo.slug}/blog`"
            class="reveal group"
          >
            <div class="overflow-hidden rounded-2xl">
              <img
                :src="post.image"
                :alt="post.title"
                class="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-105"
                loading="lazy"
              />
            </div>
            <p class="mt-5 flex items-center gap-3 text-sm">
              <span class="rounded-md bg-brand-soft px-2 py-0.5 font-bold text-brand">{{
                post.category
              }}</span>
              <span class="text-brand-muted">{{ post.date }}</span>
            </p>
            <h3 class="mt-3 text-xl leading-snug group-hover:text-brand">{{ post.title }}</h3>
          </NuxtLink>
        </div>
      </div>
    </section>

    <!-- 8. KONTAKT -->
    <div class="bg-white">
      <ThemeSectionContact
        :demo="demo"
        subtitle="Kontakt"
        title="Pojďme naplánovat vaši zakázku"
        text="Napište, co potřebujete a kde. Ozveme se ještě dnes s termínem prohlídky."
      />
    </div>
  </div>
</template>
