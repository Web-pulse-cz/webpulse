<script setup lang="ts">
import { inject, ref } from 'vue';
import { Form } from 'vee-validate';
import { BuildingOfficeIcon, PhotoIcon } from '@heroicons/vue/24/outline';
import { useLanguageStore } from '~~/stores/languageStore';

const { $toast } = useNuxtApp();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const { formRef, validateForm } = useFormValidation();

const route = useRoute();
const router = useRouter();

const languageStore = useLanguageStore();
const selectedLocale = ref('cs');

const error = ref(false);
const loading = ref(false);

const pageTitle = ref(route.params.id === 'pridat' ? 'Nové logo' : 'Detail loga');

const breadcrumbs = ref([
  {
    name: 'Loga',
    link: '/obsah/loga',
    current: false,
  },
  {
    name: pageTitle.value,
    link: '/obsah/loga/pridat',
    current: true,
  },
]);

const item = ref({
  id: null as number | null,
  image: '' as string,
  name: '' as string,
  position: 0 as number,
  url: '' as string,
  translations: {} as object,
  sites: [] as number[],
});

const { markClean } = useDirtyGuard(item);
const translatableAttributes = ref([{ field: 'url' as string, label: 'URL' as string }]);

async function loadItem() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{
    id: number | null;
    image: string;
    name: string;
    position: number;
    url: string;
    translations: object;
  }>('/api/admin/logo/' + route.params.id, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((response) => {
      item.value = response;
      item.value.sites = response.sites.map((site) => site.id);
      breadcrumbs.value.pop();
      pageTitle.value = item.value.name;
      breadcrumbs.value.push({
        name: pageTitle.value,
        link: '/obsah/loga/' + route.params.id,
        current: true,
      });
      fillEmptyTranslations();
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst logo. Zkuste to prosím později.',
        severity: 'error',
      });
      router.push('/obsah/loga');
    })
    .finally(() => {
      loading.value = false;
      markClean();
    });
}

async function saveItem(redirect = true as boolean) {
  if (!(await validateForm())) return;

  const client = useSanctumClient();
  loading.value = true;

  await client<{
    id: number | null;
    type: string;
    price_type: string;
    price: number;
    tax_rate_id: number;
    currency_id: number;
    image: string;
    active: boolean;
    translations: object;
  }>(route.params.id === 'pridat' ? '/api/admin/logo' : '/api/admin/logo/' + route.params.id, {
    method: 'POST',
    body: JSON.stringify(item.value),
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      markClean();
      $toast.show({
        summary: 'Hotovo',
        detail:
          route.params.id === 'pridat'
            ? 'Logo bylo úspěšně vytvořeno.'
            : 'Logo bylo úspěšně upraveno.',
        severity: 'success',
      });
      if (!redirect && route.params.id === 'pridat') {
        router.push('/obsah/loga/' + response.id);
      } else if (redirect) {
        router.push('/obsah/loga');
      } else {
        loadItem();
      }
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail:
          'Nepodařilo se upravit logo. Zkontrolujte, že máte vyplněna všechna pole správně a zkuste to znovu.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

watch(selectedSiteHash, () => {
  loadItem();
});

useHead({
  title: pageTitle,
});

function fillEmptyTranslations() {
  // Set default translations for all languages
  languageStore.languages.forEach((language) => {
    if (item.value.translations[language.code] === undefined) {
      item.value.translations[language.code] = {};
      translatableAttributes.value.forEach((attribute) => {
        if (item.value.translations[language.code][attribute.field] === undefined) {
          item.value.translations[language.code][attribute.field] = '';
        }
      });
    }
  });
}

function updateItemImage(files) {
  item.value.image = files[0];
}

onMounted(() => {
  if (route.params.id !== 'pridat') {
    loadItem();
  }
  fillEmptyTranslations();
  if (route.params.id === 'pridat') markClean();
});

definePageMeta({
  middleware: 'sanctum:auth',
});
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'save' }, { type: 'save-and-leave' }]"
      slug="logos"
      :saving="loading"
      @save="saveItem"
    />
    <div
      v-if="loading && !item.id && route.params.id !== 'pridat'"
      class="grid animate-pulse grid-cols-1 gap-8 lg:grid-cols-12"
      aria-busy="true"
    >
      <div class="space-y-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200 lg:col-span-9">
        <div class="h-5 w-1/3 rounded bg-slate-200"></div>
        <div class="h-10 rounded bg-slate-100"></div>
        <div class="h-10 rounded bg-slate-100"></div>
        <div class="h-24 rounded bg-slate-100"></div>
      </div>
      <div class="h-64 rounded-xl bg-white shadow-sm ring-1 ring-slate-200 lg:col-span-3"></div>
    </div>
    <Form v-else ref="formRef" @submit="() => saveItem(false)">
      <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
        <div class="col-span-1 space-y-8 lg:col-span-9">
          <LayoutContainer>
            <div class="mb-8 flex items-center justify-between border-b border-slate-100 pb-5">
              <div class="flex items-center gap-3">
                <div
                  class="flex size-8 items-center justify-center rounded-lg bg-slate-900 text-white"
                >
                  <BuildingOfficeIcon class="size-5" />
                </div>
                <LayoutTitle class="!mb-0">Identita klienta</LayoutTitle>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold text-slate-400">Verze:</span>
                <span
                  class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"
                  ><span
                    class="size-1.5 shrink-0 rounded-full bg-primary-500"
                    aria-hidden="true"
                  />{{ selectedLocale }}</span
                >
              </div>
            </div>

            <div class="grid grid-cols-1 gap-x-8 gap-y-6 lg:grid-cols-2">
              <div class="col-span-1">
                <BaseFormInput
                  v-model="item.name"
                  label="Název klienta / firmy"
                  type="text"
                  name="name"
                  rules="required|min:1"
                  placeholder="Např. Apple Inc."
                />
              </div>

              <div class="col-span-1">
                <BaseFormInput
                  v-if="item.translations?.[selectedLocale]?.url !== undefined"
                  :key="`url-${selectedLocale}`"
                  v-model="item.translations[selectedLocale].url"
                  label="Webová stránka (URL)"
                  type="text"
                  name="url"
                  rules="required|min:3"
                  placeholder="https://www.klient.cz"
                />
              </div>

              <div class="col-span-full pt-4">
                <div
                  class="rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50 p-8 transition-colors hover:border-primary-300"
                >
                  <div class="mb-4 flex items-center gap-2">
                    <PhotoIcon class="size-4 text-slate-400" />
                    <span class="text-xs font-bold text-slate-500">Soubor loga</span>
                  </div>

                  <BaseFormUploadImage
                    v-model="item.image"
                    :multiple="false"
                    type="logo"
                    format="large"
                    label="Klikněte nebo přetáhněte logo klienta"
                    @update-files="updateItemImage"
                  />

                  <p class="mt-4 text-center text-xs text-slate-400">
                    Doporučený formát: <strong>SVG nebo průhledné PNG</strong>. Minimální šířka
                    400px.
                  </p>
                </div>
              </div>
            </div>
          </LayoutContainer>
        </div>

        <aside class="col-span-1 lg:sticky lg:top-8 lg:col-span-3">
          <LayoutActionsDetailBlock
            v-model:selected-locale="selectedLocale"
            v-model:translate-automatically="item.translateAutomatically"
            v-model:position="item.position"
            v-model:sites="item.sites"
            :allow-position="true"
            :allow-image="false"
            class="shadow-sm"
          />
        </aside>
      </div>
    </Form>
  </div>
</template>
