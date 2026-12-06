<script setup lang="ts">
import { computed } from 'vue';
import VChart from 'vue-echarts';
import { chartTheme } from '~/utils/charts';

// Graf v jednotném vzhledu adminu (ECharts). Téma se přepíná se světlým/tmavým módem.
const props = withDefaults(
  defineProps<{
    option: Record<string, unknown>;
    height?: number | string;
    width?: number | string;
    title?: string;
    description?: string;
  }>(),
  { height: 360, width: '100%', title: '', description: '' },
);

const { isDark } = useThemeMode();
const theme = computed(() => chartTheme(isDark.value));

const toCss = (value: number | string) => (typeof value === 'number' ? `${value}px` : value);
const style = computed(() => ({ height: toCss(props.height), width: toCss(props.width) }));
</script>

<template>
  <figure class="m-0">
    <figcaption v-if="title" class="mb-3">
      <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
      <p v-if="description" class="mt-0.5 text-[13px] text-slate-500">{{ description }}</p>
    </figcaption>
    <VChart :option="option" :theme="theme" :style="style" autoresize />
  </figure>
</template>
