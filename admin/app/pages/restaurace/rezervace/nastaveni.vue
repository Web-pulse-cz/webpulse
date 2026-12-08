<script setup lang="ts">
import { inject, ref, watch } from 'vue';
import {
  ClockIcon,
  GlobeAltIcon,
  BellIcon,
  CalendarIcon,
  NoSymbolIcon,
} from '@heroicons/vue/24/outline';
import { PlusIcon, TrashIcon } from '@heroicons/vue/20/solid';

const { $toast } = useNuxtApp();
const { request, tables: loadTables } = useReservationApi();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const pageTitle = ref('Nastavení rezervací');
const breadcrumbs = ref([
  { name: 'Rezervace', link: '/restaurace/rezervace', current: false },
  { name: pageTitle.value, link: '/restaurace/rezervace/nastaveni', current: true },
]);

const DAYS = ['Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];

const loading = ref(true);
const saving = ref(false);
const tables = ref<any[]>([]);
const showBlock = ref(false);

const item = ref<any>({
  opening_hours: [],
  slot_interval_minutes: 30,
  default_duration_minutes: 120,
  last_booking_offset_minutes: 60,
  min_notice_minutes: 60,
  booking_horizon_days: 60,
  max_party_size: 8,
  max_guests_per_slot: null,
  online_enabled: true,
  auto_confirm: false,
  notify_email: '',
  send_guest_confirmation: true,
  reminder_enabled: true,
  reminder_hours_before: 24,
  exceptions: [],
  upcoming_blocks: [],
});
const { markClean } = useDirtyGuard(item);

const intervalOptions = [10, 15, 20, 30, 60].map((v) => ({ value: v, name: v + ' minut' }));
const durationOptions = [60, 90, 120, 150, 180, 240].map((v) => ({
  value: v,
  name: v % 60 ? `${Math.floor(v / 60)} h ${v % 60} min` : `${v / 60} h`,
}));
const noticeOptions = [
  { value: 0, name: 'Hned' },
  { value: 30, name: '30 minut předem' },
  { value: 60, name: '1 hodinu předem' },
  { value: 120, name: '2 hodiny předem' },
  { value: 240, name: '4 hodiny předem' },
  { value: 1440, name: 'Den předem' },
];

async function load() {
  loading.value = true;
  try {
    const r: any = await request('/settings');
    item.value = { ...r, notify_email: r.notify_email || '' };
    markClean();
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Nastavení se nepodařilo načíst.', severity: 'error' });
  } finally {
    loading.value = false;
  }
}

async function save(redirect = false) {
  saving.value = true;
  try {
    const r: any = await request('/settings', {
      method: 'POST',
      body: {
        ...item.value,
        notify_email: item.value.notify_email || null,
        max_guests_per_slot: item.value.max_guests_per_slot || null,
        upcoming_blocks: undefined,
      },
    });
    item.value = { ...r, notify_email: r.notify_email || '' };
    markClean();
    $toast.show({ summary: 'Hotovo', detail: 'Nastavení uloženo.', severity: 'success' });
    if (redirect) navigateTo('/restaurace/rezervace');
  } catch (e: any) {
    const first = e?.data && typeof e.data === 'object' ? Object.values(e.data)[0] : null;
    $toast.show({
      summary: 'Chyba',
      detail:
        e?.data?.message || (Array.isArray(first) ? first[0] : 'Nastavení se nepodařilo uložit.'),
      severity: 'error',
    });
  } finally {
    saving.value = false;
  }
}

function addException() {
  item.value.exceptions.push({
    date: isoDate(),
    is_closed: true,
    open: '11:00',
    close: '22:00',
    note: '',
  });
}

function copyMondayToWeekdays() {
  const mon = item.value.opening_hours[0];
  for (let i = 1; i < 5; i++) {
    Object.assign(item.value.opening_hours[i], {
      closed: mon.closed,
      open: mon.open,
      close: mon.close,
    });
  }
}

async function deleteBlock(id: number) {
  try {
    await request(`/block/${id}`, { method: 'DELETE' });
    item.value.upcoming_blocks = item.value.upcoming_blocks.filter((b: any) => b.id !== id);
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Blokaci se nepodařilo zrušit.', severity: 'error' });
  }
}

async function reloadBlocks() {
  const r: any = await request('/settings');
  item.value.upcoming_blocks = r.upcoming_blocks;
}

watch(selectedSiteHash, () => {
  load();
  loadTables().then((t) => (tables.value = t));
});

useHead({ title: pageTitle });
onMounted(() => {
  load();
  loadTables().then((t) => (tables.value = t));
});
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'save' }, { type: 'save-and-leave' }]"
      slug="reservations"
      :saving="saving"
      @save="save"
    />

    <div v-if="loading" class="bg-white h-96 animate-pulse rounded-xl ring-1 ring-slate-200" />

    <form
      v-else
      class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12"
      @submit.prevent="save(false)"
    >
      <div class="col-span-1 space-y-8 lg:col-span-8">
        <!-- Otevírací doba -->
        <LayoutContainer>
          <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div
                class="bg-amber-50 text-amber-600 flex size-8 items-center justify-center rounded-lg"
              >
                <ClockIcon class="size-5" />
              </div>
              <LayoutTitle class="!mb-0">Otevírací doba</LayoutTitle>
            </div>
            <button
              type="button"
              class="text-xs font-medium text-primary-600 hover:text-primary-500"
              @click="copyMondayToWeekdays"
            >
              Zkopírovat pondělí na všední dny
            </button>
          </div>
          <div class="divide-y divide-slate-100">
            <div
              v-for="(row, i) in item.opening_hours"
              :key="row.day"
              class="flex flex-wrap items-center gap-4 py-3"
            >
              <span class="w-24 text-sm font-medium text-slate-900">{{ DAYS[i] }}</span>
              <BaseFormSwitch
                :enabled="!row.closed"
                size="sm"
                enabled-text="Otevřeno"
                disabled-text="Zavřeno"
                :label="DAYS[i] + ' otevřeno'"
                @update:enabled="(v: boolean) => (row.closed = !v)"
              />
              <template v-if="!row.closed">
                <input
                  v-model="row.open"
                  type="time"
                  :aria-label="DAYS[i] + ' od'"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-primary-500 focus:ring-primary-500"
                />
                <span class="text-slate-400">–</span>
                <input
                  v-model="row.close"
                  type="time"
                  :aria-label="DAYS[i] + ' do'"
                  class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-primary-500 focus:ring-primary-500"
                />
              </template>
            </div>
          </div>
        </LayoutContainer>

        <!-- Výjimky -->
        <LayoutContainer>
          <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <div
                class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
              >
                <CalendarIcon class="size-5" />
              </div>
              <LayoutTitle class="!mb-0">Svátky a výjimky</LayoutTitle>
            </div>
            <BaseButton type="button" variant="secondary" size="sm" @click="addException">
              <PlusIcon class="-ml-0.5 mr-1 size-4" aria-hidden="true" /> Přidat den
            </BaseButton>
          </div>
          <p v-if="!item.exceptions.length" class="text-sm text-slate-500">
            Např. Štědrý den zavřeno, Silvestr do 2:00. Výjimka má přednost před běžnou otevírací
            dobou.
          </p>
          <div class="space-y-3">
            <div
              v-for="(ex, i) in item.exceptions"
              :key="i"
              class="flex flex-wrap items-end gap-3 rounded-lg bg-slate-50 p-3"
            >
              <BaseFormInput
                v-model="ex.date"
                label="Datum"
                type="date"
                :name="'ex_date_' + i"
                class="w-40"
              />
              <div class="pb-2">
                <BaseFormSwitch
                  :enabled="!ex.is_closed"
                  size="sm"
                  enabled-text="Otevřeno"
                  disabled-text="Zavřeno"
                  label="Otevřeno"
                  @update:enabled="(v: boolean) => (ex.is_closed = !v)"
                />
              </div>
              <template v-if="!ex.is_closed">
                <BaseFormInput
                  v-model="ex.open"
                  label="Od"
                  type="time"
                  :name="'ex_open_' + i"
                  class="w-28"
                />
                <BaseFormInput
                  v-model="ex.close"
                  label="Do"
                  type="time"
                  :name="'ex_close_' + i"
                  class="w-28"
                />
              </template>
              <BaseFormInput
                v-model="ex.note"
                label="Poznámka"
                :name="'ex_note_' + i"
                class="min-w-40 flex-1"
              />
              <button
                type="button"
                class="mb-1 rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-600"
                aria-label="Odebrat výjimku"
                @click="item.exceptions.splice(i, 1)"
              >
                <TrashIcon class="size-5" />
              </button>
            </div>
          </div>
        </LayoutContainer>

        <!-- Rezervace -->
        <LayoutContainer>
          <div class="mb-6 flex items-center gap-3">
            <div
              class="bg-emerald-50 text-emerald-600 flex size-8 items-center justify-center rounded-lg"
            >
              <GlobeAltIcon class="size-5" />
            </div>
            <LayoutTitle class="!mb-0">Online rezervace a kapacita</LayoutTitle>
          </div>
          <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <BaseFormSelect
              v-model="item.slot_interval_minutes"
              label="Nabízet časy po"
              name="slot_interval_minutes"
              :options="intervalOptions"
            />
            <BaseFormSelect
              v-model="item.default_duration_minutes"
              label="Běžná délka návštěvy"
              name="default_duration_minutes"
              :options="durationOptions"
            />
            <BaseFormInput
              v-model.number="item.last_booking_offset_minutes"
              label="Poslední rezervace (min před zavřením)"
              type="number"
              name="last_booking_offset_minutes"
              :min="0"
            />
            <BaseFormSelect
              v-model="item.min_notice_minutes"
              label="Rezervovat online nejpozději"
              name="min_notice_minutes"
              :options="noticeOptions"
            />
            <BaseFormInput
              v-model.number="item.booking_horizon_days"
              label="Rezervace dopředu (dní)"
              type="number"
              name="booking_horizon_days"
              :min="1"
            />
            <BaseFormInput
              v-model.number="item.max_party_size"
              label="Max. osob online (větší skupiny volají)"
              type="number"
              name="max_party_size"
              :min="1"
            />
            <BaseFormInput
              v-model.number="item.max_guests_per_slot"
              label="Max. hostů na jeden příchod (kuchyň)"
              type="number"
              name="max_guests_per_slot"
              placeholder="Bez omezení"
              :min="1"
            />
          </div>
        </LayoutContainer>
      </div>

      <div class="col-span-1 space-y-6 lg:sticky lg:top-24 lg:col-span-4">
        <LayoutContainer class="!py-6">
          <LayoutTitle class="text-sm text-slate-400">Online rezervace</LayoutTitle>
          <div class="mt-4 space-y-4 text-sm">
            <div class="flex items-center justify-between gap-3">
              <span class="text-slate-700">Rezervace z webu</span>
              <BaseFormSwitch
                v-model:enabled="item.online_enabled"
                size="sm"
                label="Rezervace z webu"
              />
            </div>
            <div class="flex items-center justify-between gap-3">
              <span class="text-slate-700">
                Potvrzovat automaticky
                <span class="block text-xs text-slate-500">Jinak čeká na ruční potvrzení.</span>
              </span>
              <BaseFormSwitch
                v-model:enabled="item.auto_confirm"
                size="sm"
                label="Potvrzovat automaticky"
              />
            </div>
          </div>
        </LayoutContainer>

        <LayoutContainer class="!py-6">
          <div class="flex items-center gap-2">
            <BellIcon class="size-4 text-slate-400" aria-hidden="true" />
            <LayoutTitle class="!mb-0 text-sm text-slate-400">Upozornění</LayoutTitle>
          </div>
          <div class="mt-4 space-y-4 text-sm">
            <BaseFormInput
              v-model="item.notify_email"
              label="E-mail pro nové rezervace"
              type="email"
              name="notify_email"
              placeholder="Jinak kontaktní e-mail webu"
            />
            <div class="flex items-center justify-between gap-3">
              <span class="text-slate-700">Potvrzení hostovi e-mailem</span>
              <BaseFormSwitch
                v-model:enabled="item.send_guest_confirmation"
                size="sm"
                label="Potvrzení hostovi"
              />
            </div>
            <div class="flex items-center justify-between gap-3">
              <span class="text-slate-700">Připomínka hostovi</span>
              <BaseFormSwitch
                v-model:enabled="item.reminder_enabled"
                size="sm"
                label="Připomínka hostovi"
              />
            </div>
            <BaseFormInput
              v-if="item.reminder_enabled"
              v-model.number="item.reminder_hours_before"
              label="Kolik hodin předem"
              type="number"
              name="reminder_hours_before"
              :min="1"
            />
            <p class="text-xs text-slate-500">
              Připomínka odchází e-mailem s odkazem na zrušení rezervace.
            </p>
          </div>
        </LayoutContainer>

        <LayoutContainer class="!py-6">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <NoSymbolIcon class="size-4 text-slate-400" aria-hidden="true" />
              <LayoutTitle class="!mb-0 text-sm text-slate-400">Blokace stolů</LayoutTitle>
            </div>
            <button
              type="button"
              class="text-xs font-medium text-primary-600 hover:text-primary-500"
              @click="showBlock = true"
            >
              Přidat
            </button>
          </div>
          <p v-if="!item.upcoming_blocks?.length" class="mt-3 text-sm text-slate-500">
            Žádné plánované blokace.
          </p>
          <ul v-else class="mt-3 divide-y divide-slate-100 text-sm">
            <li
              v-for="b in item.upcoming_blocks"
              :key="b.id"
              class="flex items-start justify-between gap-2 py-2"
            >
              <span class="text-slate-700">
                <strong class="font-medium">{{ formatDayCz(b.date) }}</strong
                ><br />
                {{ b.table_number ? 'Stůl ' + b.table_number : 'Celá restaurace' }} ·
                {{ b.time_from ? b.time_from + '–' + b.time_to : 'celý den' }}
                <template v-if="b.reason"> · {{ b.reason }}</template>
              </span>
              <button
                type="button"
                class="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600"
                aria-label="Zrušit blokaci"
                @click="deleteBlock(b.id)"
              >
                <TrashIcon class="size-4" />
              </button>
            </li>
          </ul>
        </LayoutContainer>
      </div>
    </form>

    <RestaurantReservationBlockDialog
      v-model:show="showBlock"
      :tables="tables"
      @saved="reloadBlocks"
    />
  </div>
</template>
