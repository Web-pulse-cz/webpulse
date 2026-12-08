<script setup lang="ts">
import { computed, inject, onBeforeUnmount, ref, watch } from 'vue';
import {
  ArrowPathIcon,
  ArrowsPointingOutIcon,
  UserPlusIcon,
  PlusIcon,
} from '@heroicons/vue/24/outline';

// Provozní režim pro tablet u vstupu: velká tlačítka, jen dnešek, obnovuje se samo.
const { $toast } = useNuxtApp();
const { request, tables: loadTables } = useReservationApi();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const pageTitle = ref('Provozní režim');
const breadcrumbs = ref([
  { name: 'Rezervace', link: '/restaurace/rezervace', current: false },
  { name: pageTitle.value, link: '/restaurace/rezervace/provoz', current: true },
]);

const day = ref<any>(null);
const tables = ref<any[]>([]);
const busyId = ref<number | null>(null);
const lastUpdate = ref<Date | null>(null);
const showDone = ref(false);
const quickAdd = ref({ show: false, walkIn: false });

async function load() {
  try {
    day.value = await request('/day', { query: { date: isoDate() } });
    lastUpdate.value = new Date();
  } catch {
    /* další pokus při příštím obnovení */
  }
}

const now = ref(new Date());
const nowMinutes = computed(() => now.value.getHours() * 60 + now.value.getMinutes());

const reservations = computed(() =>
  [...(day.value?.reservations || [])].sort((a: any, b: any) =>
    a.time_from.localeCompare(b.time_from),
  ),
);
const seated = computed(() => reservations.value.filter((r: any) => r.status === 'seated'));
const upcoming = computed(() =>
  reservations.value.filter((r: any) => ['pending', 'confirmed'].includes(r.status)),
);
const done = computed(() =>
  reservations.value.filter((r: any) => ['completed', 'cancelled', 'no_show'].includes(r.status)),
);

function lateness(r: any) {
  const diff = nowMinutes.value - (timeToMinutes(r.time_from) ?? 0);
  if (diff > 15) return { text: `${diff} min zpoždění`, cls: 'bg-red-100 text-red-800' };
  if (diff >= 0) return { text: 'Teď', cls: 'bg-amber-100 text-amber-800' };
  if (diff >= -30) return { text: `za ${-diff} min`, cls: 'bg-primary-100 text-primary-800' };
  return null;
}

async function setStatus(r: any, status: string) {
  busyId.value = r.id;
  try {
    await request(`/${r.id}/status`, { method: 'POST', body: { status } });
    await load();
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Stav se nepodařilo změnit.', severity: 'error' });
  } finally {
    busyId.value = null;
  }
}

const tableStatusClass: Record<string, string> = {
  available: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
  occupied: 'bg-red-50 text-red-800 ring-red-200',
  reserved: 'bg-amber-50 text-amber-900 ring-amber-200',
  blocked: 'bg-slate-100 text-slate-600 ring-slate-200',
  maintenance: 'bg-slate-100 text-slate-600 ring-slate-200',
};
const tableStatusLabel: Record<string, string> = {
  available: 'Volný',
  occupied: 'Obsazený',
  reserved: 'Brzy rezervace',
  blocked: 'Blokovaný',
  maintenance: 'Údržba',
};

function fullscreen() {
  try {
    document.documentElement.requestFullscreen?.();
  } catch {
    /* prohlížeč nepodporuje */
  }
}

let timer: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
  load();
  loadTables().then((t) => (tables.value = t));
  timer = setInterval(() => {
    now.value = new Date();
    if (!quickAdd.value.show) load();
  }, 60_000);
});
onBeforeUnmount(() => {
  if (timer) clearInterval(timer);
});
watch(selectedSiteHash, () => {
  load();
  loadTables().then((t) => (tables.value = t));
});

useHead({ title: pageTitle });
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader :title="pageTitle" :breadcrumbs="breadcrumbs" slug="reservations" />

    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-slate-900 first-letter:uppercase">
          {{ formatDayCz(isoDate()) }}
        </h2>
        <p class="text-sm text-slate-500">
          {{ day?.summary?.reservations ?? 0 }} rezervací · {{ day?.summary?.guests ?? 0 }} hostů
          <template v-if="lastUpdate">
            · aktualizováno
            {{ lastUpdate.toLocaleTimeString('cs-CZ', { hour: '2-digit', minute: '2-digit' }) }}
          </template>
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <BaseButton variant="secondary" size="lg" aria-label="Obnovit" @click="load">
          <ArrowPathIcon class="size-5" />
        </BaseButton>
        <BaseButton variant="secondary" size="lg" aria-label="Celá obrazovka" @click="fullscreen">
          <ArrowsPointingOutIcon class="size-5" />
        </BaseButton>
        <BaseButton variant="secondary" size="lg" @click="quickAdd = { show: true, walkIn: false }">
          <PlusIcon class="-ml-0.5 mr-1.5 size-5" /> Rezervace
        </BaseButton>
        <BaseButton variant="success" size="lg" @click="quickAdd = { show: true, walkIn: true }">
          <UserPlusIcon class="-ml-0.5 mr-1.5 size-5" /> Host bez rezervace
        </BaseButton>
      </div>
    </div>

    <!-- Stoly -->
    <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
      <div
        v-for="t in day?.tables || []"
        :key="t.id"
        class="rounded-xl p-3 ring-1"
        :class="tableStatusClass[t.live_status] || tableStatusClass.available"
      >
        <div class="font-display text-xl font-semibold">{{ t.number }}</div>
        <div class="text-xs">
          {{ tableStatusLabel[t.live_status] || t.live_status }} · {{ t.seats }} m.
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
      <!-- Přicházejí -->
      <section class="bg-white rounded-xl shadow-sm ring-1 ring-slate-200">
        <h3 class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">
          Přicházejí <span class="text-slate-400">({{ upcoming.length }})</span>
        </h3>
        <p v-if="!upcoming.length" class="px-5 py-10 text-center text-slate-500">
          Nikdo další nečeká.
        </p>
        <ul class="divide-y divide-slate-100">
          <li v-for="r in upcoming" :key="r.id" class="space-y-3 px-5 py-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div>
                <div class="text-lg font-semibold text-slate-900">
                  <span class="tabular-nums">{{ r.time_from }}</span> · {{ r.guest_full_name }}
                </div>
                <div class="text-sm text-slate-600">
                  {{ r.guests_count }} os. · stůl {{ r.table_label }}
                  <template v-if="r.status === 'pending'">
                    · <strong class="text-amber-700">nepotvrzeno</strong></template
                  >
                </div>
                <div v-if="r.note" class="mt-1 text-sm text-slate-800">📝 {{ r.note }}</div>
              </div>
              <span
                v-if="lateness(r)"
                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                :class="lateness(r)!.cls"
              >
                {{ lateness(r)!.text }}
              </span>
            </div>
            <div class="flex flex-wrap gap-2">
              <BaseButton
                variant="success"
                size="xl"
                class="flex-1"
                :loading="busyId === r.id"
                @click="setStatus(r, 'seated')"
              >
                Dorazili – usadit
              </BaseButton>
              <BaseButton
                variant="secondary"
                size="xl"
                :disabled="busyId === r.id"
                @click="setStatus(r, 'no_show')"
              >
                Nedorazili
              </BaseButton>
              <a
                v-if="r.guest_phone"
                :href="'tel:' + (r.guest_phone_prefix || '') + r.guest_phone.replace(/\s/g, '')"
                class="inline-flex items-center rounded-lg px-4 text-sm font-semibold text-primary-700 ring-1 ring-inset ring-primary-200 hover:bg-primary-50"
              >
                Zavolat
              </a>
            </div>
          </li>
        </ul>
      </section>

      <!-- U stolu -->
      <section class="bg-white rounded-xl shadow-sm ring-1 ring-slate-200">
        <h3 class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">
          U stolu <span class="text-slate-400">({{ seated.length }})</span>
        </h3>
        <p v-if="!seated.length" class="px-5 py-10 text-center text-slate-500">
          Zatím nikdo nesedí.
        </p>
        <ul class="divide-y divide-slate-100">
          <li
            v-for="r in seated"
            :key="r.id"
            class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
          >
            <div>
              <div class="text-lg font-semibold text-slate-900">Stůl {{ r.table_label }}</div>
              <div class="text-sm text-slate-600">
                {{ r.guest_full_name }} · {{ r.guests_count }} os. · od {{ r.time_from }}
                <template v-if="r.time_to"> · do {{ r.time_to }}</template>
              </div>
            </div>
            <BaseButton
              variant="secondary"
              size="xl"
              :loading="busyId === r.id"
              @click="setStatus(r, 'completed')"
            >
              Odešli – uvolnit
            </BaseButton>
          </li>
        </ul>
      </section>
    </div>

    <div v-if="done.length">
      <button
        type="button"
        class="text-sm font-medium text-slate-500 hover:text-slate-700"
        @click="showDone = !showDone"
      >
        {{ showDone ? 'Skrýt' : 'Zobrazit' }} vyřízené ({{ done.length }})
      </button>
      <ul
        v-if="showDone"
        class="bg-white mt-3 divide-y divide-slate-100 rounded-xl text-sm ring-1 ring-slate-200"
      >
        <li v-for="r in done" :key="r.id" class="flex justify-between px-5 py-3 text-slate-600">
          <span>{{ r.time_from }} · {{ r.guest_full_name }} · {{ r.guests_count }} os.</span>
          <span>{{ (RESERVATION_STATUS as any)[r.status]?.label }}</span>
        </li>
      </ul>
    </div>

    <RestaurantReservationQuickAdd
      v-model:show="quickAdd.show"
      :tables="tables"
      :date="isoDate()"
      :walk-in="quickAdd.walkIn"
      @saved="load"
    />
  </div>
</template>
