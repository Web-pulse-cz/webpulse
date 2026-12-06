// Grafy (Apache ECharts přes vue-echarts): registrace použitých modulů
// (tree-shaking) a téma napojené na barvy adminu pro světlý i tmavý vzhled.
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart, HeatmapChart, LineChart } from 'echarts/charts';
import {
  DataZoomComponent,
  GridComponent,
  LegendComponent,
  MarkLineComponent,
  TooltipComponent,
  VisualMapContinuousComponent,
} from 'echarts/components';

use([
  CanvasRenderer,
  BarChart,
  LineChart,
  HeatmapChart,
  GridComponent,
  TooltipComponent,
  LegendComponent,
  DataZoomComponent,
  MarkLineComponent,
  VisualMapContinuousComponent,
]);

/** Barvy sérií v pořadí: akcent Web Pulse, pak dobře rozlišitelné barvy. */
export const CHART_PALETTE = [
  '#2F5BEA',
  '#10B981',
  '#F59E0B',
  '#EF4444',
  '#8B5CF6',
  '#06B6D4',
  '#EC4899',
  '#14B8A6',
  '#F97316',
  '#64748B',
];

export const CHART_FONT = 'Inter, ui-sans-serif, system-ui, sans-serif';

export interface ChartTokens {
  text: string;
  textStrong: string;
  axis: string;
  grid: string;
  surface: string;
  empty: string;
  muted: string;
}

export function chartTokens(dark: boolean): ChartTokens {
  return dark
    ? {
        text: '#989EAA',
        textStrong: '#F0F2F5',
        axis: '#2E333C',
        grid: '#22262D',
        surface: '#16181D',
        empty: '#22262D',
        muted: '#4A505C',
      }
    : {
        text: '#5B6270',
        textStrong: '#16181D',
        axis: '#E4E7EC',
        grid: '#EEF0F3',
        surface: '#FFFFFF',
        empty: '#F2F4F7',
        muted: '#D0D5DD',
      };
}

/** ECharts téma (objekt předávaný do prop `theme`). */
export function chartTheme(dark: boolean): Record<string, unknown> {
  const t = chartTokens(dark);
  const axisCommon = {
    axisLine: { show: true, lineStyle: { color: t.axis } },
    axisTick: { show: false },
    axisLabel: { color: t.text, fontFamily: CHART_FONT, fontSize: 12 },
    splitLine: { show: false, lineStyle: { color: t.grid, type: 'dashed' } },
  };
  return {
    color: CHART_PALETTE,
    backgroundColor: 'transparent',
    textStyle: { fontFamily: CHART_FONT, color: t.text },
    legend: {
      textStyle: { color: t.text, fontFamily: CHART_FONT, fontSize: 12 },
      icon: 'circle',
      itemWidth: 8,
      itemHeight: 8,
      itemGap: 16,
      pageTextStyle: { color: t.text },
      pageIconColor: t.textStrong,
      pageIconInactiveColor: t.muted,
    },
    tooltip: {
      backgroundColor: t.surface,
      borderColor: t.axis,
      borderWidth: 1,
      padding: [8, 12],
      textStyle: { color: t.textStrong, fontFamily: CHART_FONT, fontSize: 13 },
      extraCssText: 'border-radius:8px;box-shadow:0 8px 24px rgba(16,24,40,.14);',
      axisPointer: {
        lineStyle: { color: t.muted },
        crossStyle: { color: t.muted },
        shadowStyle: { color: dark ? 'rgba(255,255,255,0.04)' : 'rgba(16,24,40,0.04)' },
      },
    },
    categoryAxis: axisCommon,
    valueAxis: {
      ...axisCommon,
      axisLabel: {
        ...axisCommon.axisLabel,
        // české formátování čísel (1 000 místo 1,000)
        formatter: (value: number) => value.toLocaleString('cs-CZ'),
      },
      axisLine: { show: false },
      splitLine: { show: true, lineStyle: { color: t.grid, type: 'dashed' } },
    },
    line: { symbol: 'circle', symbolSize: 6, lineStyle: { width: 2 } },
    bar: { itemStyle: { borderRadius: [4, 4, 0, 0] } },
    dataZoom: {
      backgroundColor: 'transparent',
      dataBackgroundColor: t.muted,
      fillerColor: dark ? 'rgba(96,128,247,0.15)' : 'rgba(47,91,234,0.08)',
      handleColor: t.surface,
      borderColor: t.axis,
      textStyle: { color: t.text },
    },
  };
}

/** Hex → rgba s průhledností (pro výplně a teplotní mapy). */
export function hexToRgba(hex: string, alpha: number): string {
  const h = (hex || '#2F5BEA').replace('#', '');
  const n = parseInt(h.length === 3 ? h.replace(/(.)/g, '$1$1') : h, 16);
  return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${alpha})`;
}

/** Tooltip – jeden řádek s barevnou tečkou. */
export function tooltipRow(color: string, label: string, value: string): string {
  return `<div style="display:flex;align-items:center;gap:8px;justify-content:space-between;min-width:160px"><span style="display:flex;align-items:center;gap:6px"><span style="width:8px;height:8px;border-radius:9999px;background:${color}"></span>${label}</span><b style="font-weight:600">${value}</b></div>`;
}

export function tooltipTitle(text: string): string {
  return `<div style="margin-bottom:6px;font-weight:600">${text}</div>`;
}

export function formatCzk(value: number): string {
  return `${(value ?? 0).toLocaleString('cs-CZ', { maximumFractionDigits: 0 })} Kč`;
}
