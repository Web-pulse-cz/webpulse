<script setup lang="ts">
import { computed } from 'vue';
import { chartTokens, hexToRgba, tooltipRow, tooltipTitle } from '~/utils/charts';

// Teplotní mapa aktivit: řádek = aktivita (ve své barvě), sloupec = den/měsíc,
// sytost buňky podle počtu záznamů vůči maximu dané aktivity.
interface ActivitySeries {
  name: string;
  data: number[];
  color?: string;
}

const props = defineProps<{
  series: ActivitySeries[];
  axis: string[];
  title: string;
  description?: string;
}>();

const { isDark } = useThemeMode();

const height = computed(() => Math.max(160, props.series.length * 34 + 64));

const option = computed(() => {
  const t = chartTokens(isDark.value);
  const data: unknown[] = [];
  props.series.forEach((row, rowIndex) => {
    const max = Math.max(1, ...(row.data ?? []));
    (row.data ?? []).forEach((value, colIndex) => {
      const strength = value ? 0.25 + 0.75 * (value / max) : 0;
      data.push({
        value: [colIndex, rowIndex, value],
        itemStyle: { color: value ? hexToRgba(row.color ?? '#2F5BEA', strength) : t.empty },
        label: { color: strength > 0.6 ? '#FFFFFF' : t.textStrong },
      });
    });
  });

  return {
    grid: { left: 8, right: 8, top: 8, bottom: 8, containLabel: true },
    tooltip: {
      trigger: 'item',
      formatter: (p: { value: [number, number, number] }) => {
        const [col, row, value] = p.value;
        const s = props.series[row];
        return (
          tooltipTitle(props.axis[col] ?? '') +
          tooltipRow(s?.color ?? '#2F5BEA', s?.name ?? '', String(value))
        );
      },
    },
    xAxis: {
      type: 'category',
      data: props.axis,
      axisLine: { show: false },
      splitArea: { show: false },
    },
    yAxis: {
      type: 'category',
      data: props.series.map((s) => s.name),
      inverse: true,
      axisLine: { show: false },
      axisLabel: { color: t.textStrong, fontSize: 13, width: 160, overflow: 'truncate' },
    },
    // Heatmapa v ECharts vyžaduje visualMap; barvy ale určuje itemStyle každé buňky.
    visualMap: { show: false, dimension: 2, min: 0, max: 1, inRange: { opacity: 1 } },
    series: [
      {
        type: 'heatmap',
        data,
        label: {
          show: true,
          fontSize: 11,
          formatter: (p: { value: [number, number, number] }) => (p.value[2] ? p.value[2] : ''),
        },
        itemStyle: { borderColor: t.surface, borderWidth: 3, borderRadius: 4 },
        emphasis: { itemStyle: { borderColor: t.textStrong, borderWidth: 1 } },
      },
    ],
  };
});
</script>

<template>
  <BaseChart :title="title" :description="description" :option="option" :height="height" />
</template>
