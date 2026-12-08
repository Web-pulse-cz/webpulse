<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import _ from 'lodash';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/24/outline';

// Rychlé přidání rezervace (telefon) nebo hosta bez rezervace.
// Stačí jméno, telefon, počet osob a čas – stůl navrhne systém podle obsazenosti.
const show = defineModel<boolean>('show', { default: false });

const props = withDefaults(
  defineProps<{
    tables: any[];
    date?: string;
    time?: string | null;
    tableId?: number | null;
    walkIn?: boolean;
  }>(),
  { date: '', time: null, tableId: null, walkIn: false },
);

const emit = defineEmits<{ saved: [reservation: any] }>();

const { $toast } = useNuxtApp();
const { request } = useReservationApi();

const empty = () => ({
  guest_first_name: '',
  guest_last_name: '',
  guest_phone_prefix: '+420',
  guest_phone: '',
  guest_email: '',
  guests_count: 2,
  date: isoDate(),
  time_from: '18:00',
  table_choice: 'auto' as number | 'auto',
  note: '',
  notify_guest: true,
});

const form = ref(empty());
const suggestion = ref<any>(null);
const freeIds = ref<number[]>([]);
const warnings = ref<string[]>([]);
const saving = ref(false);

watch(show, (open) => {
  if (!open) return;
  form.value = empty();
  warnings.value = [];
  form.value.date = props.walkIn ? isoDate() : props.date || isoDate();
  form.value.time_from = props.walkIn ? roundedNow(15) : props.time || '18:00';
  form.value.table_choice = props.tableId ?? 'auto';
  if (props.walkIn) form.value.guest_first_name = 'Host';
  loadSuggestion();
});

const loadSuggestion = _.debounce(async () => {
  if (!form.value.date || !form.value.time_from || !form.value.guests_count) return;
  try {
    const r = await request('/suggest', {
      query: {
        date: form.value.date,
        time_from: form.value.time_from,
        guests: form.value.guests_count,
      },
    });
    suggestion.value = r.suggestion;
    freeIds.value = r.free_table_ids || [];
  } catch {
    suggestion.value = null;
  }
}, 250);

watch(
  () => [form.value.date, form.value.time_from, form.value.guests_count],
  () => {
    warnings.value = [];
    loadSuggestion();
  },
);

const tableOptions = computed(() => [
  {
    value: 'auto',
    name: suggestion.value
      ? `Automaticky – stůl ${suggestion.value.label}`
      : 'Automaticky (žádný volný stůl)',
  },
  ...props.tables.map((t: any) => ({
    value: t.id,
    name:
      `Stůl ${t.number} · ${t.seats} míst` +
      (t.location ? ` · ${t.location}` : '') +
      (freeIds.value.includes(t.id) ? '' : ' · obsazeno'),
  })),
]);

const partySizes = [1, 2, 3, 4, 5, 6, 8, 10];

async function save(force = false) {
  if (!form.value.guest_first_name.trim()) {
    $toast.show({ summary: 'Chybí jméno', detail: 'Vyplňte jméno hosta.', severity: 'error' });
    return;
  }
  const auto = form.value.table_choice === 'auto';
  const tableId = auto ? suggestion.value?.table_id : form.value.table_choice;
  if (!tableId) {
    $toast.show({
      summary: 'Není volný stůl',
      detail: 'Vyberte stůl ručně – uložení vás upozorní na kolizi.',
      severity: 'error',
    });
    return;
  }

  saving.value = true;
  try {
    const saved = await request('', {
      method: 'POST',
      body: {
        guest_first_name: form.value.guest_first_name.trim(),
        guest_last_name: form.value.guest_last_name.trim() || null,
        guest_phone_prefix: form.value.guest_phone_prefix,
        guest_phone: form.value.guest_phone || null,
        guest_email: form.value.guest_email || null,
        guests_count: Number(form.value.guests_count),
        date: form.value.date,
        time_from: form.value.time_from,
        table_id: tableId,
        extra_table_ids: auto ? suggestion.value?.extra_table_ids || [] : [],
        note: form.value.note || null,
        status: props.walkIn ? 'seated' : 'confirmed',
        source: props.walkIn ? 'walk_in' : 'phone',
        notify_guest: !props.walkIn && !!form.value.guest_email && form.value.notify_guest,
        force,
      },
    });
    $toast.show({
      summary: 'Hotovo',
      detail: props.walkIn ? 'Host usazen.' : 'Rezervace uložena.',
      severity: 'success',
    });
    show.value = false;
    emit('saved', saved);
  } catch (e: any) {
    if ((e?.status ?? e?.response?.status) === 409 && e?.data?.requires_confirmation) {
      warnings.value = e.data.warnings || [];
    } else {
      $toast.show({
        summary: 'Chyba',
        detail: e?.data?.message || 'Rezervaci se nepodařilo uložit.',
        severity: 'error',
      });
    }
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <TransitionRoot as="template" :show="show">
    <Dialog class="relative z-50" @close="show = false">
      <TransitionChild
        as="template"
        enter="ease-out duration-200"
        enter-from="opacity-0"
        enter-to="opacity-100"
        leave="ease-in duration-150"
        leave-from="opacity-100"
        leave-to="opacity-0"
      >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" />
      </TransitionChild>
      <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
          <TransitionChild
            as="template"
            enter="ease-out duration-200"
            enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            enter-to="opacity-100 translate-y-0 sm:scale-100"
            leave="ease-in duration-150"
            leave-from="opacity-100 translate-y-0 sm:scale-100"
            leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          >
            <DialogPanel
              class="bg-white relative w-full transform overflow-hidden rounded-xl p-6 text-left shadow-2xl transition-all sm:my-8 sm:max-w-xl sm:p-8"
            >
              <form class="space-y-5" @submit.prevent="save(false)">
                <DialogTitle as="h3" class="font-display text-xl font-semibold text-slate-900">
                  {{ walkIn ? 'Host bez rezervace' : 'Rychlá rezervace' }}
                </DialogTitle>

                <div>
                  <span class="mb-2 block text-xs font-medium text-slate-700">Počet osob</span>
                  <div class="flex flex-wrap gap-2">
                    <button
                      v-for="size in partySizes"
                      :key="size"
                      type="button"
                      class="min-h-11 min-w-11 rounded-lg text-sm font-semibold ring-1 ring-inset transition-colors"
                      :class="
                        Number(form.guests_count) === size
                          ? 'text-white bg-primary-600 ring-primary-600'
                          : 'bg-white text-slate-700 ring-slate-300 hover:bg-slate-50'
                      "
                      @click="form.guests_count = size"
                    >
                      {{ size }}
                    </button>
                    <input
                      v-model.number="form.guests_count"
                      type="number"
                      min="1"
                      aria-label="Jiný počet osob"
                      class="w-20 rounded-lg border border-slate-300 px-3 text-sm focus:border-primary-500 focus:ring-primary-500"
                    />
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                  <BaseFormInput
                    v-model="form.date"
                    label="Datum"
                    type="date"
                    name="qa_date"
                    :disabled="walkIn"
                  />
                  <BaseFormInput v-model="form.time_from" label="Čas" type="time" name="qa_time" />
                </div>

                <BaseFormSelect
                  v-model="form.table_choice"
                  label="Stůl"
                  name="qa_table"
                  :options="tableOptions"
                />

                <div class="grid grid-cols-2 gap-4">
                  <BaseFormInput
                    v-model="form.guest_first_name"
                    label="Jméno"
                    name="qa_first_name"
                    placeholder="Novák"
                  />
                  <BaseFormInput
                    v-model="form.guest_phone"
                    label="Telefon"
                    type="tel"
                    name="qa_phone"
                    placeholder="777 123 456"
                  />
                </div>

                <template v-if="!walkIn">
                  <BaseFormInput
                    v-model="form.guest_email"
                    label="E-mail (nepovinný)"
                    type="email"
                    name="qa_email"
                  />
                  <label
                    v-if="form.guest_email"
                    class="flex cursor-pointer items-center gap-2 text-sm text-slate-700"
                  >
                    <input
                      v-model="form.notify_guest"
                      type="checkbox"
                      class="rounded text-primary-600"
                    />
                    Poslat hostovi potvrzení e-mailem
                  </label>
                </template>

                <BaseFormInput
                  v-model="form.note"
                  label="Poznámka"
                  name="qa_note"
                  placeholder="Alergie, oslava, dětská židlička…"
                />

                <div
                  v-if="warnings.length"
                  class="bg-amber-50 text-amber-900 ring-amber-200 rounded-xl p-4 text-sm ring-1"
                  role="alert"
                >
                  <div class="flex items-center gap-2 font-semibold">
                    <ExclamationTriangleIcon class="size-5" aria-hidden="true" />
                    Pozor na kolizi
                  </div>
                  <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li v-for="(w, i) in warnings" :key="i">{{ w }}</li>
                  </ul>
                </div>

                <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                  <BaseButton type="button" variant="secondary" size="lg" @click="show = false">
                    Zavřít
                  </BaseButton>
                  <BaseButton
                    v-if="warnings.length"
                    type="button"
                    variant="warning"
                    size="lg"
                    :loading="saving"
                    @click="save(true)"
                  >
                    Přesto uložit
                  </BaseButton>
                  <BaseButton v-else type="submit" variant="primary" size="lg" :loading="saving">
                    {{ walkIn ? 'Usadit hosta' : 'Uložit rezervaci' }}
                  </BaseButton>
                </div>
              </form>
            </DialogPanel>
          </TransitionChild>
        </div>
      </div>
    </Dialog>
  </TransitionRoot>
</template>
