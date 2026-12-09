<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useApi } from '~/../app/composables/useApi';

const api = useApi();
const toast = useToast();
const { locale } = useI18n();

const form = reactive({
  fullname: '',
  phone: '',
  email: '',
  business: '',
  message: '',
});
const sent = ref(false);
const sending = ref(false);

const inputClass =
  'rounded-xl border-[1.5px] border-[#D9D5CA] px-3.5 py-[13px] text-[15px] font-normal outline-none transition-colors focus:border-brand';

// Konverze pro Google Ads (událost „odeslání poptávky“). Formulář po odeslání
// zůstává na stránce, takže stačí událost poslat – žádné přesměrování se nečeká.
function trackLeadConversion() {
  const w = window as unknown as { gtag?: (...args: unknown[]) => void };
  if (typeof w.gtag === 'function') {
    w.gtag('event', 'conversion_event_submit_lead_form');
  }
}

const onSubmit = async () => {
  if (sending.value) return;
  sending.value = true;
  try {
    await api.global.demand(
      {
        fullname: form.fullname,
        phone: form.phone,
        email: form.email,
        text: `Podnik: ${form.business || '—'}\n\n${form.message}`,
      },
      locale.value,
    );
    sent.value = true;
    trackLeadConversion();
  } catch (error) {
    toast.error({
      title: 'Chyba',
      message: 'Poptávku se nepodařilo odeslat. Zkuste to prosím znovu, nebo mi zavolejte.',
      position: 'topRight',
    });
    console.error('Error submitting demand form:', error);
  } finally {
    sending.value = false;
  }
};
</script>

<template>
  <section id="kontakt" class="section bg-brand">
    <div class="container-x grid items-start gap-14 lg:grid-cols-[1fr_1.1fr]">
      <div class="reveal reveal-left flex flex-col gap-5">
        <h2 class="m-0 text-[clamp(34px,3.8vw,52px)] leading-[1.05] !text-white">
          Chcete vidět, jak by mohl vypadat váš web?
        </h2>
        <p class="m-0 text-pretty text-lg leading-relaxed text-[#E1E8FD]">
          Nechte mi číslo. Ozvu se do 48 hodin a do 3 dnů vám pošlu ukázku zdarma.
        </p>
        <div class="mt-2 flex flex-col gap-3 text-[17px] font-semibold">
          <a href="tel:+420773284824" class="text-white hover:text-brand-accent">
            +420 773 284 824
          </a>
          <a href="mailto:hanzl.martas@gmail.com" class="text-white hover:text-brand-accent">
            hanzl.martas@gmail.com
          </a>
        </div>
      </div>

      <div class="reveal reveal-right rounded-[28px] bg-white p-6 sm:p-9">
        <div v-if="sent" class="flex flex-col items-center gap-4 px-6 py-12 text-center">
          <span
            class="grid size-16 place-items-center rounded-full bg-brand-soft text-[28px] font-extrabold text-brand"
          >
            ✓
          </span>
          <h3 class="m-0 text-2xl">Děkuji, ozvu se!</h3>
          <p class="m-0 leading-relaxed text-brand-muted">
            Do 48 hodin vám zavolám a domluvíme se na ukázce.
          </p>
        </div>

        <form v-else class="flex flex-col gap-[18px]" @submit.prevent="onSubmit">
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              Jméno
              <input
                v-model="form.fullname"
                required
                name="jmeno"
                type="text"
                autocomplete="name"
                placeholder="Jana Nováková"
                :class="inputClass"
              />
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              Telefon
              <input
                v-model="form.phone"
                required
                name="telefon"
                type="tel"
                autocomplete="tel"
                placeholder="+420 …"
                :class="inputClass"
              />
            </label>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              E‑mail
              <input
                v-model="form.email"
                required
                name="email"
                type="email"
                autocomplete="email"
                placeholder="vas@email.cz"
                :class="inputClass"
              />
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              Název podniku nebo odkaz na Google
              <input
                v-model="form.business"
                name="podnik"
                type="text"
                placeholder="Restaurace U Lípy"
                :class="inputClass"
              />
            </label>
          </div>
          <label class="flex flex-col gap-1.5 text-sm font-semibold">
            Co by vám web měl ušetřit?
            <textarea
              v-model="form.message"
              required
              name="zprava"
              rows="3"
              placeholder="Např. telefonování kvůli rezervacím"
              :class="[inputClass, 'resize-y']"
            />
          </label>
          <button
            type="submit"
            :disabled="sending"
            class="cursor-pointer rounded-full border-none bg-brand-ink px-8 py-4 text-base font-bold text-white transition-colors hover:bg-brand disabled:cursor-wait disabled:opacity-70"
          >
            {{ sending ? 'Odesílám…' : 'Chci ukázku zdarma' }}
          </button>
          <p class="m-0 text-center text-[13px] text-brand-muted">
            Žádný spam. Údaje použiju jen k odpovědi na poptávku.
          </p>
        </form>
      </div>
    </div>
  </section>
</template>
