<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import {
  CheckIcon,
  ExclamationTriangleIcon,
  FlagIcon,
  PencilSquareIcon,
  PlusIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';
import {
  checkpointStatus,
  daysBetween,
  formatPlanDate,
  parseIsoDate,
  PLAN_MONTHS,
  pluralDays,
  todayIso,
  toIsoDate,
  type CheckpointStatus,
  type PlanCheckpoint,
} from '~/composables/usePlanning';

// Seznam checkpointů kategorie: seskupený po měsících, datum jako kalendářní lístek,
// stav barvou řádku. Úprava přes tužku (řádek se rozbalí na formulář).
const checkpoints = defineModel<PlanCheckpoint[]>({ default: () => [] });

const props = defineProps<{
  dateFrom: string;
  dateTo: string;
  /** Prefix id řádků (na řádek odroluje klik na vlaječku v Roadmap). */
  idPrefix: string;
}>();

const today = todayIso();

const MONTH_SHORT = [
  'led',
  'úno',
  'bře',
  'dub',
  'kvě',
  'čvn',
  'čvc',
  'srp',
  'zář',
  'říj',
  'lis',
  'pro',
];
const WEEKDAYS = ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'];

function statusOf(checkpoint: PlanCheckpoint): CheckpointStatus {
  return checkpointStatus(checkpoint, today);
}

function isOutOfRange(checkpoint: PlanCheckpoint): boolean {
  return !checkpoint.date || checkpoint.date < props.dateFrom || checkpoint.date > props.dateTo;
}

function calendar(date: string) {
  const d = parseIsoDate(date);
  if (!d) return { month: '—', day: '?', weekday: '' };
  return {
    month: MONTH_SHORT[d.getMonth()]!,
    day: String(d.getDate()),
    weekday: WEEKDAYS[d.getDay()]!,
  };
}

function relative(checkpoint: PlanCheckpoint): string {
  if (checkpoint.is_done || !checkpoint.date) return '';
  const diff = daysBetween(today, checkpoint.date);
  if (diff === 0) return 'dnes';
  if (diff === 1) return 'zítra';
  if (diff > 0) return `za ${pluralDays(diff)}`;
  return `${pluralDays(-diff)} po termínu`;
}

function doneLabel(checkpoint: PlanCheckpoint): string {
  if (!checkpoint.done_at) return 'Splněno';
  return `Splněno ${formatPlanDate(toIsoDate(new Date(checkpoint.done_at)))}`;
}

// ---------------------------------------------------------------- skupiny po měsících

interface Group {
  key: string;
  label: string;
  items: { checkpoint: PlanCheckpoint; index: number }[];
}

const groups = computed<Group[]>(() => {
  const sorted = checkpoints.value
    .map((checkpoint, index) => ({ checkpoint, index }))
    .sort(
      (a, b) =>
        (a.checkpoint.date || '9999').localeCompare(b.checkpoint.date || '9999') ||
        a.index - b.index,
    );

  const result: Group[] = [];
  for (const item of sorted) {
    const d = parseIsoDate(item.checkpoint.date);
    const key = d ? `${d.getFullYear()}-${d.getMonth()}` : 'none';
    let group = result[result.length - 1];
    if (!group || group.key !== key) {
      group = {
        key,
        label: d ? `${PLAN_MONTHS[d.getMonth()]} ${d.getFullYear()}` : 'Bez data',
        items: [],
      };
      result.push(group);
    }
    group.items.push(item);
  }
  return result;
});

const doneCount = computed(() => checkpoints.value.filter((c) => c.is_done).length);

const summary = computed(() => {
  const parts: string[] = [];
  if (today < props.dateFrom) {
    parts.push(`Plán začíná za ${pluralDays(daysBetween(today, props.dateFrom))}`);
  } else if (today > props.dateTo) {
    parts.push('Plán skončil');
  }
  const next = checkpoints.value
    .filter((c) => !c.is_done && c.date >= today)
    .sort((a, b) => a.date.localeCompare(b.date))[0];
  if (next) {
    const diff = daysBetween(today, next.date);
    parts.push(
      diff === 0 ? 'nejbližší checkpoint je dnes' : `nejbližší checkpoint za ${pluralDays(diff)}`,
    );
  } else if (checkpoints.value.length) {
    parts.push('žádný nadcházející checkpoint');
  }
  const text = parts.join(' · ');
  return text ? text.charAt(0).toUpperCase() + text.slice(1) : '';
});

// ---------------------------------------------------------------- akce

function toggle(index: number) {
  const checkpoint = checkpoints.value[index];
  if (!checkpoint) return;
  checkpoint.is_done = !checkpoint.is_done;
  checkpoint.done_at = checkpoint.is_done ? new Date().toISOString() : null;
}

function validate(date: string, title: string): string {
  if (!date) return 'Vyberte datum checkpointu.';
  if (date < props.dateFrom || date > props.dateTo) return 'Datum musí spadat do období plánu.';
  if (!title.trim()) return 'Napište, co se má do tohoto data splnit.';
  return '';
}

// úprava existujícího
const editing = ref<{ index: number; date: string; title: string; error: string } | null>(null);

async function startEdit(index: number) {
  const checkpoint = checkpoints.value[index];
  if (!checkpoint) return;
  editing.value = { index, date: checkpoint.date, title: checkpoint.title, error: '' };
  await nextTick();
  document.getElementById(`${props.idPrefix}-cp-${index}-title`)?.focus();
}

function confirmEdit() {
  const edit = editing.value;
  if (!edit) return;
  edit.error = validate(edit.date, edit.title);
  if (edit.error) return;
  const checkpoint = checkpoints.value[edit.index];
  if (checkpoint) {
    checkpoint.date = edit.date;
    checkpoint.title = edit.title.trim();
  }
  editing.value = null;
}

function removeEditing() {
  const edit = editing.value;
  if (!edit) return;
  checkpoints.value = checkpoints.value.filter((_, i) => i !== edit.index);
  editing.value = null;
}

// nový
const draft = ref({ date: '', title: '' });
const draftError = ref('');
const draftDateInput = ref<HTMLInputElement | null>(null);

function focusDraft() {
  draftDateInput.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  draftDateInput.value?.focus({ preventScroll: true });
}

function add() {
  draftError.value = validate(draft.value.date, draft.value.title);
  if (draftError.value) return;
  checkpoints.value = [
    ...checkpoints.value,
    {
      id: null,
      date: draft.value.date,
      title: draft.value.title.trim(),
      is_done: false,
      done_at: null,
    },
  ];
  draft.value = { date: draft.value.date, title: '' };
}

// ---------------------------------------------------------------- vzhled podle stavu

interface StatusStyle {
  row: string;
  chip: string;
  month: string;
  day: string;
  weekday: string;
  badge: string;
  circle: string;
}

const STYLES: Record<CheckpointStatus, StatusStyle> = {
  done: {
    row: 'bg-emerald-50/50 ring-emerald-200',
    chip: 'bg-emerald-50 ring-emerald-200',
    month: 'text-emerald-600',
    day: 'text-emerald-700',
    weekday: 'text-emerald-500',
    badge: '',
    circle: 'border-emerald-500 bg-emerald-500 text-white',
  },
  overdue: {
    row: 'bg-red-50/50 ring-red-200',
    chip: 'bg-red-50 ring-red-200',
    month: 'text-red-600',
    day: 'text-red-700',
    weekday: 'text-red-400',
    badge: 'bg-red-100 font-semibold text-red-700',
    circle: 'border-red-400 hover:border-red-500',
  },
  today: {
    row: 'bg-amber-50/60 ring-amber-300',
    chip: 'bg-amber-50 ring-amber-200',
    month: 'text-amber-600',
    day: 'text-amber-700',
    weekday: 'text-amber-500',
    badge: 'bg-amber-100 font-semibold text-amber-700',
    circle: 'border-amber-400 hover:border-amber-500',
  },
  urgent: {
    row: 'bg-orange-50/60 ring-orange-300',
    chip: 'bg-orange-50 ring-orange-200',
    month: 'text-orange-600',
    day: 'text-orange-700',
    weekday: 'text-orange-400',
    badge: 'bg-orange-100 font-semibold text-orange-700',
    circle: 'border-orange-400 hover:border-orange-500',
  },
  soon: {
    row: 'bg-white ring-orange-200',
    chip: 'bg-slate-50 ring-slate-200',
    month: 'text-orange-500',
    day: 'text-slate-900',
    weekday: 'text-slate-400',
    badge: 'bg-orange-50 font-medium text-orange-700 ring-1 ring-inset ring-orange-200',
    circle: 'border-orange-300 hover:border-orange-400',
  },
  upcoming: {
    row: 'bg-white ring-slate-200',
    chip: 'bg-slate-50 ring-slate-200',
    month: 'text-primary-600',
    day: 'text-slate-900',
    weekday: 'text-slate-400',
    badge: 'bg-slate-100 font-medium text-slate-600',
    circle: 'border-slate-300 hover:border-emerald-400',
  },
};

function styleOf(checkpoint: PlanCheckpoint): StatusStyle {
  return STYLES[statusOf(checkpoint)];
}

const inputClass =
  'block rounded-lg border-0 px-3 py-2 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-500';
</script>

<template>
  <div>
    <!-- hlavička -->
    <div class="mb-3 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <FlagIcon class="size-4 text-slate-400" aria-hidden="true" />
        <span class="label-caps text-slate-500">Checkpointy</span>
        <span
          v-if="checkpoints.length"
          class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium tabular-nums text-slate-600"
        >
          {{ doneCount }} / {{ checkpoints.length }} splněno
        </span>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-sm font-medium text-primary-600 transition hover:bg-primary-50"
        @click="focusDraft"
      >
        <PlusIcon class="size-4" aria-hidden="true" />
        Přidat checkpoint
      </button>
    </div>

    <div
      v-if="summary"
      class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500"
    >
      <span class="flex items-center gap-1.5">
        <span class="size-2 rounded-full bg-amber-400" aria-hidden="true" />
        Dnes {{ formatPlanDate(today) }}
      </span>
      <span class="h-3 w-px bg-slate-300" aria-hidden="true" />
      <span>{{ summary }}</span>
    </div>

    <!-- seznam po měsících -->
    <div v-if="checkpoints.length" class="space-y-5">
      <section v-for="group in groups" :key="group.key">
        <h4
          class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-400"
        >
          {{ group.label }}
          <span class="h-px flex-1 bg-slate-100" aria-hidden="true" />
        </h4>

        <ul class="space-y-2" role="list">
          <template
            v-for="{ checkpoint, index } in group.items"
            :key="checkpoint.id ?? `new-${index}`"
          >
            <!-- úprava -->
            <li
              v-if="editing && editing.index === index"
              :id="`${idPrefix}-cp-${index}`"
              class="bg-white rounded-xl p-3 shadow-sm ring-2 ring-primary-500"
            >
              <form class="space-y-2" @submit.prevent="confirmEdit">
                <div class="flex flex-col gap-2 sm:flex-row">
                  <input
                    v-model="editing.date"
                    type="date"
                    :min="dateFrom"
                    :max="dateTo"
                    aria-label="Datum checkpointu"
                    :class="[inputClass, 'sm:w-40']"
                  />
                  <input
                    :id="`${idPrefix}-cp-${index}-title`"
                    v-model="editing.title"
                    type="text"
                    aria-label="Co se má splnit"
                    :class="[inputClass, 'min-w-0 flex-1']"
                    @keydown.esc.prevent="editing = null"
                  />
                </div>
                <p v-if="editing.error" class="text-red-600 text-xs" role="alert">
                  {{ editing.error }}
                </p>
                <div class="flex items-center justify-between">
                  <button
                    type="button"
                    class="text-red-600 inline-flex items-center gap-1 rounded-md px-1.5 py-1 text-xs font-medium hover:bg-red-50"
                    @click="removeEditing"
                  >
                    <TrashIcon class="size-3.5" aria-hidden="true" />
                    Smazat
                  </button>
                  <div class="flex gap-2">
                    <button
                      type="button"
                      class="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-300 hover:bg-slate-50"
                      @click="editing = null"
                    >
                      Zrušit
                    </button>
                    <button
                      type="submit"
                      class="bg-slate-900 text-white rounded-lg px-3 py-1.5 text-xs font-medium hover:bg-slate-700"
                    >
                      Hotovo
                    </button>
                  </div>
                </div>
              </form>
            </li>

            <!-- řádek -->
            <li
              v-else
              :id="`${idPrefix}-cp-${index}`"
              :class="[
                isOutOfRange(checkpoint) ? 'ring-red-300 bg-red-50/50' : styleOf(checkpoint).row,
                'group flex items-center gap-4 rounded-xl px-3 py-2.5 ring-1 ring-inset transition',
              ]"
            >
              <div
                :class="[
                  styleOf(checkpoint).chip,
                  'flex w-12 shrink-0 flex-col items-center rounded-lg py-1 ring-1 ring-inset',
                ]"
                aria-hidden="true"
              >
                <span
                  :class="[
                    styleOf(checkpoint).month,
                    'text-[10px] font-semibold uppercase leading-none',
                  ]"
                >
                  {{ calendar(checkpoint.date).month }}
                </span>
                <span
                  :class="[
                    styleOf(checkpoint).day,
                    'mt-0.5 text-lg font-semibold tabular-nums leading-none',
                  ]"
                >
                  {{ calendar(checkpoint.date).day }}
                </span>
                <span :class="[styleOf(checkpoint).weekday, 'mt-0.5 text-[10px] leading-none']">
                  {{ calendar(checkpoint.date).weekday }}
                </span>
              </div>

              <button
                type="button"
                class="min-w-0 flex-1 text-left"
                :aria-label="`Upravit checkpoint: ${checkpoint.title}`"
                @click="startEdit(index)"
              >
                <p
                  :class="[
                    checkpoint.is_done ? 'text-slate-400 line-through' : 'text-slate-900',
                    'truncate text-sm font-medium',
                  ]"
                >
                  {{ checkpoint.title }}
                </p>
                <p
                  v-if="isOutOfRange(checkpoint)"
                  class="text-red-600 mt-0.5 flex items-center gap-1 text-xs font-medium"
                >
                  <ExclamationTriangleIcon class="size-3.5" aria-hidden="true" />
                  {{ formatPlanDate(checkpoint.date) }} · mimo období plánu
                </p>
                <p v-else-if="checkpoint.is_done" class="text-emerald-600 mt-0.5 text-xs">
                  {{ doneLabel(checkpoint) }}
                </p>
                <p v-else class="mt-0.5 text-xs text-slate-500">
                  {{ formatPlanDate(checkpoint.date) }}
                </p>
              </button>

              <span
                v-if="relative(checkpoint)"
                :class="[
                  styleOf(checkpoint).badge,
                  'shrink-0 whitespace-nowrap rounded-full px-2 py-0.5 text-xs tabular-nums',
                ]"
              >
                {{ relative(checkpoint) }}
              </span>

              <button
                type="button"
                class="shrink-0 rounded-md p-1.5 text-slate-400 opacity-0 transition hover:bg-slate-100 hover:text-slate-700 focus:opacity-100 group-hover:opacity-100"
                aria-label="Upravit checkpoint"
                @click="startEdit(index)"
              >
                <PencilSquareIcon class="size-4" />
              </button>

              <button
                type="button"
                :class="[
                  styleOf(checkpoint).circle,
                  'flex size-6 shrink-0 items-center justify-center rounded-full border-2 transition',
                ]"
                :aria-pressed="checkpoint.is_done"
                :aria-label="checkpoint.is_done ? 'Označit jako nesplněné' : 'Označit jako splněné'"
                @click="toggle(index)"
              >
                <CheckIcon v-if="checkpoint.is_done" class="size-3.5" stroke-width="3" />
              </button>
            </li>
          </template>
        </ul>
      </section>
    </div>

    <p v-else class="flex items-center gap-2 py-2 text-sm text-slate-400">
      <FlagIcon class="size-4" aria-hidden="true" />
      Zatím žádné checkpointy.
    </p>

    <!-- nový checkpoint -->
    <form
      class="mt-4 space-y-2 rounded-xl border border-dashed border-slate-300 p-2"
      @submit.prevent="add"
    >
      <div class="flex flex-col gap-2 sm:flex-row">
        <input
          ref="draftDateInput"
          v-model="draft.date"
          type="date"
          :min="dateFrom"
          :max="dateTo"
          aria-label="Datum nového checkpointu"
          class="block rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-primary-500 sm:w-40"
        />
        <input
          v-model="draft.title"
          type="text"
          placeholder="Co musí být do tohoto data splněno…"
          aria-label="Popis nového checkpointu"
          class="block min-w-0 flex-1 rounded-lg border-0 bg-slate-50 px-3 py-2 text-sm text-slate-900 focus:bg-white placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-500"
        />
        <button
          type="submit"
          class="bg-slate-900 text-white inline-flex shrink-0 items-center justify-center gap-1 rounded-lg px-3 py-2 text-sm font-medium hover:bg-slate-700"
        >
          <PlusIcon class="size-4" aria-hidden="true" />
          Přidat
        </button>
      </div>
      <p v-if="draftError" class="text-red-600 px-1 text-xs" role="alert">{{ draftError }}</p>
    </form>
  </div>
</template>
