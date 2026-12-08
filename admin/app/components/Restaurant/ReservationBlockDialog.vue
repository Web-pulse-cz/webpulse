<script setup lang="ts">
import { ref, watch } from 'vue';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';

// Blokace stolu nebo celé restaurace (terasa kvůli počasí, akce, oprava…).
const show = defineModel<boolean>('show', { default: false });

const props = withDefaults(defineProps<{ tables: any[]; date?: string }>(), { date: '' });
const emit = defineEmits<{ saved: [] }>();

const { $toast } = useNuxtApp();
const { request } = useReservationApi();

const form = ref({
  date: '',
  date_to: '',
  table_ids: [] as number[],
  whole_day: true,
  time_from: '17:00',
  time_to: '22:00',
  reason: '',
});
const saving = ref(false);

watch(show, (open) => {
  if (!open) return;
  form.value = {
    date: props.date || isoDate(),
    date_to: '',
    table_ids: [],
    whole_day: true,
    time_from: '17:00',
    time_to: '22:00',
    reason: '',
  };
});

async function save() {
  saving.value = true;
  try {
    await request('/block', {
      method: 'POST',
      body: {
        date: form.value.date,
        date_to: form.value.date_to || null,
        table_ids: form.value.table_ids,
        time_from: form.value.whole_day ? null : form.value.time_from,
        time_to: form.value.whole_day ? null : form.value.time_to,
        reason: form.value.reason || null,
      },
    });
    $toast.show({ summary: 'Hotovo', detail: 'Blokace uložena.', severity: 'success' });
    show.value = false;
    emit('saved');
  } catch (e: any) {
    const first = e?.data && typeof e.data === 'object' ? Object.values(e.data)[0] : null;
    $toast.show({
      summary: 'Chyba',
      detail:
        e?.data?.message || (Array.isArray(first) ? first[0] : 'Blokaci se nepodařilo uložit.'),
      severity: 'error',
    });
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
            enter-from="opacity-0 translate-y-4 sm:scale-95"
            enter-to="opacity-100 translate-y-0 sm:scale-100"
            leave="ease-in duration-150"
            leave-from="opacity-100 translate-y-0 sm:scale-100"
            leave-to="opacity-0 translate-y-4 sm:scale-95"
          >
            <DialogPanel
              class="bg-white relative w-full transform rounded-xl p-6 text-left shadow-2xl transition-all sm:my-8 sm:max-w-lg sm:p-8"
            >
              <form class="space-y-5" @submit.prevent="save">
                <DialogTitle as="h3" class="font-display text-xl font-semibold text-slate-900">
                  Blokovat stoly
                </DialogTitle>
                <p class="text-sm text-slate-500">
                  Na blokované stoly systém nenabídne online rezervaci. Bez výběru stolů se blokuje
                  celá restaurace.
                </p>

                <BaseFormMultiSelect
                  v-model="form.table_ids"
                  name="block_tables"
                  label="Stoly"
                  placeholder="Celá restaurace"
                  :options="
                    tables.map((t: any) => ({
                      id: t.id,
                      name: 'Stůl ' + t.number + (t.location ? ' · ' + t.location : ''),
                    }))
                  "
                />

                <div class="grid grid-cols-2 gap-4">
                  <BaseFormInput
                    v-model="form.date"
                    label="Od data"
                    type="date"
                    name="block_date"
                  />
                  <BaseFormInput
                    v-model="form.date_to"
                    label="Do data (nepovinné)"
                    type="date"
                    name="block_date_to"
                  />
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                  <input
                    v-model="form.whole_day"
                    type="checkbox"
                    class="rounded text-primary-600"
                  />
                  Celý den
                </label>

                <div v-if="!form.whole_day" class="grid grid-cols-2 gap-4">
                  <BaseFormInput
                    v-model="form.time_from"
                    label="Od"
                    type="time"
                    name="block_from"
                  />
                  <BaseFormInput v-model="form.time_to" label="Do" type="time" name="block_to" />
                </div>

                <BaseFormInput
                  v-model="form.reason"
                  label="Důvod"
                  name="block_reason"
                  placeholder="Terasa zavřená, firemní akce…"
                />

                <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                  <BaseButton type="button" variant="secondary" size="lg" @click="show = false">
                    Zavřít
                  </BaseButton>
                  <BaseButton type="submit" variant="primary" size="lg" :loading="saving">
                    Blokovat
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
