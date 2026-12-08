<script setup lang="ts">
import { computed, inject, onBeforeUnmount, ref, watch } from 'vue';
import _ from 'lodash';
import {
  ChevronLeftIcon,
  ChevronRightIcon,
  Cog6ToothIcon,
  ChartBarIcon,
  DeviceTabletIcon,
  NoSymbolIcon,
  UserPlusIcon,
} from '@heroicons/vue/24/outline';
import { definePageMeta } from '#imports';

const { $toast } = useNuxtApp();
const route = useRoute();
const router = useRouter();
const { request, tables: loadTables } = useReservationApi();

const pageTitle = ref('Rezervace');
const breadcrumbs = ref([{ name: pageTitle.value, link: '/restaurace/rezervace', current: true }]);

const view = computed(() => (route.query.view === 'seznam' ? 'list' : 'day'));
function setView(v: 'day' | 'list') {
  router.replace({ query: { ...route.query, view: v === 'list' ? 'seznam' : undefined } });
}

/* ───────────── Den ───────────── */
const date = ref<string>((route.query.datum as string) || isoDate());
const day = ref<any>(null);
const dayLoading = ref(false);
const tables = ref<any[]>([]);
const busyId = ref<number | null>(null);

const quickAdd = ref({
  show: false,
  walkIn: false,
  time: null as string | null,
  tableId: null as number | null,
});
const showBlock = ref(false);

async function loadDay(silent = false) {
  if (!silent) dayLoading.value = true;
  try {
    day.value = await request('/day', { query: { date: date.value } });
  } catch {
    if (!silent)
      $toast.show({ summary: 'Chyba', detail: 'Nepodařilo se načíst den.', severity: 'error' });
  } finally {
    dayLoading.value = false;
  }
}

watch(date, (d) => {
  router.replace({ query: { ...route.query, datum: d === isoDate() ? undefined : d } });
  loadDay();
});

const dayReservations = computed(() =>
  [...(day.value?.reservations || [])].sort((a: any, b: any) =>
    a.time_from.localeCompare(b.time_from),
  ),
);
const pending = computed(() => dayReservations.value.filter((r: any) => r.status === 'pending'));

async function changeStatus(reservation: any, status: string) {
  busyId.value = reservation.id;
  try {
    await request(`/${reservation.id}/status`, { method: 'POST', body: { status } });
    await loadDay(true);
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Stav se nepodařilo změnit.', severity: 'error' });
  } finally {
    busyId.value = null;
  }
}

function openQuickAdd(
  opts: { walkIn?: boolean; time?: string | null; tableId?: number | null } = {},
) {
  quickAdd.value = {
    show: true,
    walkIn: !!opts.walkIn,
    time: opts.time ?? null,
    tableId: opts.tableId ?? null,
  };
}

async function deleteBlock(id: number) {
  try {
    await request(`/block/${id}`, { method: 'DELETE' });
    loadDay(true);
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Blokaci se nepodařilo zrušit.', severity: 'error' });
  }
}

// Dnešek se obnovuje sám, ať obsluha vidí nové rezervace z webu
let refreshTimer: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
  refreshTimer = setInterval(() => {
    if (view.value === 'day' && date.value === isoDate() && !quickAdd.value.show) loadDay(true);
  }, 60_000);
});
onBeforeUnmount(() => {
  if (refreshTimer) clearInterval(refreshTimer);
});

/* ───────────── Seznam ───────────── */
const loading = ref(false);
const error = ref(false);
const searchString = ref(inject('searchString', ''));
const selectedSiteHash = ref(inject('selectedSiteHash', ''));
const tableQuery = useListQuery(
  {
    search: null as string | null,
    paginate: 25,
    page: 1,
    orderBy: 'date',
    orderWay: 'desc',
    date_from: '',
    date_to: '',
    status: '',
  },
  { searchString },
);
const items = ref([]);

const inlineFilters = computed(() => [
  { key: 'date_from', label: 'Od', type: 'date', modelValue: tableQuery.value.date_from },
  { key: 'date_to', label: 'Do', type: 'date', modelValue: tableQuery.value.date_to },
  {
    key: 'status',
    label: 'Stav',
    type: 'select',
    modelValue: tableQuery.value.status,
    options: [{ value: '', name: 'Všechny stavy' }, ...RESERVATION_STATUS_OPTIONS],
  },
]);

function onApplyFilters(payload: { key: string; value?: string }) {
  if (payload.key === '_apply') {
    tableQuery.value.page = 1;
    loadItems();
    return;
  }
  (tableQuery.value as any)[payload.key] = payload.value || '';
}

const isFiltered = computed(
  () =>
    !!tableQuery.value.search ||
    !!tableQuery.value.date_from ||
    !!tableQuery.value.date_to ||
    !!tableQuery.value.status,
);

function clearFilters() {
  tableQuery.value.date_from = '';
  tableQuery.value.date_to = '';
  tableQuery.value.status = '';
  tableQuery.value.search = null;
  tableQuery.value.page = 1;
  searchString.value = '';
  loadItems();
}

async function loadItems() {
  error.value = false;
  loading.value = true;
  const query: Record<string, any> = {
    paginate: tableQuery.value.paginate,
    page: tableQuery.value.page,
    orderBy: tableQuery.value.orderBy,
    orderWay: tableQuery.value.orderWay,
  };
  if (tableQuery.value.search) query.search = tableQuery.value.search;
  if (tableQuery.value.date_from) query.date_from = tableQuery.value.date_from;
  if (tableQuery.value.date_to) query.date_to = tableQuery.value.date_to;
  if (tableQuery.value.status) query.status = tableQuery.value.status;

  await request('', { query })
    .then((r: any) => {
      items.value = r;
      tableQuery.value.page = r.page;
    })
    .catch(() => {
      error.value = true;
    })
    .finally(() => {
      loading.value = false;
    });
}

async function deleteItem(id: number) {
  await request('/' + id, { method: 'DELETE' })
    .then(() => {
      $toast.show({ summary: 'Smazáno', severity: 'success' });
    })
    .catch(() => {
      $toast.show({ summary: 'Chyba', detail: 'Nepodařilo se smazat položku.', severity: 'error' });
    })
    .finally(() => {
      loadItems();
    });
}

function updateSort(column: string) {
  if (tableQuery.value.orderBy === column)
    tableQuery.value.orderWay = tableQuery.value.orderWay === 'asc' ? 'desc' : 'asc';
  else {
    tableQuery.value.orderBy = column;
    tableQuery.value.orderWay = 'asc';
  }
  loadItems();
}
function updatePage(page: number) {
  tableQuery.value.page = page;
  loadItems();
}
function updatePerPage(perPage: number) {
  tableQuery.value.paginate = perPage;
  tableQuery.value.page = 1;
  loadItems();
}

const debouncedLoadItems = _.debounce(loadItems, 400);
watch(searchString, () => {
  if ((tableQuery.value.search ?? '') === (searchString.value ?? '')) return;
  tableQuery.value.search = searchString.value;
  tableQuery.value.page = 1;
  if (view.value === 'day') setView('list');
  debouncedLoadItems();
});

const statusMap = Object.fromEntries(
  Object.entries(RESERVATION_STATUS).map(([key, s]) => [
    key,
    {
      label: s.label,
      class: s.dot.replace('-500', '-50').replace('-600', '-50').replace('-400', '-100'),
    },
  ]),
);
const sourceMap = Object.fromEntries(
  Object.entries(RESERVATION_SOURCE).map(([key, label]) => [
    key,
    { label, class: 'bg-slate-100 text-slate-700' },
  ]),
);

function reloadAll() {
  if (view.value === 'day') loadDay(true);
  else loadItems();
}

watch(view, (v) => (v === 'day' ? loadDay() : loadItems()));
watch(selectedSiteHash, () => {
  loadTables().then((t) => (tables.value = t));
  reloadAll();
});

useHead({ title: pageTitle });
onMounted(() => {
  loadTables().then((t) => (tables.value = t));
  if (view.value === 'day') loadDay();
  else loadItems();
});
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div class="space-y-6">
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'add-dialog', text: 'Nová rezervace' }]"
      slug="reservations"
      @add-dialog="openQuickAdd()"
    />

    <!-- Přepínač pohledu a nástroje -->
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="inline-flex rounded-lg bg-slate-100 p-1 text-sm font-medium">
        <button
          type="button"
          class="rounded-md px-3 py-1.5 transition-colors"
          :class="
            view === 'day'
              ? 'bg-white text-slate-900 shadow-sm'
              : 'text-slate-600 hover:text-slate-900'
          "
          @click="setView('day')"
        >
          Den
        </button>
        <button
          type="button"
          class="rounded-md px-3 py-1.5 transition-colors"
          :class="
            view === 'list'
              ? 'bg-white text-slate-900 shadow-sm'
              : 'text-slate-600 hover:text-slate-900'
          "
          @click="setView('list')"
        >
          Všechny rezervace
        </button>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-sm">
        <NuxtLink
          to="/restaurace/rezervace/provoz"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        >
          <DeviceTabletIcon class="size-4" aria-hidden="true" /> Provozní režim
        </NuxtLink>
        <NuxtLink
          to="/restaurace/rezervace/statistiky"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        >
          <ChartBarIcon class="size-4" aria-hidden="true" /> Statistiky
        </NuxtLink>
        <NuxtLink
          to="/restaurace/rezervace/nastaveni"
          class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
        >
          <Cog6ToothIcon class="size-4" aria-hidden="true" /> Nastavení
        </NuxtLink>
      </div>
    </div>

    <!-- ───────────── DEN ───────────── -->
    <template v-if="view === 'day'">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          <BaseButton
            variant="secondary"
            icon
            aria-label="Předchozí den"
            @click="date = shiftIsoDate(date, -1)"
          >
            <ChevronLeftIcon class="size-4" />
          </BaseButton>
          <BaseButton variant="secondary" :disabled="date === isoDate()" @click="date = isoDate()"
            >Dnes</BaseButton
          >
          <BaseButton
            variant="secondary"
            icon
            aria-label="Další den"
            @click="date = shiftIsoDate(date, 1)"
          >
            <ChevronRightIcon class="size-4" />
          </BaseButton>
          <input
            v-model="date"
            type="date"
            aria-label="Vybrat den"
            class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:ring-primary-500"
          />
          <h2 class="ml-1 text-lg font-semibold text-slate-900 first-letter:uppercase">
            {{ formatDayCz(date) }}
          </h2>
        </div>
        <div class="flex flex-wrap gap-2">
          <BaseButton variant="secondary" @click="showBlock = true">
            <NoSymbolIcon class="-ml-0.5 mr-1.5 size-4" aria-hidden="true" /> Blokovat
          </BaseButton>
          <BaseButton
            v-if="date === isoDate()"
            variant="success"
            @click="openQuickAdd({ walkIn: true })"
          >
            <UserPlusIcon class="-ml-0.5 mr-1.5 size-4" aria-hidden="true" /> Host bez rezervace
          </BaseButton>
        </div>
      </div>

      <div
        v-if="day?.closed"
        class="rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-700 ring-1 ring-slate-200"
      >
        Podle otevírací doby máte v tento den zavřeno<template v-if="day?.note">
          ({{ day.note }})</template
        >. Online rezervace se nenabízí.
      </div>
      <div
        v-else-if="day?.note"
        class="rounded-xl bg-primary-50 px-4 py-3 text-sm text-primary-900"
      >
        Upravená otevírací doba {{ day.open }}–{{ day.close }}: {{ day.note }}
      </div>

      <!-- Souhrn -->
      <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
          <div class="text-xs font-medium text-slate-500">Rezervace</div>
          <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
            {{ day?.summary?.reservations ?? '–' }}
          </div>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
          <div class="text-xs font-medium text-slate-500">Hostů</div>
          <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
            {{ day?.summary?.guests ?? '–' }}
          </div>
        </div>
        <div
          class="rounded-xl p-4 shadow-sm ring-1"
          :class="day?.summary?.pending ? 'bg-amber-50 ring-amber-200' : 'bg-white ring-slate-200'"
        >
          <div
            class="text-xs font-medium"
            :class="day?.summary?.pending ? 'text-amber-800' : 'text-slate-500'"
          >
            Čeká na potvrzení
          </div>
          <div
            class="mt-1 font-display text-2xl font-semibold"
            :class="day?.summary?.pending ? 'text-amber-900' : 'text-slate-900'"
          >
            {{ day?.summary?.pending ?? '–' }}
          </div>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200">
          <div class="text-xs font-medium text-slate-500">Právě usazení</div>
          <div class="mt-1 font-display text-2xl font-semibold text-slate-900">
            {{ day?.summary?.seated ?? '–' }}
          </div>
        </div>
      </div>

      <!-- Čeká na potvrzení -->
      <div v-if="pending.length" class="bg-amber-50 ring-amber-200 rounded-xl p-4 ring-1">
        <h3 class="text-amber-900 text-sm font-semibold">Nové rezervace k potvrzení</h3>
        <ul class="mt-3 divide-y divide-amber-200/70">
          <li
            v-for="r in pending"
            :key="r.id"
            class="flex flex-wrap items-center justify-between gap-3 py-2.5"
          >
            <NuxtLink
              :to="'/restaurace/rezervace/' + r.id"
              class="text-sm text-amber-950 hover:underline"
            >
              <strong>{{ r.time_from }}</strong> · {{ r.guest_full_name }} ·
              {{ r.guests_count }} os. · stůl
              {{ r.table_label }}
              <span v-if="r.source === 'web'" class="text-amber-800 ml-1 text-xs">(z webu)</span>
            </NuxtLink>
            <RestaurantReservationStatusActions
              :status="r.status"
              :busy="busyId === r.id"
              @change="(s) => changeStatus(r, s)"
            />
          </li>
        </ul>
      </div>

      <div
        v-if="dayLoading && !day"
        class="bg-white h-64 animate-pulse rounded-xl ring-1 ring-slate-200"
      />
      <RestaurantReservationTimeline
        v-else-if="day"
        :day="day"
        @open="(r) => router.push('/restaurace/rezervace/' + r.id)"
        @create="(p) => openQuickAdd({ time: p.time, tableId: p.table_id })"
      />

      <!-- Seznam dne -->
      <div class="bg-white overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
          <h3 class="text-sm font-semibold text-slate-900">Rezervace dne</h3>
          <span class="text-xs text-slate-500">{{ dayReservations.length }} celkem</span>
        </div>
        <p v-if="!dayReservations.length" class="px-4 py-8 text-center text-sm text-slate-500">
          Na tento den zatím nejsou žádné rezervace.
        </p>
        <ul v-else class="divide-y divide-slate-100">
          <li
            v-for="r in dayReservations"
            :key="r.id"
            class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3"
            :class="['cancelled', 'no_show', 'completed'].includes(r.status) ? 'opacity-60' : ''"
          >
            <span class="w-12 text-sm font-semibold tabular-nums text-slate-900">{{
              r.time_from
            }}</span>
            <NuxtLink :to="'/restaurace/rezervace/' + r.id" class="min-w-40 flex-1 hover:underline">
              <span class="text-sm font-medium text-slate-900">{{ r.guest_full_name }}</span>
              <span class="block text-xs text-slate-500">
                {{ r.guests_count }} os. · stůl {{ r.table_label || '–' }} ·
                {{ RESERVATION_SOURCE[r.source] || r.source }}
                <template v-if="r.guest_phone">
                  · {{ r.guest_phone_prefix }} {{ r.guest_phone }}</template
                >
                <template v-if="r.note"> · {{ r.note }}</template>
              </span>
            </NuxtLink>
            <span
              class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"
            >
              <span
                class="size-1.5 rounded-full"
                :class="(RESERVATION_STATUS as any)[r.status]?.dot"
                aria-hidden="true"
              />
              {{ (RESERVATION_STATUS as any)[r.status]?.label || r.status }}
            </span>
            <RestaurantReservationStatusActions
              :status="r.status"
              :busy="busyId === r.id"
              @change="(s) => changeStatus(r, s)"
            />
          </li>
        </ul>
      </div>

      <!-- Blokace dne -->
      <div
        v-if="day?.blocks?.length"
        class="bg-white rounded-xl p-4 shadow-sm ring-1 ring-slate-200"
      >
        <h3 class="text-sm font-semibold text-slate-900">Blokace</h3>
        <ul class="mt-2 divide-y divide-slate-100 text-sm">
          <li
            v-for="b in day.blocks"
            :key="b.id"
            class="flex items-center justify-between gap-3 py-2"
          >
            <span class="text-slate-700">
              {{
                b.table_id
                  ? 'Stůl ' +
                    (day.tables.find((t: any) => t.id === b.table_id)?.number ?? b.table_id)
                  : 'Celá restaurace'
              }}
              · {{ b.time_from ? b.time_from + '–' + b.time_to : 'celý den' }}
              <template v-if="b.reason"> · {{ b.reason }}</template>
            </span>
            <button
              type="button"
              class="text-red-600 text-xs font-medium hover:text-red-500"
              @click="deleteBlock(b.id)"
            >
              Zrušit blokaci
            </button>
          </li>
        </ul>
      </div>
    </template>

    <!-- ───────────── SEZNAM ───────────── -->
    <BaseTable
      v-else
      searchable
      :inline-filters="inlineFilters"
      add-link="/restaurace/rezervace/pridat"
      add-label="Nová rezervace"
      :items="items"
      :columns="[
        { key: 'id', name: 'ID', type: 'text', width: 50, hidden: true, sortable: true },
        { key: 'date', name: 'Datum', type: 'date', width: 100, hidden: false, sortable: true },
        { key: 'time_from', name: 'Čas', type: 'text', width: 60, hidden: false, sortable: true },
        {
          key: 'guest_full_name',
          name: 'Host',
          type: 'text',
          width: 150,
          hidden: false,
          sortable: false,
        },
        {
          key: 'guests_count',
          name: 'Hostů',
          type: 'number',
          width: 50,
          hidden: false,
          sortable: true,
        },
        {
          key: 'table_label',
          name: 'Stůl',
          type: 'text',
          width: 60,
          hidden: false,
          sortable: false,
        },
        {
          key: 'guest_phone',
          name: 'Telefon',
          type: 'text',
          width: 100,
          hidden: true,
          sortable: false,
        },
        {
          key: 'status',
          name: 'Stav',
          type: 'mapped',
          width: 80,
          hidden: false,
          sortable: true,
          map: statusMap,
        },
        {
          key: 'source',
          name: 'Zdroj',
          type: 'mapped',
          width: 60,
          hidden: true,
          sortable: true,
          map: sourceMap,
        },
      ]"
      :actions="[{ type: 'edit' }, { type: 'delete' }]"
      :loading="loading"
      :error="error"
      singular="Rezervace"
      plural="Rezervace"
      :query="tableQuery"
      slug="reservations"
      :filtered="isFiltered"
      @apply-filters="onApplyFilters"
      @delete-item="deleteItem"
      @retry="loadItems"
      @clear-filters="clearFilters"
      @update-sort="updateSort"
      @update-page="updatePage"
      @update-per-page="updatePerPage"
    />

    <RestaurantReservationQuickAdd
      v-model:show="quickAdd.show"
      :tables="tables"
      :date="date"
      :time="quickAdd.time"
      :table-id="quickAdd.tableId"
      :walk-in="quickAdd.walkIn"
      @saved="reloadAll"
    />
    <RestaurantReservationBlockDialog
      v-model:show="showBlock"
      :tables="tables"
      :date="date"
      @saved="loadDay(true)"
    />
  </div>
</template>
