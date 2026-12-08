<script setup lang="ts">
import { ref, watch } from 'vue';
import _ from 'lodash';
import { UserCircleIcon } from '@heroicons/vue/24/outline';

// Karta hosta: kolikrát u nás byl, kolikrát nedorazil a co si poznamenat.
const props = defineProps<{
  phone?: string | null;
  email?: string | null;
  customerId?: number | null;
  excludeId?: number | null;
}>();

const { request } = useReservationApi();
const data = ref<any>(null);
const loading = ref(false);

const load = _.debounce(async () => {
  const phone = (props.phone || '').replace(/\s+/g, '');
  if (phone.length < 6 && !props.email && !props.customerId) {
    data.value = null;
    return;
  }
  loading.value = true;
  try {
    data.value = await request('/guest', {
      query: {
        phone: phone || undefined,
        email: props.email || undefined,
        customer_id: props.customerId || undefined,
        exclude_id: props.excludeId || undefined,
      },
    });
  } catch {
    data.value = null;
  } finally {
    loading.value = false;
  }
}, 400);

watch(
  () => [props.phone, props.email, props.customerId],
  () => load(),
  { immediate: true },
);
</script>

<template>
  <LayoutContainer class="!py-6">
    <div class="flex items-center gap-2">
      <UserCircleIcon class="size-5 text-slate-400" aria-hidden="true" />
      <LayoutTitle class="!mb-0 text-sm text-slate-400">Karta hosta</LayoutTitle>
    </div>

    <p v-if="loading" class="mt-4 text-sm text-slate-400">Načítám historii…</p>

    <p v-else-if="!data?.found" class="mt-4 text-sm text-slate-500">
      Nový host – zatím u vás nemá žádnou rezervaci.
    </p>

    <div v-else class="mt-4 space-y-4">
      <div class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-lg bg-slate-50 px-2 py-3">
          <div class="text-lg font-semibold text-slate-900">{{ data.visits }}</div>
          <div class="text-[11px] text-slate-500">návštěv</div>
        </div>
        <div
          class="rounded-lg px-2 py-3"
          :class="data.no_shows ? 'bg-red-50 text-red-700' : 'bg-slate-50'"
        >
          <div class="text-lg font-semibold" :class="data.no_shows ? '' : 'text-slate-900'">
            {{ data.no_shows }}
          </div>
          <div class="text-[11px]" :class="data.no_shows ? '' : 'text-slate-500'">nedorazil</div>
        </div>
        <div class="rounded-lg bg-slate-50 px-2 py-3">
          <div class="text-lg font-semibold text-slate-900">{{ data.cancelled }}</div>
          <div class="text-[11px] text-slate-500">zrušil</div>
        </div>
      </div>

      <p
        v-if="data.no_shows >= 2"
        class="bg-red-50 text-red-700 rounded-lg px-3 py-2 text-xs font-medium"
      >
        Pozor: host už {{ data.no_shows }}× nedorazil. Zvažte potvrzení telefonem.
      </p>

      <dl class="space-y-2 text-sm">
        <div v-if="data.last_visit" class="flex justify-between gap-3">
          <dt class="text-slate-500">Naposledy</dt>
          <dd class="font-medium text-slate-800">{{ formatDayCz(data.last_visit) }}</dd>
        </div>
        <div v-if="data.upcoming" class="flex justify-between gap-3">
          <dt class="text-slate-500">Další rezervace</dt>
          <dd class="font-medium text-slate-800">{{ data.upcoming }}</dd>
        </div>
      </dl>

      <div v-if="data.customer?.note || data.notes?.length" class="space-y-1">
        <p class="text-xs font-medium text-slate-500">Poznámky z dřívějška</p>
        <p v-if="data.customer?.note" class="text-sm text-slate-700">{{ data.customer.note }}</p>
        <p v-for="(note, i) in data.notes" :key="i" class="text-sm text-slate-700">„{{ note }}“</p>
      </div>

      <NuxtLink
        v-if="data.customer"
        :to="'/zakaznici/' + data.customer.id"
        class="inline-block text-xs font-medium text-primary-600 hover:text-primary-500"
      >
        Profil zákazníka {{ data.customer.name }} &rarr;
      </NuxtLink>
    </div>
  </LayoutContainer>
</template>
