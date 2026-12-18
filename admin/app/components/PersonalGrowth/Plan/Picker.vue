<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { Popover, PopoverButton, PopoverPanel } from '@headlessui/vue';
import {
  CalendarDaysIcon,
  CheckIcon,
  ChevronUpDownIcon,
  MagnifyingGlassIcon,
} from '@heroicons/vue/24/outline';
import { formatPlanPeriod, todayIso, type PlanSummary } from '~/composables/usePlanning';

// Výběr plánu s vyhledáváním. Výběr sám neukládá — jen emituje `select`.
const props = defineProps<{
  plans: PlanSummary[];
  selectedId: number | null;
  loading?: boolean;
}>();

const emit = defineEmits<{ select: [id: number] }>();

const query = ref('');
const searchInput = ref<HTMLInputElement | null>(null);

const today = todayIso();

const selected = computed(() => props.plans.find((plan) => plan.id === props.selectedId) ?? null);

function normalize(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase();
}

const filtered = computed(() => {
  const q = normalize(query.value.trim());
  if (!q) return props.plans;
  return props.plans.filter((plan) =>
    normalize(`${plan.name} ${formatPlanPeriod(plan.date_from, plan.date_to)}`).includes(q),
  );
});

function isCurrent(plan: PlanSummary): boolean {
  return plan.date_from <= today && plan.date_to >= today;
}

async function onOpen() {
  query.value = '';
  await nextTick();
  searchInput.value?.focus();
}

function choose(plan: PlanSummary, close: () => void) {
  close();
  if (plan.id !== props.selectedId) emit('select', plan.id);
}
</script>

<template>
  <Popover v-slot="{ open }" class="relative w-full sm:w-96">
    <PopoverButton
      :disabled="loading"
      :class="[
        open ? 'ring-2 ring-primary-500' : 'ring-1 ring-slate-300 hover:ring-slate-400',
        'bg-white flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-left shadow-sm ring-inset transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60',
      ]"
      @click="!open && onOpen()"
    >
      <CalendarDaysIcon class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
      <span v-if="selected" class="min-w-0 flex-1">
        <span class="block truncate text-sm font-semibold text-slate-900">{{ selected.name }}</span>
        <span class="block truncate text-xs text-slate-500">
          {{ formatPlanPeriod(selected.date_from, selected.date_to) }}
        </span>
      </span>
      <span v-else class="min-w-0 flex-1 truncate text-sm text-slate-400">
        {{ plans.length ? 'Vyberte plán…' : 'Zatím nemáte žádný plán' }}
      </span>
      <ChevronUpDownIcon class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
    </PopoverButton>

    <transition
      enter-active-class="transition duration-100 ease-out"
      enter-from-class="scale-95 opacity-0"
      enter-to-class="scale-100 opacity-100"
      leave-active-class="transition duration-75 ease-in"
      leave-from-class="scale-100 opacity-100"
      leave-to-class="scale-95 opacity-0"
    >
      <PopoverPanel
        v-slot="{ close }"
        class="bg-white absolute left-0 z-40 mt-2 w-full origin-top-left overflow-hidden rounded-xl shadow-xl shadow-slate-200/50 ring-1 ring-slate-200 focus:outline-none"
      >
        <div class="relative border-b border-slate-100">
          <MagnifyingGlassIcon
            class="pointer-events-none absolute inset-y-0 left-4 my-auto size-4 text-slate-400"
            aria-hidden="true"
          />
          <input
            ref="searchInput"
            v-model="query"
            type="text"
            placeholder="Hledat plán…"
            aria-label="Hledat plán"
            class="block w-full border-0 bg-transparent py-3 pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0"
            @keydown.enter.prevent="filtered[0] && choose(filtered[0], close)"
          />
        </div>

        <ul class="max-h-80 overflow-y-auto p-1.5" role="listbox" aria-label="Plány">
          <li v-if="!filtered.length" class="px-4 py-3 text-center text-sm text-slate-500">
            {{ plans.length ? 'Žádný plán neodpovídá hledání.' : 'Zatím nemáte žádný plán.' }}
          </li>
          <li
            v-for="plan in filtered"
            :key="plan.id"
            role="option"
            :aria-selected="plan.id === selectedId"
          >
            <button
              type="button"
              :class="[
                plan.id === selectedId ? 'bg-primary-50' : 'hover:bg-slate-50',
                'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition-colors',
              ]"
              @click="choose(plan, close)"
            >
              <span class="min-w-0 flex-1">
                <span class="flex items-center gap-2">
                  <span
                    :class="[
                      plan.id === selectedId ? 'text-primary-700' : 'text-slate-900',
                      'truncate text-sm font-medium',
                    ]"
                  >
                    {{ plan.name }}
                  </span>
                  <span
                    v-if="isCurrent(plan)"
                    class="bg-emerald-50 text-emerald-700 ring-emerald-200 shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset"
                  >
                    Probíhá
                  </span>
                </span>
                <span class="block truncate text-xs text-slate-500">
                  {{ formatPlanPeriod(plan.date_from, plan.date_to) }}
                </span>
              </span>
              <CheckIcon
                v-if="plan.id === selectedId"
                class="size-4 shrink-0 text-primary-600"
                aria-hidden="true"
              />
            </button>
          </li>
        </ul>
      </PopoverPanel>
    </transition>
  </Popover>
</template>
