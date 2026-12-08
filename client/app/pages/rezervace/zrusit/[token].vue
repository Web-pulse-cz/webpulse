<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useApi } from '~/../app/composables/useApi';
import type { PublicReservation } from '~/../api/reservation';

// Zrušení rezervace přes odkaz z potvrzovacího e-mailu / připomínky.
const route = useRoute();
const api = useApi();
const { locale } = useI18n();

const token = String(route.params.token || '');
const reservation = ref<PublicReservation | null>(null);
const state = ref<'loading' | 'ready' | 'cancelled' | 'notfound' | 'error'>('loading');
const message = ref('');
const sending = ref(false);

useHead({ title: 'Zrušení rezervace', meta: [{ name: 'robots', content: 'noindex' }] });

function formatDate(value: string) {
  const [y, m, d] = value.split('-').map(Number);
  return new Date(y, m - 1, d).toLocaleDateString('cs-CZ', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
}

onMounted(async () => {
  try {
    reservation.value = await api.reservation.showByToken(token, locale.value);
    state.value = reservation.value.status === 'cancelled' ? 'cancelled' : 'ready';
  } catch {
    state.value = 'notfound';
  }
});

async function cancel() {
  sending.value = true;
  message.value = '';
  try {
    reservation.value = await api.reservation.cancel(token, locale.value);
    state.value = 'cancelled';
  } catch (e: unknown) {
    message.value =
      (e as { data?: { message?: string } })?.data?.message ||
      'Rezervaci se nepodařilo zrušit. Zavolejte nám prosím.';
  } finally {
    sending.value = false;
  }
}
</script>

<template>
  <main class="flex min-h-[70vh] items-center justify-center bg-slate-50 px-4 py-20">
    <div
      class="w-full max-w-md rounded-3xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200 sm:p-10"
    >
      <div v-if="state === 'loading'" class="space-y-4" aria-busy="true">
        <div class="mx-auto h-6 w-2/3 animate-pulse rounded bg-slate-200" />
        <div class="mx-auto h-4 w-1/2 animate-pulse rounded bg-slate-100" />
      </div>

      <template v-else-if="state === 'notfound'">
        <h1 class="text-2xl font-bold text-slate-900">Rezervace nenalezena</h1>
        <p class="mt-3 text-slate-600">
          Odkaz je neplatný nebo rezervace už neexistuje. Pokud potřebujete pomoc, zavolejte nám.
        </p>
      </template>

      <template v-else-if="reservation">
        <h1 class="text-2xl font-bold text-slate-900">
          {{ state === 'cancelled' ? 'Rezervace zrušena' : 'Vaše rezervace' }}
        </h1>
        <dl class="mt-6 space-y-2 rounded-2xl bg-slate-50 p-5 text-left text-sm">
          <div class="flex justify-between gap-4">
            <dt class="text-slate-500">Jméno</dt>
            <dd class="font-medium text-slate-900">
              {{ reservation.guest_first_name }} {{ reservation.guest_last_name || '' }}
            </dd>
          </div>
          <div class="flex justify-between gap-4">
            <dt class="text-slate-500">Kdy</dt>
            <dd class="text-right font-medium text-slate-900">
              {{ formatDate(reservation.date) }}, {{ reservation.time_from?.slice(0, 5) }}
            </dd>
          </div>
          <div class="flex justify-between gap-4">
            <dt class="text-slate-500">Osob</dt>
            <dd class="font-medium text-slate-900">{{ reservation.guests_count }}</dd>
          </div>
        </dl>

        <p v-if="state === 'cancelled'" class="mt-6 text-slate-600">
          Děkujeme, že jste nám dali vědět. Budeme se těšit příště.
        </p>
        <template v-else-if="reservation.can_cancel">
          <p class="mt-6 text-slate-600">Nemůžete dorazit? Rezervaci zrušíte jedním kliknutím.</p>
          <button
            type="button"
            :disabled="sending"
            class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-red-600 px-6 py-3.5 font-semibold text-white transition-colors hover:bg-red-500 disabled:opacity-60"
            @click="cancel"
          >
            {{ sending ? 'Ruším…' : 'Zrušit rezervaci' }}
          </button>
        </template>
        <p v-else class="mt-6 text-slate-600">
          Tuto rezervaci už nelze zrušit online. Zavolejte nám prosím.
        </p>
        <p v-if="message" class="mt-4 text-sm text-red-700" role="alert">{{ message }}</p>
      </template>
    </div>
  </main>
</template>
