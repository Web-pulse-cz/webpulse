<script setup lang="ts">
import { computed } from 'vue';
import { CHART_PALETTE, chartTokens, tooltipRow, tooltipTitle } from '~/utils/charts';

// Kontakty podle fází: první řádek „Celkem“, pak jednotlivé fáze (trychtýř).
const props = defineProps({
  items: {
    type: Object, // { series: number[], axis: string[] }
    required: true,
  },
});

const { isDark } = useThemeMode();

const axis = computed<string[]>(() => props.items.axis ?? []);
const values = computed<number[]>(() => props.items.series ?? []);
const total = computed(() => values.value[0] || 0);

const percent = (value: number) => (total.value ? Math.round((value / total.value) * 100) : 0);

const height = computed(() => Math.max(220, axis.value.length * 44 + 32));

const option = computed(() => {
  const t = chartTokens(isDark.value);
  return {
    grid: { left: 8, right: 72, top: 8, bottom: 8, containLabel: true },
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      formatter: (params: { dataIndex: number; name: string; value: number; color: string }[]) => {
        const p = params[0]!;
        const share = p.dataIndex === 0 ? '' : ` · ${percent(p.value)} %`;
        return tooltipTitle(p.name) + tooltipRow(p.color, 'Kontakty', `${p.value}${share}`);
      },
    },
    xAxis: { type: 'value', minInterval: 1 },
    yAxis: {
      type: 'category',
      inverse: true,
      data: axis.value,
      axisLine: { show: false },
      axisLabel: { color: t.textStrong, fontSize: 13, width: 180, overflow: 'truncate' },
    },
    series: [
      {
        type: 'bar',
        barMaxWidth: 26,
        data: values.value.map((value, index) => ({
          value,
          itemStyle: {
            color: index === 0 ? t.muted : CHART_PALETTE[0],
            borderRadius: [0, 4, 4, 0],
          },
        })),
        label: {
          show: true,
          position: 'right',
          color: t.text,
          fontSize: 12,
          formatter: ({ value, dataIndex }: { value: number; dataIndex: number }) =>
            dataIndex === 0 ? `${value}` : `${value}  ·  ${percent(value)} %`,
        },
      },
    ],
  };
});
</script>

<template>
  <BaseChart
    title="Kontakty podle fáze"
    description="Počet kontaktů v jednotlivých fázích a jejich podíl z celku."
    :option="option"
    :height="height"
  />
</template>
