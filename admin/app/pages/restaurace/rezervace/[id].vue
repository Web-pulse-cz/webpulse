<script setup lang="ts">
import { computed, inject, ref, watch } from 'vue';
import _ from 'lodash';
import { Form } from 'vee-validate';
import {
  CalendarDaysIcon,
  UserIcon,
  ChatBubbleLeftIcon,
  ExclamationTriangleIcon,
  SparklesIcon,
} from '@heroicons/vue/24/outline';

const { $toast } = useNuxtApp();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));
const route = useRoute();
const router = useRouter();
const { request, tables: loadTablesRaw } = useReservationApi();
const { formRef, validateForm } = useFormValidation();
const loading = ref(false);
const isNew = computed(() => route.params.id === 'pridat');

const pageTitle = ref(isNew.value ? 'Nová rezervace' : 'Detail rezervace');
const breadcrumbs = ref([
  { name: 'Rezervace', link: '/restaurace/rezervace', current: false },
  { name: pageTitle.value, link: '/restaurace/rezervace/pridat', current: true },
]);

const rawTables = ref<any[]>([]);
const tables = computed(() =>
  rawTables.value.map((t: any) => ({
    value: t.id,
    name:
      'Stůl ' +
      t.number +
      (t.name ? ' — ' + t.name : '') +
      ' (' +
      t.seats +
      ' míst)' +
      (check.value && !check.value.free_table_ids?.includes(t.id) ? ' · obsazeno' : ''),
  })),
);
const extraTableOptions = computed(() =>
  rawTables.value
    .filter((t: any) => t.id !== item.value.table_id)
    .map((t: any) => ({ id: t.id, name: 'Stůl ' + t.number + ' (' + t.seats + ' míst)' })),
);

const item = ref<any>({
  id: null,
  table_id: null,
  extra_table_ids: [] as number[],
  date: '',
  time_from: '',
  time_to: '',
  guest_first_name: '',
  guest_last_name: '',
  guest_phone_prefix: '+420',
  guest_phone: '',
  guest_email: '',
  guests_count: 2,
  customer_id: null,
  is_registered_customer: false,
  status: 'confirmed',
  source: 'phone',
  note: '',
});

const notifyGuest = ref(false);
const { markClean } = useDirtyGuard(item);

const sourceOptions = RESERVATION_SOURCE_OPTIONS;
const statusOptions = RESERVATION_STATUS_OPTIONS;

/* ── Kontrola dostupnosti a návrh stolu ── */
const check = ref<any>(null);
const confirmWarnings = ref<string[]>([]);

const runCheck = _.debounce(async () => {
  if (!item.value.date || !item.value.time_from || !item.value.guests_count) {
    check.value = null;
    return;
  }
  try {
    const query: Record<string, any> = {
      date: item.value.date,
      time_from: item.value.time_from,
      guests: item.value.guests_count,
    };
    if (item.value.time_to) query.time_to = item.value.time_to;
    if (item.value.id) query.exclude_id = item.value.id;
    const ids = [item.value.table_id, ...(item.value.extra_table_ids || [])].filter(Boolean);
    if (ids.length) query['table_ids[]'] = ids;
    check.value = await request('/suggest', { query });
  } catch {
    check.value = null;
  }
}, 300);

watch(
  () => [
    item.value.date,
    item.value.time_from,
    item.value.time_to,
    item.value.guests_count,
    item.value.table_id,
    (item.value.extra_table_ids || []).join(','),
  ],
  () => runCheck(),
);

function applySuggestion() {
  const s = check.value?.suggestion;
  if (!s) return;
  item.value.table_id = s.table_id;
  item.value.extra_table_ids = s.extra_table_ids || [];
}

const lowCapacity = computed(
  () => check.value && item.value.table_id && check.value.seats < Number(item.value.guests_count),
);

/* ── Načtení a uložení ── */
async function loadItem() {
  loading.value = true;
  await request('/' + route.params.id)
    .then((r: any) => {
      item.value = { ...r, extra_table_ids: r.extra_table_ids || [] };
      pageTitle.value = r.guest_full_name + ' — ' + r.date;
      breadcrumbs.value[1] = {
        name: pageTitle.value,
        link: '/restaurace/rezervace/' + route.params.id,
        current: true,
      };
    })
    .finally(() => {
      loading.value = false;
      markClean();
    });
}

async function saveItem(redirect = true, force = false) {
  if (!(await validateForm())) return;
  loading.value = true;
  try {
    const r: any = await request(isNew.value ? '' : '/' + route.params.id, {
      method: 'POST',
      body: {
        ...item.value,
        guest_last_name: item.value.guest_last_name || null,
        notify_guest: notifyGuest.value && !!item.value.guest_email,
        force,
      },
    });
    confirmWarnings.value = [];
    markClean();
    $toast.show({ summary: 'Hotovo', detail: 'Rezervace uložena.', severity: 'success' });
    if (!redirect && isNew.value) router.push('/restaurace/rezervace/' + r.id);
    else if (redirect) router.push('/restaurace/rezervace?datum=' + item.value.date);
    else loadItem();
  } catch (e: any) {
    if ((e?.status ?? e?.response?.status) === 409 && e?.data?.requires_confirmation) {
      confirmWarnings.value = e.data.warnings || [];
      pendingRedirect.value = redirect;
    } else {
      $toast.show({
        summary: 'Chyba',
        detail: e?.data?.message || 'Nepodařilo se uložit rezervaci.',
        severity: 'error',
      });
    }
  } finally {
    loading.value = false;
  }
}
const pendingRedirect = ref(false);

const statusBusy = ref(false);
async function updateStatus(newStatus: string) {
  statusBusy.value = true;
  try {
    const r: any = await request('/' + route.params.id + '/status', {
      method: 'POST',
      body: { status: newStatus, notify_guest: notifyGuest.value },
    });
    item.value = { ...r, extra_table_ids: r.extra_table_ids || [] };
    markClean();
    $toast.show({ summary: 'Hotovo', detail: 'Stav rezervace aktualizován.', severity: 'success' });
  } catch {
    $toast.show({ summary: 'Chyba', detail: 'Stav se nepodařilo změnit.', severity: 'error' });
  } finally {
    statusBusy.value = false;
  }
}

watch(selectedSiteHash, async () => {
  rawTables.value = await loadTablesRaw();
});

useHead({ title: pageTitle });
onMounted(async () => {
  rawTables.value = await loadTablesRaw();
  if (!isNew.value) {
    await loadItem();
  } else {
    item.value.date = (route.query.date as string) || isoDate();
    item.value.time_from = (route.query.time as string) || '';
    if (route.query.table_id) item.value.table_id = Number(route.query.table_id);
    markClean();
  }
  runCheck();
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
      :saving="loading"
      @save="saveItem"
    />
    <div
      v-if="loading && !item.id && !isNew"
      class="grid animate-pulse grid-cols-1 gap-8 lg:grid-cols-12"
      aria-busy="true"
    >
      <div class="bg-white space-y-4 rounded-xl p-6 shadow-sm ring-1 ring-slate-200 lg:col-span-9">
        <div class="h-5 w-1/3 rounded bg-slate-200"></div>
        <div class="h-10 rounded bg-slate-100"></div>
        <div class="h-10 rounded bg-slate-100"></div>
        <div class="h-24 rounded bg-slate-100"></div>
      </div>
      <div class="bg-white h-64 rounded-xl shadow-sm ring-1 ring-slate-200 lg:col-span-3"></div>
    </div>
    <Form v-else ref="formRef" @submit="() => saveItem(false)">
      <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
        <div class="col-span-1 space-y-8 lg:col-span-9">
          <!-- Potvrzení kolize -->
          <div
            v-if="confirmWarnings.length"
            class="bg-amber-50 text-amber-900 ring-amber-200 rounded-xl p-5 text-sm ring-1"
            role="alert"
          >
            <div class="flex items-center gap-2 font-semibold">
              <ExclamationTriangleIcon class="size-5" aria-hidden="true" />
              Rezervace koliduje
            </div>
            <ul class="mt-2 list-disc space-y-1 pl-5">
              <li v-for="(w, i) in confirmWarnings" :key="i">{{ w }}</li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-2">
              <BaseButton
                type="button"
                variant="warning"
                :loading="loading"
                @click="saveItem(pendingRedirect, true)"
              >
                Přesto uložit
              </BaseButton>
              <BaseButton type="button" variant="secondary" @click="confirmWarnings = []">
                Upravit rezervaci
              </BaseButton>
            </div>
          </div>

          <LayoutContainer>
            <div class="mb-6 flex items-center gap-3">
              <div
                class="bg-amber-50 text-amber-600 flex size-8 items-center justify-center rounded-lg"
              >
                <CalendarDaysIcon class="size-5" />
              </div>
              <LayoutTitle class="!mb-0">Rezervace</LayoutTitle>
            </div>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
              <BaseFormInput
                v-model="item.date"
                label="Datum"
                type="date"
                name="date"
                rules="required"
              />
              <BaseFormInput
                v-model="item.time_from"
                label="Čas od"
                type="time"
                name="time_from"
                rules="required"
              />
              <BaseFormInput
                v-model="item.time_to"
                label="Čas do (nepovinné)"
                type="time"
                name="time_to"
              />
              <BaseFormInput
                v-model="item.guests_count"
                label="Počet hostů"
                type="number"
                name="guests_count"
                :min="1"
              />
              <BaseFormSelect
                v-model="item.table_id"
                label="Stůl"
                name="table_id"
                rules="required"
                :options="tables"
              />
              <BaseFormMultiSelect
                v-model="item.extra_table_ids"
                name="extra_table_ids"
                label="Spojit se stoly"
                placeholder="Bez spojení"
                :options="extraTableOptions"
              />
              <BaseFormSelect
                v-model="item.source"
                label="Zdroj"
                name="source"
                :options="sourceOptions"
              />
            </div>

            <!-- Výsledek kontroly -->
            <div v-if="check" class="mt-6 space-y-2 text-sm">
              <div
                v-if="check.outside_opening_hours"
                class="rounded-lg bg-slate-100 px-4 py-2.5 text-slate-700"
              >
                Čas je mimo otevírací dobu.
              </div>
              <div
                v-if="check.conflicts?.length"
                class="bg-red-50 text-red-800 ring-red-200 rounded-lg px-4 py-2.5 ring-1"
              >
                <strong>Stůl je v tu dobu obsazený:</strong>
                <span v-for="(c, i) in check.conflicts" :key="i" class="block">{{ c.label }}</span>
              </div>
              <div
                v-if="lowCapacity"
                class="bg-amber-50 text-amber-900 ring-amber-200 rounded-lg px-4 py-2.5 ring-1"
              >
                Vybrané stoly mají jen {{ check.seats }} míst pro {{ item.guests_count }} hostů.
              </div>
              <div
                v-if="
                  check.suggestion &&
                  (check.conflicts?.length || lowCapacity || !item.table_id) &&
                  check.suggestion.table_id !== item.table_id
                "
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-primary-50 px-4 py-2.5 text-primary-900"
              >
                <span class="flex items-center gap-2">
                  <SparklesIcon class="size-4" aria-hidden="true" />
                  Volný a vhodný: stůl {{ check.suggestion.label }}
                </span>
                <BaseButton type="button" size="sm" variant="primary" @click="applySuggestion">
                  Použít
                </BaseButton>
              </div>
              <div
                v-else-if="
                  item.table_id &&
                  !check.conflicts?.length &&
                  !lowCapacity &&
                  !check.outside_opening_hours
                "
                class="bg-emerald-50 text-emerald-800 rounded-lg px-4 py-2.5"
              >
                Stůl je v tento čas volný.
                <template v-if="check.time_to">Počítáme do {{ check.time_to }}.</template>
              </div>
              <div
                v-else-if="!check.suggestion && !item.table_id"
                class="rounded-lg bg-slate-100 px-4 py-2.5 text-slate-700"
              >
                Na tento čas není volný žádný vhodný stůl.
              </div>
            </div>
          </LayoutContainer>

          <LayoutContainer>
            <div class="mb-6 flex items-center gap-3">
              <div
                class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
              >
                <UserIcon class="size-5" />
              </div>
              <LayoutTitle class="!mb-0">Údaje hosta</LayoutTitle>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
              <BaseFormInput
                v-model="item.guest_first_name"
                label="Jméno"
                name="guest_first_name"
                rules="required"
              />
              <BaseFormInput
                v-model="item.guest_last_name"
                label="Příjmení (nepovinné)"
                name="guest_last_name"
              />
              <div class="flex gap-3">
                <BaseFormInput
                  v-model="item.guest_phone_prefix"
                  label="Předčíslí"
                  name="phone_prefix"
                  class="w-24"
                />
                <BaseFormInput
                  v-model="item.guest_phone"
                  label="Telefon"
                  name="guest_phone"
                  class="flex-1"
                />
              </div>
              <BaseFormInput
                v-model="item.guest_email"
                label="E-mail"
                type="email"
                name="guest_email"
              />
            </div>
            <label
              v-if="item.guest_email"
              class="mt-4 flex cursor-pointer items-center gap-2 text-sm text-slate-700"
            >
              <input v-model="notifyGuest" type="checkbox" class="rounded text-primary-600" />
              Poslat hostovi e-mail (potvrzení při uložení, změna stavu)
            </label>
          </LayoutContainer>

          <LayoutContainer>
            <div class="mb-6 flex items-center gap-3">
              <div
                class="flex size-8 items-center justify-center rounded-lg bg-slate-50 text-slate-600"
              >
                <ChatBubbleLeftIcon class="size-5" />
              </div>
              <LayoutTitle class="!mb-0">Poznámka</LayoutTitle>
            </div>
            <BaseFormTextarea
              v-model="item.note"
              label=""
              name="note"
              rows="3"
              placeholder="Speciální požadavky, alergie, oslava..."
            />
          </LayoutContainer>
        </div>

        <div class="col-span-1 space-y-6 lg:sticky lg:top-24 lg:col-span-3">
          <LayoutContainer class="!py-6">
            <LayoutTitle class="text-sm text-slate-400">Stav rezervace</LayoutTitle>
            <div class="mt-4">
              <BaseFormSelect
                v-model="item.status"
                label=""
                name="status"
                :options="statusOptions"
              />
            </div>
            <div class="mt-3 text-center">
              <span
                class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"
                ><span
                  class="size-1.5 shrink-0 rounded-full"
                  :class="(RESERVATION_STATUS as any)[item.status]?.dot"
                  aria-hidden="true"
                />
                {{ (RESERVATION_STATUS as any)[item.status]?.label || item.status }}
              </span>
            </div>

            <div v-if="item.id" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
              <p class="text-[10px] font-bold text-slate-400">Rychlá akce</p>
              <RestaurantReservationStatusActions
                :status="item.status"
                :busy="statusBusy"
                size="lg"
                class="flex-col !items-stretch"
                @change="updateStatus"
              />
              <p v-if="item.guest_email" class="pt-1 text-[11px] text-slate-500">
                E-mail hostovi při potvrzení/zrušení:
                {{ notifyGuest ? 'ano' : 'ne' }} (přepínač u údajů hosta)
              </p>
            </div>
            <p v-if="item.reminder_sent_at" class="mt-3 text-xs text-slate-500">
              Připomínka odeslána {{ item.reminder_sent_at }}
            </p>
          </LayoutContainer>

          <RestaurantReservationGuestCard
            :phone="item.guest_phone"
            :email="item.guest_email"
            :customer-id="item.customer_id"
            :exclude-id="item.id"
          />
        </div>
      </div>
    </Form>
  </div>
</template>
