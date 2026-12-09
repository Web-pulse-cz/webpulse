<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useApi } from '~/../app/composables/useApi';

const api = useApi();
const copy = useSiteCopy();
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
        text: `${copy.value.contact.businessPrefix}: ${form.business || '—'}\n\n${form.message}`,
      },
      locale.value,
    );
    sent.value = true;
    trackLeadConversion();
  } catch (error) {
    toast.error({
      title: copy.value.contact.errorTitle,
      message: copy.value.contact.errorText,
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
          {{ copy.contact.title }}
        </h2>
        <p class="m-0 text-pretty text-lg leading-relaxed text-[#E1E8FD]">
          {{ copy.contact.text }}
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
          <h3 class="m-0 text-2xl">{{ copy.contact.successTitle }}</h3>
          <p class="m-0 leading-relaxed text-brand-muted">
            {{ copy.contact.successText }}
          </p>
        </div>

        <form v-else class="flex flex-col gap-[18px]" @submit.prevent="onSubmit">
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              {{ copy.contact.name }}
              <input
                v-model="form.fullname"
                required
                name="jmeno"
                type="text"
                autocomplete="name"
                :placeholder="copy.contact.namePlaceholder"
                :class="inputClass"
              />
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              {{ copy.contact.phone }}
              <input
                v-model="form.phone"
                required
                name="telefon"
                type="tel"
                autocomplete="tel"
                :placeholder="copy.contact.phonePlaceholder"
                :class="inputClass"
              />
            </label>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              {{ copy.contact.email }}
              <input
                v-model="form.email"
                required
                name="email"
                type="email"
                autocomplete="email"
                :placeholder="copy.contact.emailPlaceholder"
                :class="inputClass"
              />
            </label>
            <label class="flex flex-col gap-1.5 text-sm font-semibold">
              {{ copy.contact.business }}
              <input
                v-model="form.business"
                name="podnik"
                type="text"
                :placeholder="copy.contact.businessPlaceholder"
                :class="inputClass"
              />
            </label>
          </div>
          <label class="flex flex-col gap-1.5 text-sm font-semibold">
            {{ copy.contact.message }}
            <textarea
              v-model="form.message"
              required
              name="zprava"
              rows="3"
              :placeholder="copy.contact.messagePlaceholder"
              :class="[inputClass, 'resize-y']"
            />
          </label>
          <button
            type="submit"
            :disabled="sending"
            class="cursor-pointer rounded-full border-none bg-brand-ink px-8 py-4 text-base font-bold text-white transition-colors hover:bg-brand disabled:cursor-wait disabled:opacity-70"
          >
            {{ sending ? copy.contact.sending : copy.contact.submit }}
          </button>
          <p class="m-0 text-center text-[13px] text-brand-muted">
            {{ copy.contact.privacy }}
          </p>
        </form>
      </div>
    </div>
  </section>
</template>
