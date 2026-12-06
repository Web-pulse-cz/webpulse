<script setup lang="ts">
import { computed } from 'vue';
import { CHART_PALETTE, chartTokens, formatCzk, tooltipRow, tooltipTitle } from '~/utils/charts';

// Výdaje podle kategorií: sloupec utraceno přes šedý sloupec rozpočtu.
// Přečerpaná kategorie je červená.
interface CashflowPoint {
  x: string;
  y: number;
  goals?: { value: number }[];
  percentage?: number;
}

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

const { isDark } = useThemeMode();

const OVER = '#EF4444';

const points = computed<CashflowPoint[]>(() => props.items.cashflow ?? []);
const budgetOf = (p: CashflowPoint) => p.goals?.[0]?.value ?? 0;
const isOver = (p: CashflowPoint) => budgetOf(p) > 0 && p.y > budgetOf(p);

const summary = computed(() => props.items.cashflowSummary ?? {});

const option = computed(() => {
  const t = chartTokens(isDark.value);
  const many = points.value.length > 8;
  return {
    legend: {
      top: 0,
      left: 0,
      data: [
        { name: 'Utraceno', itemStyle: { color: CHART_PALETTE[0] } },
        { name: 'Rozpočet', itemStyle: { color: t.muted } },
      ],
    },
    grid: { left: 8, right: 8, top: 40, bottom: 8, containLabel: true },
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      formatter: (params: { dataIndex: number }[]) => {
        const p = points.value[params[0]?.dataIndex ?? 0];
        if (!p) return '';
        const budget = budgetOf(p);
        const rest = budget - p.y;
        let html =
          tooltipTitle(p.x) +
          tooltipRow(isOver(p) ? OVER : CHART_PALETTE[0]!, 'Utraceno', formatCzk(p.y));
        if (budget > 0) {
          html += tooltipRow(t.muted, 'Rozpočet', formatCzk(budget));
          html += tooltipRow(
            'transparent',
            rest >= 0 ? 'Zbývá' : 'Přečerpáno',
            formatCzk(Math.abs(rest)),
          );
        }
        return html;
      },
    },
    xAxis: {
      type: 'category',
      data: points.value.map((p) => p.x),
      axisLabel: {
        interval: 0,
        rotate: many ? 35 : 0,
        width: many ? 110 : 140,
        overflow: 'truncate',
      },
    },
    yAxis: {
      type: 'value',
      axisLabel: {
        formatter: (v: number) =>
          `${v.toLocaleString('cs-CZ', { notation: 'compact', maximumFractionDigits: 1 })} Kč`,
      },
    },
    series: [
      {
        name: 'Rozpočet',
        type: 'bar',
        barMaxWidth: 44,
        barGap: '-100%',
        z: 1,
        itemStyle: { color: t.empty, borderColor: t.muted, borderType: 'dashed', borderWidth: 1 },
        emphasis: { disabled: true },
        data: points.value.map(budgetOf),
      },
      {
        name: 'Utraceno',
        type: 'bar',
        barMaxWidth: 44,
        barGap: '-100%',
        z: 2,
        data: points.value.map((p) => ({
          value: p.y,
          itemStyle: { color: isOver(p) ? OVER : CHART_PALETTE[0] },
        })),
      },
    ],
  };
});
</script>

<template>
  <div>
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
      <div class="bg-white rounded-xl p-4 ring-1 ring-slate-200">
        <p class="text-[13px] text-slate-500">Celkové příjmy</p>
        <p class="text-emerald-700 mt-1 text-xl font-semibold tabular-nums">
          {{ formatCzk(summary.income) }}
        </p>
      </div>
      <div class="bg-white rounded-xl p-4 ring-1 ring-slate-200">
        <p class="text-[13px] text-slate-500">Celkové výdaje</p>
        <p class="text-red-700 mt-1 text-xl font-semibold tabular-nums">
          {{ formatCzk(summary.expense) }}
        </p>
      </div>
      <div class="bg-white rounded-xl p-4 ring-1 ring-slate-200">
        <p class="text-[13px] text-slate-500">Rozdíl</p>
        <p
          class="mt-1 text-xl font-semibold tabular-nums"
          :class="(summary.difference ?? 0) >= 0 ? 'text-emerald-700' : 'text-red-700'"
        >
          {{ formatCzk(summary.difference) }}
        </p>
      </div>
    </div>

    <BaseChart
      title="Výdaje podle kategorií"
      description="Barevný sloupec je utraceno, šedý rámeček rozpočet. Červeně kategorie nad rozpočtem."
      :option="option"
      :height="420"
    />
  </div>
</template>
