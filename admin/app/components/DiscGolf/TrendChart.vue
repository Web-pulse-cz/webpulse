<script setup lang="ts">
import { computed } from 'vue';
import { CHART_PALETTE, tooltipRow, tooltipTitle } from '~/utils/charts';

interface ChartPoint {
  game_id: number;
  date: string;
  relative: number;
}

interface SeriesInput {
  name: string;
  data: ChartPoint[];
}

const props = defineProps({
  /**
   * Either a single player's chart array (ChartPoint[]) via `points`,
   * or multiple series via `series` for the combined multi-player chart.
   */
  points: {
    type: Array as () => ChartPoint[],
    required: false,
    default: () => [],
  },
  series: {
    type: Array as () => SeriesInput[],
    required: false,
    default: () => [],
  },
  /** Sparkline mode: tiny, chromeless inline chart for table rows. */
  sparkline: {
    type: Boolean,
    required: false,
    default: false,
  },
  height: {
    type: Number,
    required: false,
    default: 320,
  },
});

/** Source series (normalize single-points input into a one-series shape). */
const sourceSeries = computed<SeriesInput[]>(() =>
  props.series.length ? props.series : [{ name: '+/- par', data: props.points ?? [] }],
);

function fmtDate(d: string) {
  const [y, m, day] = d.split('-');
  return `${Number(day)}. ${Number(m)}. ${y}`;
}

/**
 * Unified, chronologically ordered list of GAMES across every series
 * (by date, then game id). One category per game — so multiple games on the
 * same day stay as separate points instead of collapsing.
 */
const games = computed(() => {
  const map = new Map<number, string>(); // game_id -> date
  sourceSeries.value.forEach((s) =>
    (s.data ?? []).forEach((p) => {
      if (!map.has(p.game_id)) map.set(p.game_id, p.date);
    }),
  );
  return Array.from(map.entries())
    .map(([id, date]) => ({ id, date }))
    .sort((a, b) => (a.date === b.date ? a.id - b.id : a.date < b.date ? -1 : 1));
});

const categories = computed(() => games.value.map((g) => fmtDate(g.date)));

/** Series aligned to the shared per-game axis (null where a player didn't play). */
const resolvedSeries = computed(() =>
  sourceSeries.value.map((s) => {
    const byGame: Record<number, number> = {};
    (s.data ?? []).forEach((p) => {
      byGame[p.game_id] = p.relative;
    });
    return {
      name: s.name,
      data: games.value.map((g) => (g.id in byGame ? byGame[g.id]! : null)),
    };
  }),
);

const hasData = computed(() =>
  resolvedSeries.value.some((s) => s.data.some((v) => v !== null && v !== undefined)),
);

const signed = (val: number) => (val > 0 ? `+${val}` : val === 0 ? 'E' : `${val}`);

const option = computed(() => {
  if (props.sparkline) {
    return {
      animation: false,
      grid: { left: 4, right: 4, top: 4, bottom: 4 },
      xAxis: { type: 'category', show: false, data: categories.value },
      yAxis: { type: 'value', show: false, inverse: true, scale: true },
      tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'none' },
        formatter: (params: { value: number | null }[]) =>
          params[0]?.value == null ? '' : signed(params[0].value),
      },
      series: [
        {
          type: 'line',
          data: resolvedSeries.value[0]?.data ?? [],
          color: CHART_PALETTE[0],
          lineStyle: { width: 2 },
          // bod i u hráče s jedinou hrou
          symbolSize: 4,
          connectNulls: true,
        },
      ],
    };
  }

  const multi = resolvedSeries.value.length > 1;
  return {
    legend: multi ? { type: 'scroll', top: 0, left: 0 } : undefined,
    grid: { left: 8, right: 16, top: multi ? 40 : 12, bottom: 8, containLabel: true },
    tooltip: {
      trigger: 'axis',
      formatter: (
        params: { axisValue: string; seriesName: string; value: number | null; color: string }[],
      ) =>
        tooltipTitle(params[0]?.axisValue ?? '') +
        params
          .map((p) => tooltipRow(p.color, p.seriesName, p.value == null ? '—' : signed(p.value)))
          .join(''),
    },
    xAxis: { type: 'category', data: categories.value, boundaryGap: false },
    yAxis: {
      type: 'value',
      inverse: true,
      axisLabel: { formatter: (val: number) => signed(Math.round(val)) },
    },
    series: resolvedSeries.value.map((s, index) => ({
      name: s.name,
      type: 'line',
      data: s.data,
      color: CHART_PALETTE[index % CHART_PALETTE.length],
      lineStyle: { width: 2.5 },
      symbolSize: 7,
      connectNulls: true,
      emphasis: { focus: 'series' },
    })),
  };
});
</script>

<template>
  <div>
    <BaseChart
      v-if="hasData"
      :option="option"
      :height="sparkline ? 40 : height"
      :width="sparkline ? 120 : '100%'"
    />
    <div
      v-else-if="!sparkline"
      class="flex items-center justify-center py-12 text-sm italic text-slate-500"
    >
      Zatím není dostatek dat pro graf.
    </div>
    <span v-else class="text-xs text-slate-400">—</span>
  </div>
</template>
