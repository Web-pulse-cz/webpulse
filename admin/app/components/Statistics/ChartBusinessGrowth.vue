<script setup lang="ts">
import { computed } from 'vue';
import { CHART_PALETTE, hexToRgba, tooltipRow, tooltipTitle } from '~/utils/charts';

// Růst byznysu: vývoj aktivit v čase (plošný graf), kolečkem/tažením lze přiblížit.
const props = defineProps({
  items: {
    type: Object,
    required: true,
  },
  activities: {
    type: Object,
    required: false,
    default: () => ({}),
  },
});

interface ActivitySeries {
  name: string;
  data: number[];
  color?: string;
}

const series = computed<ActivitySeries[]>(() => props.items.business?.series ?? []);
const axis = computed<string[]>(() => props.items.business?.axis ?? []);

const option = computed(() => ({
  legend: { type: 'scroll', top: 0, left: 0 },
  grid: {
    left: 8,
    right: 16,
    top: 40,
    bottom: axis.value.length > 40 ? 48 : 8,
    containLabel: true,
  },
  tooltip: {
    trigger: 'axis',
    formatter: (
      params: { axisValue: string; seriesName: string; value: number; color: string }[],
    ) => {
      const rows = params
        .filter((p) => p.value)
        .sort((a, b) => b.value - a.value)
        .map((p) => tooltipRow(p.color, p.seriesName, String(p.value)))
        .join('');
      return tooltipTitle(params[0]?.axisValue ?? '') + (rows || 'Žádná aktivita');
    },
  },
  xAxis: { type: 'category', boundaryGap: false, data: axis.value },
  yAxis: { type: 'value', minInterval: 1 },
  dataZoom: [
    { type: 'inside' },
    ...(axis.value.length > 40 ? [{ type: 'slider', height: 20, bottom: 8 }] : []),
  ],
  series: series.value.map((s, index) => {
    const color = s.color || CHART_PALETTE[index % CHART_PALETTE.length]!;
    return {
      name: s.name,
      type: 'line',
      smooth: 0.25,
      smoothMonotone: 'x',
      showSymbol: false,
      data: s.data,
      color,
      lineStyle: { width: 2, color },
      areaStyle: {
        color: {
          type: 'linear',
          x: 0,
          y: 0,
          x2: 0,
          y2: 1,
          colorStops: [
            { offset: 0, color: hexToRgba(color, 0.22) },
            { offset: 1, color: hexToRgba(color, 0) },
          ],
        },
      },
      emphasis: { focus: 'series' },
    };
  }),
}));
</script>

<template>
  <BaseChart
    class="mb-8"
    title="Růst byznysu"
    description="Vývoj byznysových aktivit v čase. Kolečkem myši nebo tažením graf přiblížíte."
    :option="option"
    :height="400"
  />
</template>
