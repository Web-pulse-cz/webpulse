<script setup lang="ts">
import { computed, inject, ref, watch } from 'vue';

const { $toast } = useNuxtApp();
const { request } = useReservationApi();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const pageTitle = ref('Statistiky rezervací');
const breadcrumbs = ref([
  { name: 'Rezervace', link: '/restaurace/rezervace', current: false },
  { name: pageTitle.value, link: '/restaurace/rezervace/statistiky', current: true },
]);

const range = ref({ from: shiftIsoDate(isoDate(), -29), to: isoDate() });
const stats = ref<any>(null);
const loading = ref(false);

const presets = [
  { label: '7 dní', days: 7 },
  { label: '30 dní', days: 30 },
  { label: '90 dní', days: 90 },
];
function preset(days: number) {
  range.value = { from: shiftIsoDate(isoDate(), -(days - 1)), to: isoDate() };
}

async function load() {
  loading.value = true;
  try {
    stats.value = await request('/stats', {
      query: { date_from: range.value.from, date_to: range.value.to },
    });
  } catch {
    $toast.show({
      summary: 'Chyba',
      detail: 'Statistiky se nepodařilo načíst.',
      severity: 'error',
    });
  } finally {
    loading.value = false;
  }
}

watch(range, load, { deep: true });
watch(selectedSiteHash, load);

const pct = (v: number | null | undefined) =>
  v === null || v === undefined
    ? '–'
    : v.toLocaleString('cs-CZ', { maximumFractionDigits: 1 }) + ' %';

const dayOption = computed(() => {
  const rows = stats.value?.by_day || [];
  return {
    tooltip: { trigger: 'axis' },
    legend: { bottom: 0 },
    grid: { left: 40, right: 16, top: 16, bottom: 48 },
    xAxis: {
      type: 'category',
      data: rows.map((r: any) => {
        const [, m, d] = r.date.split('-');
        return `${Number(d)}. ${Number(m)}.`;
      }),
    },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      {
        name: 'Hosté',
        type: 'bar',
        data: rows.map((r: any) => r.guests),
        itemStyle: { color: CHART_PALETTE[0] },
      },
      {
        name: 'Rezervace',
        type: 'line',
        smooth: true,
        data: rows.map((r: any) => r.reservations),
        itemStyle: { color: CHART_PALETTE[2] },
      },
    ],
  };
});

const hourOption = computed(() => {
  const rows = stats.value?.by_hour || [];
  return {
    tooltip: { trigger: 'axis' },
    grid: { left: 40, right: 16, top: 16, bottom: 32 },
    xAxis: { type: 'category', data: rows.map((r: any) => r.hour) },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      {
        name: 'Příchody',
        type: 'bar',
        data: rows.map((r: any) => r.count),
        itemStyle: { color: CHART_PALETTE[0] },
      },
    ],
  };
});

const weekdayOption = computed(() => {
  const rows = stats.value?.by_weekday || [];
  return {
    tooltip: { trigger: 'axis' },
    grid: { left: 40, right: 16, top: 16, bottom: 32 },
    xAxis: { type: 'category', data: rows.map((r: any) => r.day) },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      {
        name: 'Rezervace',
        type: 'bar',
        data: rows.map((r: any) => r.count),
        itemStyle: { color: CHART_PALETTE[1] },
      },
    ],
  };
});

const sources = computed(() =>
  Object.entries(stats.value?.by_source || {})
    .map(([key, count]) => ({ label: RESERVATION_SOURCE[key] || key, count: Number(count) }))
    .sort((a, b) => b.count - a.count),
);
const sourceTotal = computed(() => sources.value.reduce((s, r) => s + r.count, 0) || 1);

useHead({ title: pageTitle });
onMounted(load);
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader :title="pageTitle" :breadcrumbs="breadcrumbs" slug="reservations" />

    <div class="flex flex-wrap items-end gap-3">
      <div class="inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium">
        <button
          v-for="p in presets"
          :key="p.days"
          type="button"
          class="rounded-md px-3 py-1.5 text-slate-600 hover:bg-white hover:text-slate-900"
          @click="preset(p.days)"
        >
          {{ p.label }}
        </button>
      </div>
      <BaseFormInput v-model="range.from" label="Od" type="date" name="stats_from" />
      <BaseFormInput v-model="range.to" label="Do" type="date" name="stats_to" />
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5" :class="loading ? 'opacity-60' : ''">
      <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
        <div class="text-xs font-medium text-slate-500">Rezervací</div>
        <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
          {{ stats?.total ?? '–' }}
        </div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
        <div class="text-xs font-medium text-slate-500">Hostů</div>
        <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
          {{ stats?.guests ?? '–' }}
        </div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
        <div class="text-xs font-medium text-slate-500">Průměrně osob</div>
        <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
          {{ stats?.avg_party_size?.toLocaleString('cs-CZ') ?? '–' }}
        </div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
        <div class="text-xs font-medium text-slate-500">Nedorazili</div>
        <div class="text-red-600 mt-1 font-display text-2xl font-semibold">
          {{ pct(stats?.no_show_rate) }}
        </div>
      </div>
      <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
        <div class="text-xs font-medium text-slate-500">Zrušeno</div>
        <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
          {{ pct(stats?.cancel_rate) }}
        </div>
      </div>
    </div>

    <LayoutContainer>
      <LayoutTitle>Hosté a rezervace po dnech</LayoutTitle>
      <BaseChart :option="dayOption" :height="320" />
    </LayoutContainer>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
      <LayoutContainer>
        <LayoutTitle>Kdy hosté chodí</LayoutTitle>
        <BaseChart :option="hourOption" :height="260" />
      </LayoutContainer>
      <LayoutContainer>
        <LayoutTitle>Dny v týdnu</LayoutTitle>
        <BaseChart :option="weekdayOption" :height="260" />
      </LayoutContainer>
      <LayoutContainer>
        <LayoutTitle>Odkud rezervace přichází</LayoutTitle>
        <p v-if="!sources.length" class="text-sm text-slate-500">Žádná data.</p>
        <ul class="space-y-3">
          <li v-for="s in sources" :key="s.label" class="text-sm">
            <div class="flex justify-between text-slate-700">
              <span>{{ s.label }}</span>
              <span class="tabular-nums">{{ s.count }}</span>
            </div>
            <div class="mt-1 h-2 rounded-full bg-slate-100">
              <div
                class="h-2 rounded-full bg-primary-500"
                :style="{ width: (s.count / sourceTotal) * 100 + '%' }"
              />
            </div>
          </li>
        </ul>
      </LayoutContainer>
    </div>
  </div>
</template>
