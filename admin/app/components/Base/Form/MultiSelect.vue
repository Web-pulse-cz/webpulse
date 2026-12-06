<script setup lang="ts">
import { computed, ref } from 'vue';
import { XMarkIcon } from '@heroicons/vue/20/solid';

// Výběr více položek z daného seznamu jako štítky v poli (např. seznamy kontaktu).
// Psaním se filtruje nabídka, Enter vybere zvýrazněnou položku, Backspace v prázdném
// poli odebere poslední štítek, Escape nabídku zavře.
interface Option {
  id: number | string;
  name: string;
  color?: string | null;
}

const model = defineModel<(number | string)[]>({ default: () => [] });

const props = withDefaults(
  defineProps<{
    name: string;
    label: string;
    options: Option[];
    placeholder?: string;
    emptyText?: string;
    disabled?: boolean;
  }>(),
  {
    placeholder: 'Začněte psát a vyberte…',
    emptyText: 'Nic dalšího k výběru.',
    disabled: false,
  },
);

const query = ref('');
const open = ref(false);
const activeIndex = ref(0);
const inputRef = ref<HTMLInputElement | null>(null);

const selected = computed(() =>
  (model.value ?? [])
    .map((id) => props.options.find((o) => o.id === id))
    .filter((o): o is Option => !!o),
);

function normalize(value: string): string {
  return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

const available = computed(() => {
  const q = normalize(query.value);
  return props.options.filter(
    (o) => !(model.value ?? []).includes(o.id) && (!q || normalize(o.name).includes(q)),
  );
});

const listboxId = computed(() => `${props.name}-options`);

function add(option: Option) {
  model.value = [...(model.value ?? []), option.id];
  query.value = '';
  activeIndex.value = 0;
  inputRef.value?.focus();
}

function remove(id: number | string) {
  model.value = (model.value ?? []).filter((v) => v !== id);
}

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'ArrowDown') {
    event.preventDefault();
    open.value = true;
    activeIndex.value = Math.min(activeIndex.value + 1, available.value.length - 1);
  } else if (event.key === 'ArrowUp') {
    event.preventDefault();
    activeIndex.value = Math.max(activeIndex.value - 1, 0);
  } else if (event.key === 'Enter') {
    const option = available.value[activeIndex.value];
    if (open.value && option) {
      event.preventDefault();
      add(option);
    }
  } else if (event.key === 'Escape') {
    open.value = false;
  } else if (event.key === 'Backspace' && !query.value && selected.value.length) {
    remove(selected.value[selected.value.length - 1]!.id);
  }
}

function onInput() {
  open.value = true;
  activeIndex.value = 0;
}

function onBlur() {
  // Nechat doběhnout klik do nabídky (mousedown.prevent v položkách)
  open.value = false;
}
</script>

<template>
  <div class="relative">
    <label :for="name" class="mb-1.5 block text-sm font-medium text-slate-700">{{ label }}</label>
    <div
      class="flex min-h-10 w-full cursor-text flex-wrap items-center gap-1.5 rounded-lg bg-white px-2 py-1 ring-1 ring-inset ring-slate-300 transition-colors focus-within:ring-2 focus-within:ring-primary-500 hover:ring-slate-400"
      :class="{ 'cursor-not-allowed bg-slate-50 opacity-70': disabled }"
      @click="
        inputRef?.focus();
        open = true;
      "
    >
      <span
        v-for="option in selected"
        :key="option.id"
        class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 py-0.5 pl-2 pr-1 text-[13px] font-medium text-slate-800"
      >
        <PropsBadgeDot :color="option.color" />
        {{ option.name }}
        <button
          v-if="!disabled"
          type="button"
          class="rounded p-0.5 text-slate-500 hover:bg-slate-200 hover:text-slate-900"
          :aria-label="`Odebrat ${option.name}`"
          @click.stop="remove(option.id)"
        >
          <XMarkIcon class="size-3.5" aria-hidden="true" />
        </button>
      </span>
      <input
        :id="name"
        ref="inputRef"
        v-model="query"
        :name="name"
        type="text"
        role="combobox"
        :aria-expanded="open"
        :aria-controls="listboxId"
        aria-autocomplete="list"
        :disabled="disabled"
        :placeholder="selected.length ? 'Přidat…' : placeholder"
        class="min-w-[8rem] flex-1 border-0 bg-transparent p-1 text-sm text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-0"
        autocomplete="off"
        @focus="open = true"
        @input="onInput"
        @keydown="onKeydown"
        @blur="onBlur"
      />
    </div>

    <ul
      v-show="open && !disabled"
      :id="listboxId"
      role="listbox"
      class="absolute left-0 right-0 z-30 mt-1 max-h-60 overflow-y-auto rounded-lg bg-white p-1 shadow-lg ring-1 ring-slate-200"
    >
      <li
        v-for="(option, index) in available"
        :key="option.id"
        role="option"
        :aria-selected="index === activeIndex"
        :class="[
          index === activeIndex ? 'bg-slate-100 text-slate-900' : 'text-slate-700',
          'flex cursor-pointer items-center gap-2 rounded-md px-2.5 py-1.5 text-sm',
        ]"
        @mouseenter="activeIndex = index"
        @mousedown.prevent="add(option)"
      >
        <PropsBadgeDot :color="option.color" />
        {{ option.name }}
      </li>
      <li v-if="!available.length" class="px-2.5 py-1.5 text-sm text-slate-500">
        {{ emptyText }}
      </li>
    </ul>
  </div>
</template>
