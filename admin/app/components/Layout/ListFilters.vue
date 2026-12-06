<script setup lang="ts">
import { FunnelIcon } from '@heroicons/vue/24/outline';

// Filtry seznamu v liště nad tabulkou: rozbalovací filtry (ContactFilterDropdown)
// a jednoduchá pole (datum, text, výběr) s tlačítkem Filtrovat.
defineProps<{
  filters?: any[];
  filtersQuery?: Record<string, any> | null;
  inlineFilters?: any[];
}>();

const emit = defineEmits<{
  'update-filters': [value: any];
  'apply-filters': [value: { key: string; value?: string }];
}>();

const controlClass =
  'block h-9 rounded-lg border-0 bg-white py-1.5 pl-3 pr-8 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 hover:ring-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500';
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <ContactFilterDropdown
      v-for="(filter, key) in filters ?? []"
      :key="`f-${key}`"
      :title="filter.title"
      :data="filter.data"
      :multiple="filter.multiple"
      :type="filter.type"
      :slug="filter.slug"
      :filters-query="filtersQuery ?? {}"
      @update-filters="emit('update-filters', $event)"
    />

    <template v-if="inlineFilters && inlineFilters.length">
      <label
        v-for="(filter, key) in inlineFilters"
        :key="`i-${key}`"
        class="flex items-center gap-2 text-sm text-slate-600"
      >
        <span v-if="filter.label">{{ filter.label }}</span>
        <input
          v-if="filter.type === 'date' || filter.type === 'text'"
          :type="filter.type"
          :value="filter.modelValue"
          :placeholder="filter.placeholder || ''"
          :class="[controlClass, filter.class || 'w-40']"
          @input="
            emit('apply-filters', {
              key: filter.key,
              value: ($event.target as HTMLInputElement).value,
            })
          "
        />
        <select
          v-else-if="filter.type === 'select'"
          :value="filter.modelValue"
          :class="[controlClass, filter.class || 'w-40']"
          @change="
            emit('apply-filters', {
              key: filter.key,
              value: ($event.target as HTMLSelectElement).value,
            })
          "
        >
          <option v-for="opt in filter.options" :key="opt.value" :value="opt.value">
            {{ opt.name }}
          </option>
        </select>
      </label>
      <BaseButton variant="secondary" size="md" @click="emit('apply-filters', { key: '_apply' })">
        <FunnelIcon class="mr-1.5 size-4" aria-hidden="true" />
        Filtrovat
      </BaseButton>
    </template>
  </div>
</template>
