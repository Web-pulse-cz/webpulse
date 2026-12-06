<script setup lang="ts">
import { computed } from 'vue';
import { Popover, PopoverButton, PopoverPanel } from '@headlessui/vue';
import { ChevronDownIcon } from '@heroicons/vue/20/solid';

const props = defineProps({
  title: {
    type: String,
    required: true,
    default: '' as string,
  },
  data: {
    type: Array,
    required: true,
    default: [] as [],
  },
  multiple: {
    type: Array,
    required: true,
    default: [] as [],
  },
  slug: {
    type: String,
    required: true,
    default: '' as string,
  },
  type: {
    type: String,
    required: true,
    default: '' as string,
  },
  filtersQuery: {
    type: Object,
    required: false,
    default: () => ({}) as Record<string, any>,
  },
});

const emit = defineEmits(['update-filters']);

const activeCount = computed(() => props.filtersQuery?.filters?.[props.slug]?.length ?? 0);

function addRemoveToFiltersQuery(slug: string, value: number) {
  const next: Record<string, any> = JSON.parse(JSON.stringify(props.filtersQuery ?? {}));

  if (!next.filters) {
    next.filters = {};
  }

  if (!next.filters[slug]) {
    next.filters[slug] = [];
  }

  const index = next.filters[slug].indexOf(value);
  if (index > -1) {
    next.filters[slug].splice(index, 1);
  } else {
    next.filters[slug].push(value);
  }

  if (next.filters[slug].length === 0) {
    next.filters = Object.fromEntries(Object.entries(next.filters).filter(([key]) => key !== slug));
  }

  // Save to session storage
  sessionStorage.setItem('filtersQuery', JSON.stringify(next));

  emit('update-filters', next);
}
</script>

<template>
  <div>
    <Popover v-slot="{ open }" class="relative">
      <PopoverButton
        :class="[
          activeCount
            ? 'bg-primary-50 text-primary-700 ring-primary-300'
            : open
              ? 'bg-slate-50 text-slate-900 ring-slate-400'
              : 'bg-white text-slate-700 ring-slate-300 hover:bg-slate-50 hover:ring-slate-400',
          'group inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-medium ring-1 ring-inset transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
        ]"
      >
        <span>{{ title }}</span>
        <span
          v-if="activeCount"
          class="inline-flex min-w-5 items-center justify-center rounded-full bg-primary-600 px-1.5 text-xs font-semibold leading-5 text-white"
          >{{ activeCount }}<span class="sr-only"> vybráno</span></span
        >
        <ChevronDownIcon
          :class="[
            open ? 'rotate-180' : '',
            'size-4 shrink-0 text-current opacity-70 transition-transform duration-200',
          ]"
          aria-hidden="true"
        />
      </PopoverButton>

      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-2 opacity-0"
      >
        <PopoverPanel
          class="absolute left-0 z-50 mt-2 w-screen max-w-[calc(100vw-2rem)] transform sm:max-w-sm lg:max-w-3xl"
        >
          <div class="overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">
            <div class="relative grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3">
              <div v-for="(filterItem, key) in data" :key="key">
                <BaseFormCheckbox
                  v-if="multiple === true"
                  :name="filterItem.name"
                  :label="filterItem.name"
                  :model="filterItem.id"
                  :type="'badge'"
                  :color="filterItem.color"
                  :checked="
                    filtersQuery &&
                    filtersQuery.filters &&
                    filtersQuery.filters[slug] &&
                    filtersQuery.filters[slug].includes(filterItem.id)
                  "
                  @change="addRemoveToFiltersQuery(slug, filterItem.id)"
                />
              </div>
            </div>
          </div>
        </PopoverPanel>
      </transition>
    </Popover>
  </div>
</template>
