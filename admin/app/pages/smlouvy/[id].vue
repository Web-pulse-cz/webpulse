<script setup lang="ts">
import { ref, inject } from 'vue';
import { Form } from 'vee-validate';
import { DocumentTextIcon, UserIcon } from '@heroicons/vue/24/outline';

const { $toast } = useNuxtApp();
const route = useRoute();
const router = useRouter();
const { formRef, validateForm } = useFormValidation();
const error = ref(false);
const loading = ref(false);
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const tabs = ref([
  { name: 'Základní údaje', link: '#info', current: false },
  { name: 'Obsah smlouvy', link: '#obsah', current: false },
]);

const pageTitle = ref(route.params.id === 'pridat' ? 'Nová smlouva' : 'Detail smlouvy');
const breadcrumbs = ref([
  { name: 'Smlouvy', link: '/smlouvy', current: false },
  { name: pageTitle.value, link: '/smlouvy/pridat', current: true },
]);

const employees = ref([]);
const projects = ref([]);

const item = ref({
  id: null,
  title: '',
  description: '',
  type: 'other',
  status: 'draft',
  employee_id: null,
  project_id: null,
  date_from: '',
  date_to: '',
  salary: 0,
  salary_type: 'monthly',
  currency_id: null,
  content: '',
  signed_by_employee: '',
  signed_at: '',
  terms: '',
  benefits: '',
  vacation_days: 20,
  notice_period_days: 60,
  note: '',
  sites: [] as number[],
});

const { markClean } = useDirtyGuard(item);

const typeOptions = ref([
  { value: 'hpp', name: 'HPP' },
  { value: 'dpp', name: 'DPP' },
  { value: 'dpc', name: 'DPČ' },
  { value: 'osvc', name: 'OSVČ' },
  { value: 'internship', name: 'Stáž' },
  { value: 'nda', name: 'NDA' },
  { value: 'other', name: 'Jiný' },
]);
const statusOptions = ref([
  { value: 'draft', name: 'Koncept' },
  { value: 'active', name: 'Aktivní' },
  { value: 'terminated', name: 'Ukončená' },
  { value: 'expired', name: 'Vypršelá' },
]);
const salaryTypeOptions = ref([
  { value: 'monthly', name: 'Měsíčně' },
  { value: 'hourly', name: 'Hodinově' },
]);

async function loadItem() {
  const client = useSanctumClient();
  loading.value = true;
  await client('/api/admin/contract/' + route.params.id, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((r) => {
      item.value = {
        ...r,
        sites: Array.isArray(r.sites)
          ? r.sites.map((s: any) => (typeof s === 'object' ? s.id : s))
          : [],
      };
      pageTitle.value = r.title;
      breadcrumbs.value[1] = {
        name: r.title,
        link: '/smlouvy/' + route.params.id,
        current: true,
      };
    })
    .catch(() => {
      error.value = true;
    })
    .finally(() => {
      loading.value = false;
      markClean();
    });
}

async function loadEmployees() {
  const client = useSanctumClient();
  await client('/api/admin/employee', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((r) => {
      const d = r?.data || r;
      employees.value = d.map((e: any) => ({
        value: e.id,
        name: e.full_name || e.first_name + ' ' + e.last_name,
      }));
    })
    .catch(() => {});
}

async function loadProjects() {
  const client = useSanctumClient();
  await client('/api/admin/project', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((r) => {
      const d = r?.data || r;
      projects.value = d.map((p: any) => ({
        value: p.id,
        name: p.name,
      }));
    })
    .catch(() => {});
}

async function saveItem(redirect = true) {
  if (!(await validateForm(tabs))) return;
  const client = useSanctumClient();
  loading.value = true;
  await client(
    route.params.id === 'pridat' ? '/api/admin/contract' : '/api/admin/contract/' + route.params.id,
    {
      method: 'POST',
      body: JSON.stringify(item.value),
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Site-Hash': selectedSiteHash.value,
      },
    },
  )
    .then((r) => {
      markClean();
      $toast.show({
        summary: 'Hotovo',
        detail: route.params.id === 'pridat' ? 'Smlouva vytvořena.' : 'Smlouva upravena.',
        severity: 'success',
      });
      if (!redirect && route.params.id === 'pridat') router.push('/smlouvy/' + r.id);
      else if (redirect) router.push('/smlouvy');
      else loadItem();
    })
    .catch(() => {
      $toast.show({ summary: 'Chyba', detail: 'Nepodařilo se uložit smlouvu.', severity: 'error' });
    })
    .finally(() => {
      loading.value = false;
    });
}

watchEffect(() => {
  if (!route?.path) return;
  const hash = route.hash || '#info';
  tabs.value.forEach((tab) => {
    tab.current = tab.link === hash;
  });
  if (!tabs.value.some((t) => t.current)) {
    tabs.value[0].current = true;
  }
});

useHead({
  title: pageTitle,
});
onMounted(() => {
  loadEmployees();
  loadProjects();
  if (route.params.id !== 'pridat') loadItem();
  if (route.params.id === 'pridat') markClean();
});
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'save' }, { type: 'save-and-leave' }]"
      slug="employee_contracts"
      :saving="loading"
      @save="saveItem"
    />
    <LayoutTabs :tabs="tabs" class="sticky top-16 z-30" />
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
        <div class="col-span-1 lg:col-span-9">
          <!-- Info tab -->
          <div
            v-show="tabs.find((tab) => tab.current && tab.link === '#info')"
            data-tab-panel="#info"
          >
            <div class="space-y-8">
              <LayoutContainer>
                <div class="mb-6 flex items-center gap-3">
                  <div
                    class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
                  >
                    <DocumentTextIcon class="size-5" />
                  </div>
                  <LayoutTitle class="!mb-0">Základní údaje</LayoutTitle>
                </div>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                  <BaseFormInput
                    v-model="item.title"
                    label="Název smlouvy"
                    name="title"
                    rules="required"
                    class="col-span-full"
                  />
                  <BaseFormSelect
                    v-model="item.type"
                    label="Typ"
                    name="type"
                    :options="typeOptions"
                  />
                  <BaseFormSelect
                    v-model="item.status"
                    label="Stav"
                    name="status"
                    :options="statusOptions"
                  />
                  <BaseFormInput
                    v-model="item.date_from"
                    label="Platnost od"
                    name="date_from"
                    type="date"
                  />
                  <BaseFormInput
                    v-model="item.date_to"
                    label="Platnost do"
                    name="date_to"
                    type="date"
                  />
                  <BaseFormTextarea
                    v-model="item.description"
                    label="Popis"
                    name="description"
                    rows="3"
                    class="col-span-full"
                  />
                </div>
              </LayoutContainer>

              <LayoutContainer>
                <div class="mb-6 flex items-center gap-3">
                  <div
                    class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
                  >
                    <UserIcon class="size-5" />
                  </div>
                  <LayoutTitle class="!mb-0">Přiřazení</LayoutTitle>
                </div>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                  <BaseFormSelect
                    v-model="item.employee_id"
                    label="Zaměstnanec"
                    name="employee_id"
                    :options="employees"
                    placeholder="-- Žádný --"
                  />
                  <BaseFormSelect
                    v-model="item.project_id"
                    label="Projekt"
                    name="project_id"
                    :options="projects"
                    placeholder="-- Žádný --"
                  />
                </div>
              </LayoutContainer>

              <LayoutContainer v-if="item.type !== 'nda' && item.type !== 'other'">
                <div class="mb-6 flex items-center gap-3">
                  <div
                    class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
                  >
                    <DocumentTextIcon class="size-5" />
                  </div>
                  <LayoutTitle class="!mb-0">Pracovní podmínky</LayoutTitle>
                </div>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                  <BaseFormInput v-model="item.salary" label="Odměna" name="salary" type="number" />
                  <BaseFormSelect
                    v-model="item.salary_type"
                    label="Typ odměny"
                    name="salary_type"
                    :options="salaryTypeOptions"
                  />
                  <BaseFormInput
                    v-model="item.vacation_days"
                    label="Dovolená (dní)"
                    name="vacation_days"
                    type="number"
                  />
                  <BaseFormInput
                    v-model="item.notice_period_days"
                    label="Výpovědní lhůta (dní)"
                    name="notice_period_days"
                    type="number"
                  />
                  <BaseFormInput
                    v-model="item.signed_by_employee"
                    label="Podepsáno zaměstnancem"
                    name="signed_by_employee"
                  />
                  <BaseFormInput
                    v-model="item.signed_at"
                    label="Datum podpisu"
                    name="signed_at"
                    type="date"
                  />
                  <BaseFormTextarea
                    v-model="item.terms"
                    label="Podmínky"
                    name="terms"
                    rows="3"
                    class="col-span-full"
                  />
                  <BaseFormTextarea
                    v-model="item.benefits"
                    label="Benefity"
                    name="benefits"
                    rows="3"
                    class="col-span-full"
                  />
                </div>
              </LayoutContainer>

              <LayoutContainer>
                <BaseFormTextarea v-model="item.note" label="Poznámka" name="note" rows="3" />
              </LayoutContainer>
            </div>
          </div>

          <!-- Content tab (WYSIWYG) -->
          <div
            v-show="tabs.find((tab) => tab.current && tab.link === '#obsah')"
            data-tab-panel="#obsah"
          >
            <LayoutContainer>
              <div class="mb-6 flex items-center gap-3">
                <div
                  class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"
                >
                  <DocumentTextIcon class="size-5" />
                </div>
                <LayoutTitle class="!mb-0">Obsah smlouvy</LayoutTitle>
              </div>
              <p class="mb-4 text-sm text-slate-500">
                Obsah smlouvy se při uložení automaticky vygeneruje do PDF.
              </p>
              <BaseFormEditor v-model="item.content" label="Text smlouvy" />
            </LayoutContainer>
          </div>
        </div>

        <div class="col-span-1 lg:sticky lg:top-24 lg:col-span-3">
          <LayoutActionsDetailBlock
            v-model:sites="item.sites"
            :allow-image="false"
            :allow-is-active="false"
            :allow-translations="false"
          />
        </div>
      </div>
    </Form>
  </div>
</template>
