<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { CalendarDaysIcon } from '@heroicons/vue/24/outline';
import {
  daysBetween,
  monthPeriod,
  planAutoName,
  pluralDays,
  quarterPeriod,
  type PlanPeriod,
} from '~/composables/usePlanning';

// Dialog pro nový plán, úpravu období i duplikaci. Název se doplňuje automaticky
// podle období („Leden 2027“), dokud ho uživatel ručně nepřepíše.
const show = defineModel<boolean>('show', { default: false });

const props = withDefaults(
  defineProps<{
    mode?: 'create' | 'edit' | 'duplicate';
    initial?: PlanPeriod | null;
    saving?: boolean;
  }>(),
  { mode: 'create', initial: null, saving: false },
);

const emit = defineEmits<{ submit: [period: PlanPeriod] }>();

const form = ref<PlanPeriod>({ name: '', date_from: '', date_to: '' });
const nameTouched = ref(false);
const error = ref('');

const texts = computed(() => {
  switch (props.mode) {
    case 'edit':
      return {
        title: 'Upravit plán',
        description: 'Změna názvu nebo období. Checkpointy musí zůstat uvnitř období.',
        submit: 'Uložit',
      };
    case 'duplicate':
      return {
        title: 'Duplikovat plán',
        description:
          'Zkopíruje poznámky, úkoly (jako nesplněné) i checkpointy posunuté do nového období.',
        submit: 'Duplikovat',
      };
    default:
      return {
        title: 'Nový plán',
        description: 'Vyberte období, na které chcete plánovat.',
        submit: 'Vytvořit plán',
      };
  }
});

const presets = computed(() => [
  { label: 'Tento měsíc', ...monthPeriod(0) },
  { label: 'Příští měsíc', ...monthPeriod(1) },
  { label: 'Toto čtvrtletí', ...quarterPeriod(0) },
  { label: 'Příští čtvrtletí', ...quarterPeriod(1) },
]);

const length = computed(() => {
  if (!form.value.date_from || !form.value.date_to) return '';
  const days = daysBetween(form.value.date_from, form.value.date_to) + 1;
  return days > 0 ? pluralDays(days) : '';
});

watch(show, (open) => {
  if (!open) return;
  error.value = '';
  if (props.initial) {
    form.value = { ...props.initial };
    // U úpravy necháme stávající název; u duplikace ho přepočítáme z nového období.
    nameTouched.value = props.mode === 'edit';
  } else {
    const period = monthPeriod(0);
    form.value = { name: planAutoName(period.date_from, period.date_to), ...period };
    nameTouched.value = false;
  }
});

watch(
  () => [form.value.date_from, form.value.date_to],
  ([from, to]) => {
    if (nameTouched.value || !from || !to || to < from) return;
    form.value.name = planAutoName(from, to);
  },
);

function applyPreset(preset: { date_from: string; date_to: string }) {
  form.value.date_from = preset.date_from;
  form.value.date_to = preset.date_to;
  if (!nameTouched.value) form.value.name = planAutoName(preset.date_from, preset.date_to);
}

function onNameInput() {
  nameTouched.value = true;
}

function resetName() {
  nameTouched.value = false;
  if (form.value.date_from && form.value.date_to) {
    form.value.name = planAutoName(form.value.date_from, form.value.date_to);
  }
}

function isPresetActive(preset: { date_from: string; date_to: string }) {
  return form.value.date_from === preset.date_from && form.value.date_to === preset.date_to;
}

function submit() {
  error.value = '';
  if (!form.value.date_from || !form.value.date_to) {
    error.value = 'Vyplňte začátek i konec období.';
    return;
  }
  if (form.value.date_to < form.value.date_from) {
    error.value = 'Konec období nesmí být před jeho začátkem.';
    return;
  }
  const name = form.value.name.trim();
  if (!name) {
    error.value = 'Vyplňte název plánu.';
    return;
  }
  emit('submit', { ...form.value, name });
}

function close() {
  if (props.saving) return;
  show.value = false;
}
</script>

<template>
  <TransitionRoot as="template" :show="show">
    <Dialog class="relative z-50" @close="close">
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
              <form class="space-y-5" @submit.prevent="submit">
                <div class="flex items-start gap-3">
                  <div
                    class="bg-slate-900 text-white flex size-9 shrink-0 items-center justify-center rounded-lg"
                  >
                    <CalendarDaysIcon class="size-5" aria-hidden="true" />
                  </div>
                  <div>
                    <DialogTitle as="h3" class="font-display text-xl font-semibold text-slate-900">
                      {{ texts.title }}
                    </DialogTitle>
                    <p class="mt-1 text-sm text-slate-500">{{ texts.description }}</p>
                  </div>
                </div>

                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="preset in presets"
                    :key="preset.label"
                    type="button"
                    :class="[
                      isPresetActive(preset)
                        ? 'bg-primary-50 text-primary-700 ring-primary-300'
                        : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50',
                      'rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset transition',
                    ]"
                    @click="applyPreset(preset)"
                  >
                    {{ preset.label }}
                  </button>
                </div>

                <div class="grid grid-cols-2 gap-4">
                  <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">
                      Od <span class="ml-1 text-red-500">*</span>
                    </span>
                    <input
                      v-model="form.date_from"
                      type="date"
                      required
                      class="block w-full rounded-lg border-0 px-4 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 hover:ring-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500"
                    />
                  </label>
                  <label class="block">
                    <span class="mb-1.5 block text-sm font-medium text-slate-700">
                      Do <span class="ml-1 text-red-500">*</span>
                    </span>
                    <input
                      v-model="form.date_to"
                      type="date"
                      required
                      :min="form.date_from || undefined"
                      class="block w-full rounded-lg border-0 px-4 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 hover:ring-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500"
                    />
                  </label>
                </div>
                <p v-if="length" class="-mt-2 text-xs text-slate-500">Délka období: {{ length }}</p>

                <label class="block">
                  <span
                    class="mb-1.5 flex items-center justify-between text-sm font-medium text-slate-700"
                  >
                    <span>Název <span class="ml-1 text-red-500">*</span></span>
                    <button
                      v-if="nameTouched"
                      type="button"
                      class="text-xs font-medium text-primary-600 hover:text-primary-700"
                      @click="resetName"
                    >
                      Vygenerovat z období
                    </button>
                  </span>
                  <input
                    v-model="form.name"
                    type="text"
                    maxlength="255"
                    required
                    placeholder="Např. Leden 2027"
                    class="block w-full rounded-lg border-0 px-4 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-400 hover:ring-slate-400 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500"
                    @input="onNameInput"
                  />
                </label>

                <p
                  v-if="error"
                  class="bg-red-50 text-red-700 rounded-lg px-3 py-2 text-sm"
                  role="alert"
                >
                  {{ error }}
                </p>

                <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                  <BaseButton
                    type="button"
                    variant="secondary"
                    size="lg"
                    :disabled="saving"
                    @click="close"
                  >
                    Zrušit
                  </BaseButton>
                  <BaseButton type="submit" variant="primary" size="lg" :loading="saving">
                    {{ texts.submit }}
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
