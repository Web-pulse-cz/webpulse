<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { CheckIcon, PlusIcon, StarIcon, TrashIcon } from '@heroicons/vue/24/outline';
import { StarIcon as StarSolidIcon } from '@heroicons/vue/24/solid';

export interface PersonalGrowthTask {
  id: number | null;
  title: string;
  is_done: boolean;
  is_important?: boolean;
  done_at?: string | null;
}

// Úkoly z knihy / semináře. Hotové úkoly zůstávají v seznamu (přeškrtnuté).
const tasks = defineModel<PersonalGrowthTask[]>({ default: () => [] });

defineProps({
  placeholder: { type: String, default: 'Co chci udělat…' },
});

const draft = ref('');
const draftInput = ref<HTMLInputElement | null>(null);

const doneCount = computed(() => tasks.value.filter((task) => task.is_done).length);

async function addTask() {
  const title = draft.value.trim();
  if (!title) return;
  tasks.value = [...tasks.value, { id: null, title, is_done: false, is_important: false }];
  draft.value = '';
  await nextTick();
  draftInput.value?.focus();
}

function toggle(index: number) {
  const task = tasks.value[index];
  if (!task) return;
  task.is_done = !task.is_done;
  task.done_at = task.is_done ? new Date().toISOString() : null;
}

function toggleImportant(index: number) {
  const task = tasks.value[index];
  if (!task) return;
  task.is_important = !task.is_important;
}

const importantCount = computed(
  () => tasks.value.filter((task) => task.is_important && !task.is_done).length,
);

// Text úkolu se zalamuje: textarea s výškou podle obsahu (Enter nový řádek nevkládá).
const titleInputs = ref<HTMLTextAreaElement[]>([]);

function autosize(el: HTMLTextAreaElement | null | undefined) {
  if (!el) return;
  el.style.height = 'auto';
  el.style.height = `${el.scrollHeight}px`;
}

function autosizeAll() {
  nextTick(() => titleInputs.value.forEach(autosize));
}

onMounted(() => {
  autosizeAll();
  window.addEventListener('resize', autosizeAll);
});
onBeforeUnmount(() => window.removeEventListener('resize', autosizeAll));
watch(() => tasks.value.map((task) => task.title).join('\n'), autosizeAll);
watch(() => tasks.value.length, autosizeAll);

function remove(index: number) {
  tasks.value = tasks.value.filter((_, i) => i !== index);
}

function formatDone(value?: string | null) {
  if (!value) return '';
  return new Date(value).toLocaleDateString('cs-CZ');
}
</script>

<template>
  <div class="space-y-3">
    <div v-if="tasks.length" class="flex items-center justify-between">
      <span class="label-caps flex items-center gap-2 text-slate-500">
        Hotovo {{ doneCount }} / {{ tasks.length }}
        <span
          v-if="importantCount"
          class="bg-amber-50 text-amber-700 ring-amber-200 inline-flex items-center gap-1 rounded-full px-2 py-0.5 ring-1 ring-inset"
        >
          <StarSolidIcon class="size-3" aria-hidden="true" />
          {{ importantCount }} {{ importantCount === 1 ? 'důležitý' : 'důležité' }}
        </span>
      </span>
      <div class="h-1.5 w-32 overflow-hidden rounded-full bg-slate-100">
        <div
          class="h-full rounded-full bg-emerald-500 transition-all"
          :style="{ width: `${tasks.length ? (doneCount / tasks.length) * 100 : 0}%` }"
        />
      </div>
    </div>

    <ul
      v-if="tasks.length"
      role="list"
      class="bg-white divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200"
    >
      <li
        v-for="(task, index) in tasks"
        :key="task.id ?? `new-${index}`"
        class="group flex items-start gap-3 px-3 py-2.5"
        :class="
          task.is_done
            ? 'bg-slate-50'
            : task.is_important
              ? 'bg-amber-50/60 shadow-[inset_3px_0_0_theme(colors.amber.400)]'
              : 'bg-white'
        "
      >
        <button
          type="button"
          class="mt-px flex size-5 shrink-0 items-center justify-center rounded-md border-2 transition"
          :class="
            task.is_done
              ? 'text-white border-emerald-500 bg-emerald-500'
              : 'border-slate-300 hover:border-emerald-400'
          "
          :aria-pressed="task.is_done"
          :aria-label="task.is_done ? 'Označit jako nehotové' : 'Označit jako hotové'"
          @click="toggle(index)"
        >
          <CheckIcon v-if="task.is_done" class="size-3.5" stroke-width="3" />
        </button>
        <textarea
          ref="titleInputs"
          v-model="task.title"
          rows="1"
          class="min-w-0 flex-1 resize-none overflow-hidden border-0 bg-transparent p-0 text-sm leading-5 focus:outline-none focus:ring-0"
          :class="[
            task.is_done ? 'text-slate-400 line-through' : 'text-slate-900',
            task.is_important && !task.is_done ? 'font-medium' : '',
          ]"
          :aria-label="`Úkol ${index + 1}`"
          @input="autosize($event.target as HTMLTextAreaElement)"
          @keydown.enter.prevent
        />
        <span v-if="task.is_done && task.done_at" class="shrink-0 pt-0.5 text-xs text-slate-400">
          {{ formatDone(task.done_at) }}
        </span>
        <button
          type="button"
          class="-my-0.5 shrink-0 rounded-md p-1 transition focus:opacity-100"
          :class="
            task.is_important
              ? 'text-amber-500 hover:bg-amber-100'
              : 'text-slate-300 opacity-0 hover:bg-amber-50 hover:text-amber-500 group-hover:opacity-100'
          "
          :aria-pressed="!!task.is_important"
          :aria-label="task.is_important ? 'Zrušit označení důležitý' : 'Označit jako důležitý'"
          :title="task.is_important ? 'Zrušit označení důležitý' : 'Označit jako důležitý'"
          @click="toggleImportant(index)"
        >
          <StarSolidIcon v-if="task.is_important" class="size-4" />
          <StarIcon v-else class="size-4" />
        </button>
        <button
          type="button"
          class="-my-0.5 shrink-0 rounded-md p-1 text-slate-300 opacity-0 transition hover:bg-red-50 hover:text-red-600 focus:opacity-100 group-hover:opacity-100"
          aria-label="Smazat úkol"
          @click="remove(index)"
        >
          <TrashIcon class="size-4" />
        </button>
      </li>
    </ul>

    <div class="flex items-center gap-2">
      <input
        ref="draftInput"
        v-model="draft"
        type="text"
        :placeholder="placeholder"
        class="block w-full rounded-xl border-0 px-4 py-2.5 text-sm shadow-sm ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-500"
        @keydown.enter.prevent="addTask"
      />
      <button
        type="button"
        class="bg-slate-900 text-white inline-flex shrink-0 items-center gap-1 rounded-xl px-3 py-2 text-sm font-medium hover:bg-slate-700 disabled:opacity-40"
        :disabled="!draft.trim()"
        @click="addTask"
      >
        <PlusIcon class="size-4" />
        Přidat
      </button>
    </div>
  </div>
</template>
