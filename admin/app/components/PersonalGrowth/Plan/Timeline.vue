<script setup lang="ts">
import { computed, ref } from 'vue';
import { CheckIcon, FlagIcon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline';
import {
  checkpointStatus,
  type CheckpointStatus,
  daysBetween,
  formatPlanDate,
  pluralDays,
  todayIso,
  type PlanCheckpoint,
} from '~/composables/usePlanning';

// Svislá časová osa checkpointů kategorie. Checkpointy se drží seřazené podle data
// a „Dnes“ se vkládá mezi ně, aby bylo vidět, co je za a co před námi.
const checkpoints = defineModel<PlanCheckpoint[]>({ default: () => [] });

const props = defineProps<{
  dateFrom: string;
  dateTo: string;
  idPrefix: string;
}>();

const today = todayIso();

const draft = ref({ date: '', title: '' });
const draftError = ref('');

type Status = CheckpointStatus;

function statusOf(checkpoint: PlanCheckpoint): Status {
  return checkpointStatus(checkpoint, today);
}

function isOutOfRange(checkpoint: PlanCheckpoint): boolean {
  return !checkpoint.date || checkpoint.date < props.dateFrom || checkpoint.date > props.dateTo;
}

type Row = { kind: 'checkpoint'; checkpoint: PlanCheckpoint; index: number } | { kind: 'today' };

const showToday = computed(() => today >= props.dateFrom && today <= props.dateTo);

const rows = computed<Row[]>(() => {
  const sorted = checkpoints.value
    .map((checkpoint, index) => ({ checkpoint, index }))
    .sort(
      (a, b) =>
        (a.checkpoint.date || '9999').localeCompare(b.checkpoint.date || '9999') ||
        a.index - b.index,
    );

  const result: Row[] = [];
  let todayInserted = !showToday.value;
  for (const item of sorted) {
    if (!todayInserted && item.checkpoint.date > today) {
      result.push({ kind: 'today' });
      todayInserted = true;
    }
    result.push({ kind: 'checkpoint', ...item });
  }
  if (!todayInserted && checkpoints.value.length) result.push({ kind: 'today' });
  return result;
});

const doneCount = computed(() => checkpoints.value.filter((c) => c.is_done).length);

function relative(checkpoint: PlanCheckpoint): string {
  if (checkpoint.is_done || !checkpoint.date) return '';
  const diff = daysBetween(today, checkpoint.date);
  if (diff === 0) return 'dnes';
  if (diff === 1) return 'zítra';
  if (diff > 0) return `za ${pluralDays(diff)}`;
  return `${pluralDays(-diff)} po termínu`;
}

function toggle(index: number) {
  const checkpoint = checkpoints.value[index];
  if (!checkpoint) return;
  checkpoint.is_done = !checkpoint.is_done;
  checkpoint.done_at = checkpoint.is_done ? new Date().toISOString() : null;
}

function remove(index: number) {
  checkpoints.value = checkpoints.value.filter((_, i) => i !== index);
}

function add() {
  draftError.value = '';
  const title = draft.value.title.trim();
  if (!draft.value.date) {
    draftError.value = 'Vyberte datum checkpointu.';
    return;
  }
  if (draft.value.date < props.dateFrom || draft.value.date > props.dateTo) {
    draftError.value = 'Datum musí spadat do období plánu.';
    return;
  }
  if (!title) {
    draftError.value = 'Napište, co se má do tohoto data splnit.';
    return;
  }
  checkpoints.value = [
    ...checkpoints.value,
    { id: null, date: draft.value.date, title, is_done: false, done_at: null },
  ];
  draft.value = { date: draft.value.date, title: '' };
}

const dotClass: Record<Status, string> = {
  done: 'border-emerald-500 bg-emerald-500 text-white',
  overdue: 'border-red-400 bg-white hover:border-red-500',
  today: 'border-amber-400 bg-amber-50 hover:border-amber-500',
  urgent: 'border-orange-500 bg-orange-50 hover:border-orange-600',
  soon: 'border-orange-400 bg-white hover:border-orange-500',
  upcoming: 'border-slate-300 bg-white hover:border-emerald-400',
};

const relativeClass: Record<Status, string> = {
  done: 'text-emerald-600',
  overdue: 'text-red-600',
  today:
    'rounded-full bg-amber-50 px-2 font-semibold text-amber-700 ring-1 ring-inset ring-amber-200',
  urgent:
    'rounded-full bg-orange-50 px-2 font-semibold text-orange-700 ring-1 ring-inset ring-orange-200',
  soon: 'rounded-full bg-orange-50 px-2 text-orange-700 ring-1 ring-inset ring-orange-200',
  upcoming: 'text-slate-400',
};

/** Řádek checkpointu, který hoří (dnes / do týdne), dostane jemné podbarvení. */
const rowClass: Partial<Record<Status, string>> = {
  today: 'bg-amber-50/60',
  urgent: 'bg-orange-50/60',
};
</script>

<template>
  <div class="space-y-4">
    <div v-if="checkpoints.length" class="flex items-center justify-between">
      <span class="label-caps text-slate-500">
        Splněno {{ doneCount }} / {{ checkpoints.length }}
      </span>
      <div class="h-1.5 w-32 overflow-hidden rounded-full bg-slate-100">
        <div
          class="h-full rounded-full bg-emerald-500 transition-all"
          :style="{ width: `${(doneCount / checkpoints.length) * 100}%` }"
        />
      </div>
    </div>

    <ol v-if="checkpoints.length" class="relative space-y-1">
      <!-- svislá linka -->
      <span class="absolute bottom-3 left-[9px] top-3 w-0.5 bg-slate-200" aria-hidden="true" />

      <template v-for="row in rows" :key="row.kind === 'today' ? 'today' : `cp-${row.index}`">
        <li v-if="row.kind === 'today'" class="relative flex items-center gap-3 py-1">
          <span
            class="ring-amber-100 relative z-10 ml-[5px] size-3 rounded-full bg-amber-400 ring-4"
            aria-hidden="true"
          />
          <span class="text-amber-600 text-xs font-semibold uppercase tracking-wide">
            Dnes · {{ formatPlanDate(today, false) }}
          </span>
          <span class="bg-amber-200 h-px flex-1" aria-hidden="true" />
        </li>

        <li
          v-else
          :id="`${idPrefix}-cp-${row.index}`"
          :class="[
            rowClass[statusOf(row.checkpoint)] ?? '',
            'group relative -mx-2 flex items-start gap-3 rounded-lg px-2 py-1.5 transition-colors',
          ]"
        >
          <button
            type="button"
            :class="[
              dotClass[statusOf(row.checkpoint)],
              'relative z-10 mt-1 flex size-5 shrink-0 items-center justify-center rounded-full border-2 transition',
            ]"
            :aria-pressed="row.checkpoint.is_done"
            :aria-label="row.checkpoint.is_done ? 'Označit jako nesplněné' : 'Označit jako splněné'"
            @click="toggle(row.index)"
          >
            <CheckIcon v-if="row.checkpoint.is_done" class="size-3" stroke-width="3" />
          </button>

          <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
              <input
                v-model="row.checkpoint.date"
                type="date"
                :min="dateFrom"
                :max="dateTo"
                :aria-label="`Datum checkpointu ${row.index + 1}`"
                :class="[
                  isOutOfRange(row.checkpoint)
                    ? 'text-red-600 ring-red-300'
                    : 'text-slate-700 ring-transparent hover:ring-slate-200',
                  'rounded-md border-0 bg-transparent px-1.5 py-0.5 text-xs font-semibold tabular-nums ring-1 ring-inset focus:ring-2 focus:ring-primary-500',
                ]"
              />
              <span
                v-if="relative(row.checkpoint)"
                :class="[relativeClass[statusOf(row.checkpoint)], 'text-xs font-medium']"
              >
                {{ relative(row.checkpoint) }}
              </span>
              <span v-if="isOutOfRange(row.checkpoint)" class="text-red-600 text-xs font-medium">
                mimo období plánu
              </span>
            </div>
            <textarea
              v-model="row.checkpoint.title"
              rows="1"
              :aria-label="`Co se má splnit — checkpoint ${row.index + 1}`"
              :class="[
                row.checkpoint.is_done ? 'text-slate-400 line-through' : 'text-slate-900',
                'block w-full resize-none border-0 bg-transparent px-1.5 py-0 text-sm [field-sizing:content] focus:outline-none focus:ring-0',
              ]"
            />
          </div>

          <button
            type="button"
            class="mt-0.5 shrink-0 rounded-md p-1 text-slate-300 opacity-0 transition hover:bg-red-50 hover:text-red-600 focus:opacity-100 group-hover:opacity-100"
            aria-label="Smazat checkpoint"
            @click="remove(row.index)"
          >
            <TrashIcon class="size-4" />
          </button>
        </li>
      </template>
    </ol>

    <p v-else class="flex items-center gap-2 text-sm text-slate-400">
      <FlagIcon class="size-4" aria-hidden="true" />
      Zatím žádné checkpointy.
    </p>

    <div class="space-y-2 rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
      <div class="flex flex-col gap-2 sm:flex-row">
        <input
          v-model="draft.date"
          type="date"
          :min="dateFrom"
          :max="dateTo"
          aria-label="Datum nového checkpointu"
          class="block rounded-xl border-0 px-3 py-2.5 text-sm text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 focus:ring-2 focus:ring-inset focus:ring-primary-500 sm:w-40"
        />
        <input
          v-model="draft.title"
          type="text"
          placeholder="Co musí být do tohoto data splněno…"
          aria-label="Popis nového checkpointu"
          class="block min-w-0 flex-1 rounded-xl border-0 px-4 py-2.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-500"
          @keydown.enter.prevent="add"
        />
        <button
          type="button"
          class="bg-slate-900 text-white inline-flex shrink-0 items-center justify-center gap-1 rounded-xl px-3 py-2 text-sm font-medium hover:bg-slate-700 disabled:opacity-40"
          :disabled="!draft.title.trim() && !draft.date"
          @click="add"
        >
          <PlusIcon class="size-4" />
          Checkpoint
        </button>
      </div>
      <p v-if="draftError" class="text-red-600 text-xs" role="alert">{{ draftError }}</p>
    </div>
  </div>
</template>
