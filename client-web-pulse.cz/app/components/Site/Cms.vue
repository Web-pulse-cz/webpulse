<script setup lang="ts">
const BENEFITS = [
  'Česky, srozumitelně, i v tmavém režimu',
  'Více poboček nebo webů pod jedním účtem',
  'Zaškolení při předání v ceně',
];
</script>

<template>
  <section id="cms" class="section bg-brand-dark text-white">
    <div class="container-x grid items-center gap-14 lg:grid-cols-[1fr_1.4fr]">
      <div class="reveal reveal-left flex flex-col items-start gap-5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand-accent">
          VLASTNÍ ADMINISTRACE
        </span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08] !text-white">
          Jedna administrace na všechno
        </h2>
        <p class="m-0 text-pretty text-[17px] leading-[1.65] text-[#B7BDCB]">
          Obsah webu, rezervace, poptávky i statistiky. Systém Web Pulse vyvíjím sám, takže ho
          přizpůsobím vašemu provozu a neplatíte za něj licenci.
        </p>
        <ul class="m-0 flex list-none flex-col gap-3 p-0 text-[15px] font-medium">
          <li v-for="benefit in BENEFITS" :key="benefit" class="flex items-center gap-2.5">
            <svg
              class="size-[18px] shrink-0 text-brand-accent"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M20 6 9 17l-5-5" />
            </svg>
            {{ benefit }}
          </li>
        </ul>
      </div>
      <div class="reveal reveal-right">
        <img
          src="/images/admin.png"
          alt="Ukázka administrace Web Pulse"
          class="block w-full rounded-[20px] border border-[#2A3042] shadow-[0_40px_80px_rgb(0_0_0/0.45)]"
          loading="lazy"
        />
      </div>
    </div>
  </section>
</template>
