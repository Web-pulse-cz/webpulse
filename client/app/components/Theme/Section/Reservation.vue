<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useApi } from '~/../app/composables/useApi';
import type { DemoDefinition } from '~/../app/composables/useDemos';
import type {
  PublicReservation,
  ReservationAvailability,
  ReservationSettings,
} from '~/../api/reservation';

// Online rezervace stolu: datum + počet osob → volné časy → kontakt → hotovo.
// Když restaurace online rezervace nemá zapnuté, zobrazí se jen kontakty.
const props = defineProps<{
  demo: DemoDefinition;
  subtitle: string;
  title: string;
  text: string;
  dark?: boolean;
}>();

const api = useApi();
const { locale } = useI18n();

const settings = ref<ReservationSettings | null>(null);
const settingsFailed = ref(false);
const availability = ref<ReservationAvailability | null>(null);
const loadingSlots = ref(false);
const sending = ref(false);
const error = ref('');
const done = ref<PublicReservation | null>(null);

function iso(d: Date) {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
const today = iso(new Date());

const form = reactive({
  date: today,
  guests: 2,
  time: '',
  first_name: '',
  last_name: '',
  phone: '',
  email: '',
  note: '',
  website: '', // past na roboty
});

const maxDate = computed(() => {
  const d = new Date();
  d.setDate(d.getDate() + (settings.value?.booking_horizon_days ?? 60));
  return iso(d);
});

const guestOptions = computed(() => {
  const max = Math.min(settings.value?.max_party_size ?? 8, 12);
  return Array.from({ length: max }, (_, i) => i + 1);
});

const isClosedDate = computed(() => settings.value?.closed_dates?.includes(form.date) ?? false);
const freeSlots = computed(() => availability.value?.slots?.filter((s) => s.available) ?? []);

async function loadSlots() {
  form.time = '';
  error.value = '';
  if (!settings.value?.online_enabled || !form.date) return;
  loadingSlots.value = true;
  try {
    availability.value = await api.reservation.availability(form.date, form.guests, locale.value);
  } catch {
    availability.value = null;
    error.value = 'Volné časy se nepodařilo načíst. Zkuste to prosím znovu.';
  } finally {
    loadingSlots.value = false;
  }
}

watch(() => [form.date, form.guests], loadSlots);

onMounted(async () => {
  try {
    settings.value = await api.reservation.settings(locale.value);
    // Pokud je dnes zavřeno, rovnou nabídni první otevřený den
    const closed = settings.value.closed_dates ?? [];
    const d = new Date();
    for (let i = 0; i < 14 && closed.includes(iso(d)); i++) d.setDate(d.getDate() + 1);
    if (iso(d) !== form.date) form.date = iso(d);
    else loadSlots();
  } catch {
    settingsFailed.value = true;
  }
});

function shortDate(value: string) {
  const [y, m, d] = value.split('-').map(Number);
  return new Date(y, m - 1, d).toLocaleDateString('cs-CZ', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  });
}

async function submit() {
  if (sending.value || !form.time) return;
  sending.value = true;
  error.value = '';
  try {
    done.value = await api.reservation.store(
      {
        date: form.date,
        time_from: form.time,
        guests_count: form.guests,
        guest_first_name: form.first_name.trim(),
        guest_last_name: form.last_name.trim() || null,
        guest_phone_prefix: '+420',
        guest_phone: form.phone.trim(),
        guest_email: form.email.trim() || null,
        note: form.note.trim() || null,
        website: form.website,
      },
      locale.value,
    );
  } catch (e: unknown) {
    const data = (e as { data?: { message?: string; errors?: Record<string, string[]> } })?.data;
    const firstError = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
    error.value =
      data?.message || firstError || 'Rezervaci se nepodařilo odeslat. Zkuste to prosím znovu.';
    // Čas mohl mezitím někdo zabrat
    if (data?.message) loadSlots();
  } finally {
    sending.value = false;
  }
}

function reset() {
  done.value = null;
  form.time = '';
  form.note = '';
  loadSlots();
}

const contacts = [
  {
    icon: 'call',
    label: 'Zavolejte nám',
    value: props.demo.phone,
    href: `tel:${props.demo.phone.replace(/\s/g, '')}`,
  },
  {
    icon: 'mail',
    label: 'Napište nám',
    value: props.demo.email,
    href: `mailto:${props.demo.email}`,
  },
  { icon: 'location_on', label: 'Najdete nás', value: props.demo.address, href: '#' },
];

const inputClass = computed(() =>
  props.dark
    ? 'border-white/10 bg-neutral-800 text-white placeholder:text-white/40'
    : 'border-slate-200 bg-white',
);
const labelClass = computed(() => (props.dark ? 'text-white' : 'text-brand-ink'));
const mutedClass = computed(() => (props.dark ? 'text-white/60' : 'text-brand-muted'));
</script>

<template>
  <section id="contact" class="section" :class="dark ? 'bg-neutral-950' : ''">
    <div class="container-x">
      <div class="grid gap-10 lg:grid-cols-5 lg:gap-14">
        <!-- Info -->
        <div class="lg:col-span-2">
          <ThemeSectionHeading
            :subtitle="subtitle"
            :title="title"
            :text="text"
            align="left"
            :light="dark"
          />
          <div class="reveal mt-8 flex flex-col gap-4">
            <a
              v-for="c in contacts"
              :key="c.label"
              :href="c.href"
              class="group flex items-center gap-4 rounded-2xl border p-5 transition-all hover:border-brand-pop/30 hover:shadow-md"
              :class="dark ? 'border-white/10 bg-white/[0.04]' : 'border-slate-100 bg-white'"
            >
              <span
                class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-pop/10 text-brand-pop transition-colors group-hover:bg-brand-pop group-hover:text-white"
              >
                <span class="material-symbols-outlined">{{ c.icon }}</span>
              </span>
              <span class="flex flex-col">
                <span class="text-sm" :class="mutedClass">{{ c.label }}</span>
                <span class="font-bold" :class="labelClass">{{ c.value }}</span>
              </span>
            </a>
          </div>
        </div>

        <!-- Rezervace -->
        <div class="lg:col-span-3">
          <div
            class="reveal reveal-right rounded-3xl p-7 shadow-sm sm:p-10"
            :class="dark ? 'border border-white/10 bg-neutral-900' : 'bg-brand-cream'"
          >
            <!-- Hotovo -->
            <div v-if="done" class="py-6 text-center" role="status">
              <span
                class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand text-white"
              >
                <span class="material-symbols-outlined text-4xl">check</span>
              </span>
              <h3 class="mt-5 text-2xl uppercase tracking-wide" :class="labelClass">
                {{ done.status === 'confirmed' ? 'Rezervace potvrzena' : 'Rezervace přijata' }}
              </h3>
              <p class="mt-3" :class="mutedClass">
                {{ shortDate(done.date) }} v {{ done.time_from?.slice(0, 5) }} ·
                {{ done.guests_count }}
                {{ done.guests_count === 1 ? 'osoba' : done.guests_count < 5 ? 'osoby' : 'osob' }}
              </p>
              <p class="mt-2 text-sm" :class="mutedClass">
                <template v-if="done.status === 'confirmed'">
                  Těšíme se na vás.<template v-if="form.email">
                    Potvrzení jsme poslali e-mailem.</template
                  >
                </template>
                <template v-else>Brzy vám rezervaci potvrdíme.</template>
              </p>
              <button
                type="button"
                class="mt-6 text-sm font-semibold text-brand underline-offset-4 hover:underline"
                @click="reset"
              >
                Vytvořit další rezervaci
              </button>
            </div>

            <!-- Online rezervace vypnuté nebo nedostupné -->
            <div
              v-else-if="settingsFailed || (settings && !settings.online_enabled)"
              class="py-6 text-center"
            >
              <span class="material-symbols-outlined text-5xl text-brand">call</span>
              <h3 class="mt-4 text-2xl uppercase tracking-wide" :class="labelClass">
                Rezervace po telefonu
              </h3>
              <p class="mt-3" :class="mutedClass">
                Stůl vám rádi zarezervujeme na čísle
                <a :href="`tel:${demo.phone.replace(/\s/g, '')}`" class="font-bold text-brand">{{
                  demo.phone
                }}</a
                >.
              </p>
            </div>

            <form v-else @submit.prevent="submit">
              <!-- Krok 1: kdy a kolik -->
              <div class="grid gap-5 sm:grid-cols-2">
                <label class="flex flex-col gap-2">
                  <span class="text-sm font-semibold" :class="labelClass">Datum</span>
                  <input
                    v-model="form.date"
                    required
                    type="date"
                    :min="today"
                    :max="maxDate"
                    class="rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <div class="flex flex-col gap-2">
                  <span id="res-guests" class="text-sm font-semibold" :class="labelClass"
                    >Počet osob</span
                  >
                  <div class="flex flex-wrap gap-2" role="group" aria-labelledby="res-guests">
                    <button
                      v-for="n in guestOptions"
                      :key="n"
                      type="button"
                      :aria-pressed="form.guests === n"
                      class="size-11 rounded-xl text-sm font-semibold transition-colors"
                      :class="
                        form.guests === n
                          ? 'bg-brand text-white'
                          : dark
                            ? 'bg-neutral-800 text-white hover:bg-neutral-700'
                            : 'bg-white text-brand-ink hover:bg-brand/10'
                      "
                      @click="form.guests = n"
                    >
                      {{ n }}
                    </button>
                  </div>
                </div>
              </div>
              <p v-if="settings" class="mt-2 text-xs" :class="mutedClass">
                Pro více než {{ settings.max_party_size }} osob nám prosím zavolejte.
              </p>

              <!-- Krok 2: čas -->
              <div class="mt-7">
                <span class="text-sm font-semibold" :class="labelClass">Čas příchodu</span>
                <div
                  v-if="loadingSlots || !settings"
                  class="mt-3 flex flex-wrap gap-2"
                  aria-busy="true"
                >
                  <span
                    v-for="n in 8"
                    :key="n"
                    class="h-11 w-20 animate-pulse rounded-xl"
                    :class="dark ? 'bg-neutral-800' : 'bg-white'"
                  />
                </div>
                <p
                  v-else-if="isClosedDate || availability?.closed"
                  class="mt-3 text-sm"
                  :class="mutedClass"
                >
                  V tento den máme zavřeno<template v-if="availability?.note">
                    ({{ availability.note }})</template
                  >. Vyberte prosím jiný den.
                </p>
                <p v-else-if="availability?.message" class="mt-3 text-sm" :class="mutedClass">
                  {{ availability.message }}
                </p>
                <p v-else-if="!freeSlots.length" class="mt-3 text-sm" :class="mutedClass">
                  Na tento den už nemáme volný stůl pro {{ form.guests }}
                  {{ form.guests === 1 ? 'osobu' : form.guests < 5 ? 'osoby' : 'osob' }}. Zkuste
                  jiný den nebo nám zavolejte.
                </p>
                <div
                  v-else
                  class="mt-3 flex flex-wrap gap-2"
                  role="radiogroup"
                  aria-label="Čas příchodu"
                >
                  <button
                    v-for="slot in availability?.slots"
                    :key="slot.time"
                    type="button"
                    role="radio"
                    :aria-checked="form.time === slot.time"
                    :disabled="!slot.available"
                    class="h-11 w-20 rounded-xl text-sm font-semibold tabular-nums transition-colors disabled:cursor-not-allowed disabled:line-through disabled:opacity-40"
                    :class="
                      form.time === slot.time
                        ? 'bg-brand text-white'
                        : dark
                          ? 'bg-neutral-800 text-white hover:bg-neutral-700'
                          : 'bg-white text-brand-ink hover:bg-brand/10'
                    "
                    @click="form.time = slot.time"
                  >
                    {{ slot.time }}
                  </button>
                </div>
              </div>

              <!-- Krok 3: kontakt -->
              <div v-if="form.time" class="mt-8 grid gap-5 sm:grid-cols-2">
                <label class="flex flex-col gap-2">
                  <span class="text-sm font-semibold" :class="labelClass">Jméno</span>
                  <input
                    v-model="form.first_name"
                    required
                    type="text"
                    autocomplete="given-name"
                    placeholder="Jan"
                    class="rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <label class="flex flex-col gap-2">
                  <span class="text-sm font-semibold" :class="labelClass">Příjmení</span>
                  <input
                    v-model="form.last_name"
                    type="text"
                    autocomplete="family-name"
                    placeholder="Novák"
                    class="rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <label class="flex flex-col gap-2">
                  <span class="text-sm font-semibold" :class="labelClass">Telefon</span>
                  <input
                    v-model="form.phone"
                    required
                    type="tel"
                    autocomplete="tel"
                    placeholder="777 123 456"
                    class="rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <label class="flex flex-col gap-2">
                  <span class="text-sm font-semibold" :class="labelClass"
                    >E-mail
                    <span class="font-normal" :class="mutedClass">(pro potvrzení)</span></span
                  >
                  <input
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    placeholder="vas@email.cz"
                    class="rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <label class="flex flex-col gap-2 sm:col-span-2">
                  <span class="text-sm font-semibold" :class="labelClass">Poznámka</span>
                  <textarea
                    v-model="form.note"
                    rows="2"
                    placeholder="Oslava, alergie, dětská židlička…"
                    class="resize-none rounded-xl px-4 py-3.5 focus:border-brand focus:ring-brand"
                    :class="inputClass"
                  />
                </label>
                <!-- Past na roboty: člověk pole nevidí -->
                <input
                  v-model="form.website"
                  type="text"
                  name="website"
                  tabindex="-1"
                  autocomplete="off"
                  aria-hidden="true"
                  class="absolute -left-[9999px] h-0 w-0 opacity-0"
                />
              </div>

              <p
                v-if="error"
                class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800"
                role="alert"
              >
                {{ error }}
              </p>

              <div v-if="form.time" class="mt-6 flex flex-wrap items-center gap-4">
                <button
                  type="submit"
                  :disabled="sending"
                  class="group inline-flex items-center justify-center gap-2 rounded-full bg-brand px-8 py-4 font-semibold text-white shadow-lg shadow-brand/25 transition-all hover:-translate-y-0.5 hover:bg-brand-dark disabled:opacity-60"
                >
                  {{ sending ? 'Odesílám…' : 'Rezervovat stůl' }}
                  <span
                    class="material-symbols-outlined text-[20px] transition-transform group-hover:translate-x-1"
                    >event_available</span
                  >
                </button>
                <p class="text-sm" :class="mutedClass">
                  {{ shortDate(form.date) }} v {{ form.time }} · {{ form.guests }}
                  {{ form.guests === 1 ? 'osoba' : form.guests < 5 ? 'osoby' : 'osob' }}
                </p>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
