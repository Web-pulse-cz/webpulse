<script setup lang="ts">
import { computed, ref } from 'vue';
import { MapPinIcon } from '@heroicons/vue/24/solid';
import { CheckIcon } from '@heroicons/vue/24/outline';
import {
  checkpointStatus,
  PLAN_SOON_DAYS,
  type CheckpointStatus,
  daysBetween,
  formatPlanDate,
  pluralDays,
  todayIso,
  type PlanCheckpoint,
} from '~/composables/usePlanning';

// Vodorovná „cesta“ obdobím plánu: start → checkpointy (vlaječky podle data) → cíl.
// Vyplněná část linky = uplynulý čas, barva vlaječky = stav checkpointu.
const props = defineProps<{
  checkpoints: PlanCheckpoint[];
  dateFrom: string;
  dateTo: string;
  /** Prefix id řádků v seznamu checkpointů (klik na vlaječku na řádek odroluje). */
  idPrefix: string;
}>();

const LINE_Y = 112; // svislá pozice středu linky (px)
const STEM = [34, 58, 82]; // výška stožárku podle „patra“ (kvůli blízkým checkpointům)
const MIN_GAP = 7; // v % šířky — bližší checkpointy jdou do dalšího patra
const EDGE = 36; // o kolik px leží start/cíl vně období

const today = todayIso();
const totalDays = computed(() => Math.max(daysBetween(props.dateFrom, props.dateTo), 1));

function percent(date: string): number {
  const value = (daysBetween(props.dateFrom, date) / totalDays.value) * 100;
  return Math.min(100, Math.max(0, value));
}

type Status = CheckpointStatus;

function statusOf(checkpoint: PlanCheckpoint): Status {
  return checkpointStatus(checkpoint, today);
}

/** Blížící se / dnešní checkpoint se zvýrazní (větší vlaječka, pulzující uzel). */
function isHighlighted(status: Status): boolean {
  return status === 'today' || status === 'urgent' || status === 'soon';
}

const items = computed(() => {
  const sorted = props.checkpoints
    .map((checkpoint, index) => ({ checkpoint, index }))
    .filter(({ checkpoint }) => !!checkpoint.date)
    .sort((a, b) => a.checkpoint.date.localeCompare(b.checkpoint.date) || a.index - b.index);

  const lastAtLevel = [-Infinity, -Infinity, -Infinity];
  return sorted.map(({ checkpoint, index }) => {
    const pct = percent(checkpoint.date);
    let level = lastAtLevel.findIndex((last) => pct - last >= MIN_GAP);
    if (level === -1) {
      // Všechna patra obsazená → nejdéle volné.
      level = lastAtLevel.indexOf(Math.min(...lastAtLevel));
    }
    lastAtLevel[level] = pct;
    return { checkpoint, index, pct, level, status: statusOf(checkpoint) };
  });
});

const todayPct = computed(() => {
  if (today < props.dateFrom) return 0;
  if (today > props.dateTo) return 100;
  return percent(today);
});
const showToday = computed(() => today >= props.dateFrom && today <= props.dateTo);
const progressWidth = computed(() => {
  if (today < props.dateFrom) return '0px';
  if (today > props.dateTo) return `calc(100% + ${EDGE * 2}px)`;
  return `calc(${todayPct.value}% + ${EDGE}px)`;
});

// Detail pod linkou: najetý checkpoint, jinak nejbližší nesplněný.
const hovered = ref<number | null>(null);
const detail = computed(() => {
  const list = items.value;
  const active =
    (hovered.value !== null && list.find((item) => item.index === hovered.value)) ||
    list.find((item) => item.status !== 'done' && item.checkpoint.date >= today) ||
    null;
  return active;
});

function relative(checkpoint: PlanCheckpoint): string {
  if (checkpoint.is_done) return 'splněno';
  const diff = daysBetween(today, checkpoint.date);
  if (diff === 0) return 'dnes';
  if (diff === 1) return 'zítra';
  if (diff > 0) return `za ${pluralDays(diff)}`;
  return `${pluralDays(-diff)} po termínu`;
}

function focusRow(index: number) {
  const row = document.getElementById(`${props.idPrefix}-cp-${index}`);
  if (!row) return;
  row.scrollIntoView({ behavior: 'smooth', block: 'center' });
  row.querySelector('textarea')?.focus({ preventScroll: true });
  row.classList.add('ring-2', 'ring-primary-300', 'bg-primary-50');
  window.setTimeout(
    () => row.classList.remove('ring-2', 'ring-primary-300', 'bg-primary-50'),
    1200,
  );
}

const colors: Record<
  Status,
  { flag: string; stem: string; node: string; text: string; halo: string }
> = {
  done: {
    flag: 'text-emerald-500',
    stem: 'bg-emerald-500',
    node: 'border-emerald-500 bg-emerald-500 text-white',
    text: 'text-emerald-600',
    halo: '',
  },
  overdue: {
    flag: 'text-red-500',
    stem: 'bg-red-400',
    node: 'border-red-500 bg-white',
    text: 'text-red-600',
    halo: '',
  },
  today: {
    flag: 'text-amber-400',
    stem: 'bg-amber-400',
    node: 'border-amber-400 bg-amber-50',
    text: 'text-amber-600',
    halo: 'bg-amber-400/40',
  },
  urgent: {
    flag: 'text-orange-500',
    stem: 'bg-orange-400',
    node: 'border-orange-500 bg-orange-50',
    text: 'text-orange-600',
    halo: 'bg-orange-400/40',
  },
  soon: {
    flag: 'text-orange-400',
    stem: 'bg-orange-300',
    node: 'border-orange-400 bg-white',
    text: 'text-orange-600',
    halo: '',
  },
  upcoming: {
    flag: 'text-primary-500',
    stem: 'bg-slate-400',
    node: 'border-slate-400 bg-white',
    text: 'text-slate-500',
    halo: '',
  },
};
</script>

<template>
  <div class="rounded-xl bg-slate-50/70 ring-1 ring-inset ring-slate-200">
    <div class="overflow-x-auto">
      <div class="relative min-w-[600px] px-[72px]">
        <div class="relative" :style="{ height: `${LINE_Y + 58}px` }">
          <!-- linka + uplynulý čas (start a cíl leží kousek mimo období, aby se nepřekrývaly
               s checkpointy prvního a posledního dne) -->
          <div
            class="absolute h-1.5 -translate-y-1/2 rounded-full bg-slate-200"
            :style="{ top: `${LINE_Y}px`, left: `-${EDGE}px`, right: `-${EDGE}px` }"
          />
          <div
            class="absolute h-1.5 -translate-y-1/2 rounded-full bg-gradient-to-r from-emerald-400 to-primary-500 transition-all"
            :style="{ top: `${LINE_Y}px`, left: `-${EDGE}px`, width: progressWidth }"
          />

          <!-- dnes -->
          <div
            v-if="showToday"
            class="pointer-events-none absolute -translate-x-1/2"
            :style="{ left: `${todayPct}%`, top: '6px', height: `${LINE_Y - 6}px` }"
          >
            <span
              class="bg-amber-100 text-amber-700 absolute left-1/2 top-0 -translate-x-1/2 whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
            >
              Dnes
            </span>
            <span
              class="absolute bottom-0 left-1/2 top-5 w-px -translate-x-1/2 border-l border-dashed border-amber-400"
            />
          </div>

          <!-- start -->
          <div
            class="absolute -translate-x-1/2 text-center"
            :style="{ left: `-${EDGE}px`, top: `${LINE_Y + 14}px` }"
          >
            <span class="text-emerald-700 block text-[10px] font-semibold uppercase tracking-wide">
              Start
            </span>
            <span class="block whitespace-nowrap text-xs tabular-nums text-slate-500">
              {{ formatPlanDate(dateFrom, false) }}
            </span>
          </div>
          <div
            class="absolute -translate-x-1/2"
            :style="{ left: `-${EDGE}px`, top: `${LINE_Y}px` }"
          >
            <span
              class="border-emerald-100 block size-6 -translate-y-1/2 rounded-full border-4 bg-emerald-500 shadow-sm"
            />
          </div>

          <!-- cíl -->
          <div
            class="absolute -translate-x-1/2 text-center"
            :style="{ left: `calc(100% + ${EDGE}px)`, top: `${LINE_Y + 14}px` }"
          >
            <span class="text-red-700 block text-[10px] font-semibold uppercase tracking-wide">
              Cíl
            </span>
            <span class="block whitespace-nowrap text-xs tabular-nums text-slate-500">
              {{ formatPlanDate(dateTo, false) }}
            </span>
          </div>
          <div
            class="absolute -translate-x-1/2"
            :style="{ left: `calc(100% + ${EDGE}px)`, top: `${LINE_Y}px` }"
          >
            <MapPinIcon
              class="text-red-600 size-9 -translate-y-[88%] drop-shadow-sm"
              aria-hidden="true"
            />
          </div>

          <!-- checkpointy -->
          <button
            v-for="item in items"
            :key="`${item.index}-${item.checkpoint.date}`"
            type="button"
            class="group absolute z-10 focus:outline-none"
            :style="{ left: `${item.pct}%`, top: `${LINE_Y - STEM[item.level]!}px` }"
            :aria-label="`${formatPlanDate(item.checkpoint.date)} – ${item.checkpoint.title} (${relative(item.checkpoint)})`"
            @mouseenter="hovered = item.index"
            @mouseleave="hovered = null"
            @focus="hovered = item.index"
            @blur="hovered = null"
            @click="focusRow(item.index)"
          >
            <!-- stožárek -->
            <span
              :class="[colors[item.status].stem, 'absolute -left-px top-0 w-0.5 rounded-full']"
              :style="{ height: `${STEM[item.level]}px` }"
            />
            <!-- vlaječka -->
            <svg
              viewBox="0 0 26 18"
              :class="[
                colors[item.status].flag,
                isHighlighted(item.status) ? 'scale-125' : '',
                'absolute left-0 top-0 h-[18px] w-[26px] origin-left drop-shadow-sm transition-transform group-hover:scale-125 group-focus-visible:scale-125',
              ]"
              aria-hidden="true"
            >
              <path d="M0 0 L26 9 L0 18 Z" fill="currentColor" />
            </svg>
            <!-- pulzující kruh u checkpointu, který hoří -->
            <span
              v-if="colors[item.status].halo"
              :class="[
                colors[item.status].halo,
                'pointer-events-none absolute -left-[11px] size-[22px] animate-ping rounded-full',
              ]"
              :style="{ top: `${STEM[item.level]! - 11}px` }"
              aria-hidden="true"
            />
            <!-- uzel na lince -->
            <span
              :class="[
                colors[item.status].node,
                'absolute -left-[11px] flex size-[22px] items-center justify-center rounded-full border-[3px] shadow-sm transition group-hover:scale-110 group-focus-visible:ring-4 group-focus-visible:ring-primary-200',
              ]"
              :style="{ top: `${STEM[item.level]! - 11}px` }"
            >
              <CheckIcon v-if="item.status === 'done'" class="size-3" stroke-width="3.5" />
            </span>
            <!-- datum pod linkou -->
            <span
              :class="[
                colors[item.status].text,
                isHighlighted(item.status)
                  ? 'bg-orange-50 ring-orange-200 rounded-full px-1.5 ring-1 ring-inset'
                  : '',
                'absolute -translate-x-1/2 whitespace-nowrap text-[11px] font-semibold tabular-nums',
              ]"
              :style="{ top: `${STEM[item.level]! + 16 + item.level * 13}px` }"
            >
              {{ formatPlanDate(item.checkpoint.date, false) }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <!-- detail checkpointu -->
    <div
      class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1 border-t border-slate-200 px-4 py-2.5 text-sm"
    >
      <template v-if="detail">
        <span :class="[colors[detail.status].text, 'font-semibold tabular-nums']">
          {{ formatPlanDate(detail.checkpoint.date) }}
        </span>
        <span :class="[colors[detail.status].text, 'text-xs font-medium']">
          {{ relative(detail.checkpoint) }}
        </span>
        <span
          :class="[
            detail.checkpoint.is_done ? 'text-slate-400 line-through' : 'text-slate-800',
            'min-w-0 flex-1 truncate',
          ]"
        >
          {{ detail.checkpoint.title }}
        </span>
      </template>
      <span v-else-if="items.length" class="text-slate-500">
        Všechny checkpointy jsou za vámi. Najeďte na vlaječku pro detail.
      </span>
      <span v-else class="text-slate-400">
        Přidejte checkpoint a objeví se na cestě podle svého data.
      </span>

      <span class="ml-auto hidden items-center gap-3 text-xs text-slate-500 md:flex">
        <span class="flex items-center gap-1">
          <span class="size-2 rounded-full bg-emerald-500" /> Splněno
        </span>
        <span class="flex items-center gap-1">
          <span class="size-2 rounded-full bg-orange-500" /> Blíží se (do {{ PLAN_SOON_DAYS }} dní)
        </span>
        <span class="flex items-center gap-1">
          <span class="size-2 rounded-full bg-primary-500" /> Čeká
        </span>
        <span class="flex items-center gap-1">
          <span class="size-2 rounded-full bg-red-500" /> Po termínu
        </span>
      </span>
    </div>
  </div>
</template>
