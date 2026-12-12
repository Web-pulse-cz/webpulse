<script setup lang="ts">
import { computed, ref } from 'vue';
import { Form } from 'vee-validate';
import {
  ArrowTopRightOnSquareIcon,
  CheckCircleIcon,
  ClipboardDocumentListIcon,
  HeartIcon,
  PlusIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';
import { useActivityStore } from '~~/stores/activityStore';

/**
 * Celý detail kontaktu. Používá ho stránka /kontakty/[id] i dialog z tabulky kontaktů.
 * V režimu `embedded` (dialog) se záložky přepínají lokálně, ne přes URL hash,
 * a místo přesměrování po uložení se emituje `saved` / `close`.
 */
const props = withDefaults(
  defineProps<{
    contactId: string | number;
    embedded?: boolean;
    initialTab?: string;
  }>(),
  {
    embedded: false,
    initialTab: '#info',
  },
);

const emit = defineEmits<{
  saved: [];
  close: [];
}>();

const activityStore = useActivityStore();

const { $toast } = useNuxtApp();

const route = useRoute();
const router = useRouter();
const { formRef, validateForm } = useFormValidation();

const isNew = computed(() => String(props.contactId) === 'pridat');

const error = ref(false);
const loading = ref(false);

const phases = ref([]);
const sources = ref([]);
const tasks = ref([]);
const lists = ref([]);

const pageTitle = ref(isNew.value ? 'Nový kontakt' : 'Detail kontaktu');

const tabs = ref<{ name: string; link: string; current: boolean; errors?: number }[]>([
  { name: 'Základní údaje', link: '#info', current: false },
  { name: 'Proces', link: '#proces', current: false },
  { name: 'Historie', link: '#historie', current: false },
  { name: 'Lidé', link: '#lide', current: false },
]);

// Aktivní záložka v režimu embedded (dialog) – nezávislá na URL
const activeTab = ref(props.initialTab);

const historyDialog = ref({
  open: false,
  item: null,
});

const showCreateBoardCardDialog = ref(false);

type TimelineEntryData = { id: number; created_at?: string | null } & Record<string, unknown>;

const timelineItems = computed(() => {
  const historyEntries = ((item.value.history || []) as TimelineEntryData[]).map((entry) =>
    entry.type === 'last_contact'
      ? {
          // Řadí se podle data samotného kontaktu, ne podle data vytvoření záznamu
          kind: 'last_contact' as const,
          date: String(entry.description ?? '').replace(' ', 'T'),
          data: entry,
        }
      : {
          kind: 'history' as const,
          date: entry.created_at,
          data: entry,
        },
  );
  const boardCardEntries = ((item.value.board_cards || []) as TimelineEntryData[]).map((entry) => ({
    kind: 'board_card' as const,
    date: entry.created_at,
    data: entry,
  }));

  return [...historyEntries, ...boardCardEntries].sort(
    (a, b) => new Date(b.date ?? 0).getTime() - new Date(a.date ?? 0).getTime(),
  );
});

const breadcrumbs = ref([
  {
    name: 'Kontakty',
    link: '/kontakty',
    current: false,
  },
  {
    name: pageTitle.value,
    link: '/kontakty/pridat',
    current: true,
  },
]);

const intrests = ref([
  { key: 'business', name: 'Vlastní byznys, tvoření PP', value: 0 },
  { key: 'extra', name: 'Přivýdělek/extra příjem k tomu, co děláš teď', value: 0 },
  { key: 'growth', name: 'Osobní a podnikatelský růst', value: 0 },
  { key: 'comunity', name: 'Komunitu lidí, co na sobě pracují a vzájemně se podporují', value: 0 },
  { key: 'health', name: 'Prevenci zdraví, healthspan', value: 0 },
]);

const item = ref({
  id: null as number | null,
  firstname: '' as string,
  lastname: '' as string,
  phone_prefix: '+420' as string,
  phone: '' as string,
  email: '' as string,
  company: '' as string,
  street: '' as string,
  city: '' as string,
  zip: '' as string,
  occupation: '' as string,
  goal: '' as string,
  note: '' as string,
  contact_source_id: null as number | string | null,
  contact_phase_id: null as number | string | null,
  next_meeting: '' as string,
  formatted_next_meeting: '' as string,
  next_contact: '' as string,
  formatted_next_contact: '' as string,
  last_contacted_at: '' as string,
  formatted_last_contacted_at: '' as string,
  contact_id: null as number | null,
  history: [] as [],
  board_cards: [] as [],
  contacts: [] as [],
  interests: [] as [],
  parent_contact: {
    id: 0 as number | null,
    firstname: '' as string,
    lastname: '' as string,
  },
  source: {
    id: null as number | null,
    name: '' as string,
    color: '' as string,
  },
  phase: {
    id: null as number | null,
    name: '' as string,
    color: '' as string,
  },
  tasks: [] as [],
  lists: [] as [],
});

const { markClean, isDirty } = useDirtyGuard(item);

defineExpose({ isDirty });

const parentContactOptions = ref({
  firstname: 'Osobní' as string,
  lastname: 'kontakt' as string,
  id: null as number | null,
});

async function loadItem() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{
    id: number | null;
    firstname: string;
    lastname: string;
    phone_prefix: string;
    phone: string;
    email: string;
    company: string;
    street: string;
    city: string;
    zip: string;
    occupation: string;
    goal: string;
    note: string;
    contact_source_id: number | null;
    contact_phase_id: number | null;
    next_meeting: string;
    formatted_next_meeting: string;
    next_contact: string;
    formatted_next_contact: string;
    last_contacted_at: string;
    formatted_last_contacted_at: string;
    contact_id: number | null;
    parent_contact: {
      id: number | null;
      firstname: string;
      lastname: string;
    };
    source: {
      id: number | null;
      name: string;
      color: string;
    };
    phase: {
      id: number | null;
      name: string;
      color: string;
    };
    tasks: {
      id: number | null;
      name: string;
      phase_id: string;
    }[];
    lists: {
      id: number | null;
      name: string;
    };
    interests: number[];
  }>('/api/admin/contact/' + props.contactId, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      item.value = response;
      item.value.tasks = response.tasks.map((task) => task.id);
      item.value.lists = response.lists.map((list) => list.id);
      if (!item.value.interests || !item.value.interests.length) {
        item.value.interests = intrests.value;
      }
      breadcrumbs.value.pop();
      pageTitle.value = item.value.firstname + ' ' + item.value.lastname;
      breadcrumbs.value.push({
        name: pageTitle.value,
        link: '/kontakty/' + props.contactId,
        current: true,
      });
      if (
        item.value.contacts &&
        item.value.contacts.data &&
        !item.value.contacts.data.length &&
        tabs.value.find((tab) => tab.link === '#lide')
      ) {
        tabs.value.pop();
        if (props.embedded && activeTab.value === '#lide') activeTab.value = '#info';
      }
      if (item.value.parent_contact) {
        parentContactOptions.value = {
          firstname: item.value.parent_contact.firstname,
          lastname: item.value.parent_contact.lastname,
          id: item.value.parent_contact.id,
        };
      }
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst detail kontaktu. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
      markClean();
    });
}

async function loadPhases() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{ id: number }>('/api/admin/contact/phase', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      response.forEach((phase: { id: number; name: string }) => {
        phases.value.push({
          value: phase.id,
          name: phase.name,
        });
      });
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst fáze. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

async function loadSources() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{ id: number }>('/api/admin/contact/source', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      response.forEach((source: { id: number; name: string }) => {
        sources.value.push({
          value: source.id,
          name: source.name,
        });
      });
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst zdroje. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

async function loadTasks() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{ id: number }>('/api/admin/contact/task', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      tasks.value = response;
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst zdroje. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

async function loadLists() {
  const client = useSanctumClient();
  loading.value = true;

  await client<{ id: number }>('/api/admin/contact/list', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then((response) => {
      lists.value = response;
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst seznamy kontaktů. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

async function saveItem(redirect = true as boolean) {
  if (!(await validateForm(tabs))) {
    // validateForm přepíná záložku přes URL hash; v dialogu ji přepneme lokálně
    if (props.embedded) {
      const current = tabs.value.find((tab) => tab.current);
      const firstWithError = tabs.value.find((tab) => tab.errors);
      if (firstWithError && !current?.errors) activeTab.value = firstWithError.link;
    }
    return false;
  }
  const client = useSanctumClient();
  loading.value = true;
  let saved = false;

  await client<{
    id: number | null;
    firstname: string;
    lastname: string;
    phone_prefix: string;
    phone: string;
    email: string;
    company: string;
    street: string;
    city: string;
    zip: string;
    occupation: string;
    goal: string;
    note: string;
    contact_source_id: number | null;
    contact_phase_id: number | null;
    next_meeting: string;
    formatted_next_meeting: string;
    next_contact: string;
    formatted_next_contact: string;
    last_contacted_at: string;
    formatted_last_contacted_at: string;
    contact_id: number | null;
    parent_contact: {
      id: number | null;
      firstname: string;
      lastname: string;
    };
    source: {
      id: number | null;
      name: string;
      color: string;
    };
    phase: {
      id: number | null;
      name: string;
      color: string;
    };
    tasks: {
      id: number | null;
      name: string;
      phase_id: string;
    }[];
    lists: {
      id: number | null;
      name: string;
    };
    interests: number[];
  }>(isNew.value ? '/api/admin/contact' : '/api/admin/contact/' + props.contactId, {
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
        detail: isNew.value ? 'Kontakt byl úspěšně vytvořen.' : 'Kontakt byl úspěšně upraven.',
        severity: 'success',
      });
      saved = true;
      if (props.embedded) {
        emit('saved');
        if (redirect) emit('close');
        else loadItem();
      } else if (!redirect && isNew.value) {
        router.push(`/kontakty/${response.id}`);
      } else if (redirect) {
        router.push('/kontakty');
      } else {
        loadItem();
      }
    })
    .catch(() => {
      $toast.show({
        summary: 'Chyba',
        detail:
          'Nepodařilo se uložit kontakt. Zkontrolujte, že máte vyplněna všechna pole správně a zkuste to znovu.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });

  return saved;
}

async function saveHistoryItem(item: { id: number }) {
  await saveItem(false);
  const client = useSanctumClient();
  loading.value = true;

  await client(
    !item.id
      ? '/api/admin/contact/history/' + props.contactId
      : '/api/admin/contact/history/' + props.contactId + '/' + item.id,
    {
      method: 'POST',
      body: JSON.stringify(item),
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
    },
  )
    .then(() => {
      $toast.show({
        summary: 'Hotovo',
        detail: `Záznám historie byl úspěšně ${!item.id ? 'vytvořen' : 'uložen'}.`,
        severity: 'success',
      });
    })
    .catch(() => {
      $toast.show({
        summary: 'Chyba',
        detail:
          'Nepodařilo se uložit záznam historie. Zkontrolujte, že máte vyplněna všechna pole správně a zkuste to znovu.',
        severity: 'error',
      });
    })
    .finally(() => {
      historyDialog.value.open = false;
      historyDialog.value.item = {};
      loading.value = false;
      loadItem();
    });
}

async function deleteHistoryItem(item: { id: number }) {
  const client = useSanctumClient();
  loading.value = true;

  await client<Record<string, any>>('/api/admin/contact/history/destroy/' + item.id, {
    method: 'DELETE',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then(() => {
      $toast.show({
        summary: 'Hotovo',
        detail: `Záznám historie byl úspěšně smazán.`,
        severity: 'success',
      });
    })
    .catch(() => {
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se smazat záznam historie.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
      loadItem();
    });
}

function addRemoveItemTask(taskId) {
  if (item.value.tasks.includes(taskId)) {
    item.value.tasks = item.value.tasks.filter((task) => task !== taskId);
    return;
  } else {
    item.value.tasks.push(taskId);
  }
}

function editHistoryItem(history) {
  historyDialog.value.item = history;
  historyDialog.value.open = true;
}

function setLastContactedAt(date: string) {
  item.value.formatted_last_contacted_at = date;
}

if (!props.embedded) {
  useHead({
    title: pageTitle,
  });
}

watchEffect(() => {
  if (props.embedded) {
    const link = activeTab.value;
    tabs.value.forEach((tab) => {
      tab.current = tab.link === link;
    });
    return;
  }
  const routeTabHash = route.hash;
  if (routeTabHash && routeTabHash !== '') {
    tabs.value.forEach((tab) => {
      tab.current = tab.link === routeTabHash;
    });
  } else {
    tabs.value[0].current = true;
    router.replace(route.path + '#info');
  }
});

// Ctrl/Cmd+S v dialogu (na stránce to řeší LayoutHeader)
function onKeydown(event: KeyboardEvent) {
  if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) return;
  if (event.key.toLowerCase() !== 's') return;
  event.preventDefault();
  if (loading.value) return;
  saveItem(false);
}

onMounted(() => {
  if (!isNew.value) {
    loadItem();
  } else {
    tabs.value.pop();
    tabs.value.pop();
    item.value.interests = intrests.value;
  }
  activityStore.fetchActivities(true);
  loadPhases();
  loadSources();
  loadTasks();
  loadLists();
  if (isNew.value) markClean();
  if (props.embedded) window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
  if (props.embedded) window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
  <div :class="embedded ? 'space-y-6' : 'space-y-6 pb-20'">
    <div
      v-if="embedded"
      class="sticky top-0 z-30 -mx-4 -mt-4 border-b border-slate-200 bg-background px-4 pt-4 sm:-mx-6 sm:-mt-6 sm:px-6 sm:pt-6"
    >
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-display text-xl font-semibold text-slate-900 lg:text-2xl">
          {{ pageTitle }}
        </h2>
        <div class="flex items-center gap-2">
          <span v-if="isDirty" class="hidden text-sm text-amber-600 sm:inline">
            Neuložené změny
          </span>
          <NuxtLink
            v-if="!isNew"
            :to="`/kontakty/${contactId}${activeTab}`"
            class="inline-flex items-center rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
            title="Otevřít na celé stránce"
            aria-label="Otevřít na celé stránce"
          >
            <ArrowTopRightOnSquareIcon class="size-5" aria-hidden="true" />
          </NuxtLink>
          <BaseButton variant="secondary" type="button" :disabled="loading" @click="saveItem(true)">
            Uložit a zavřít
          </BaseButton>
          <BaseButton variant="primary" type="button" :disabled="loading" @click="saveItem(false)">
            Uložit
          </BaseButton>
          <button
            type="button"
            class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
            aria-label="Zavřít"
            @click="emit('close')"
          >
            <XMarkIcon class="size-6" aria-hidden="true" />
          </button>
        </div>
      </div>
      <LayoutTabs :tabs="tabs" local @select="activeTab = $event" />
    </div>
    <template v-else>
      <LayoutHeader
        :title="pageTitle"
        :breadcrumbs="breadcrumbs"
        :actions="[{ type: 'save' }, { type: 'save-and-leave' }]"
        slug="contacts"
        :modify-bottom="false"
        :saving="loading"
        @save="saveItem"
      />

      <LayoutTabs :tabs="tabs" class="sticky top-14 z-30 bg-background" />
    </template>
    <div
      v-if="loading && !item.id && !isNew"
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
      <div v-show="tabs.find((tab) => tab.current && tab.link === '#info')" data-tab-panel="#info">
        <div class="space-y-6">
          <LayoutFormSection title="Kontaktní údaje" description="Jak se s kontaktem spojit.">
            <BaseFormInput
              v-model="item.firstname"
              label="Jméno"
              type="text"
              name="firstname"
              rules="required|min:3"
            />
            <BaseFormInput
              v-model="item.lastname"
              label="Příjmení"
              type="text"
              name="lastname"
              rules="required|min:3"
            />
            <BaseFormInput
              v-model="item.email"
              label="E-mail"
              type="text"
              name="email"
              rules="email"
              placeholder="klient@email.cz"
            />
            <BaseFormInput
              v-model="item.phone"
              label="Telefonní číslo"
              type="text"
              name="phone"
              placeholder="+420 000 000 000"
            />
          </LayoutFormSection>

          <LayoutFormSection
            title="Fakturační adresa"
            description="Sídlo nebo adresa pro fakturaci. Vše je volitelné."
          >
            <BaseFormInput
              v-model="item.company"
              label="Název firmy"
              type="text"
              name="company"
              class="sm:col-span-2"
            />
            <BaseFormInput
              v-model="item.street"
              label="Ulice a číslo popisné"
              type="text"
              name="street"
              class="sm:col-span-2"
            />
            <BaseFormInput v-model="item.zip" label="PSČ" type="text" name="zip" />
            <BaseFormInput v-model="item.city" type="text" label="Město" name="city" />
          </LayoutFormSection>

          <LayoutFormSection
            title="Kontext"
            description="Čím se člověk zabývá a kam míří. Poznámku vidí jen váš tým."
          >
            <BaseFormInput
              v-model="item.occupation"
              type="text"
              label="Práce / obor / studium"
              name="occupation"
              class="sm:col-span-2"
            />
            <BaseFormInput
              v-model="item.goal"
              type="text"
              label="Sen nebo životní cíl"
              name="goal"
              class="sm:col-span-2"
            />
            <BaseFormTextarea
              v-model="item.note"
              label="Interní poznámka k osobě"
              name="note"
              rows="4"
              class="sm:col-span-2"
            />
          </LayoutFormSection>

          <LayoutFormSection
            title="Původ a zařazení"
            description="Odkud kontakt přišel, kdo ho doporučil a do jakých seznamů patří."
          >
            <BaseFormSelect
              v-model="item.contact_source_id"
              :options="sources"
              label="Jak nás našel?"
              name="contact_source_id"
            />
            <ContactAutocomplete
              v-model="item.contact_id"
              :contact-options="parentContactOptions"
              label="Doporučil (ambasador)"
            />
            <BaseFormMultiSelect
              v-model="item.lists"
              name="lists"
              label="Seznamy"
              :options="lists ?? []"
              placeholder="Přidat do seznamu…"
              empty-text="Kontakt je ve všech seznamech."
              class="sm:col-span-2"
            />
          </LayoutFormSection>
        </div>
      </div>

      <div
        v-show="tabs.find((tab) => tab.current && tab.link === '#proces')"
        data-tab-panel="#proces"
      >
        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
          <div class="col-span-1 space-y-6 lg:col-span-4">
            <LayoutContainer>
              <LayoutTitle>Obchodní status</LayoutTitle>
              <div class="space-y-6">
                <BaseFormSelect
                  v-model="item.contact_phase_id"
                  :options="phases"
                  label="Aktuální fáze procesu"
                  name="contact_phase_id"
                  class="col-span-full"
                />
                <div class="space-y-4">
                  <BaseFormInput
                    v-model="item.formatted_next_meeting"
                    type="datetime-local"
                    label="Příští meeting (osobně)"
                    name="next_meeting"
                  />
                  <BaseFormInput
                    v-model="item.formatted_next_contact"
                    type="datetime-local"
                    label="Příští kontakt (Follow-up)"
                    name="next_contact"
                  />
                  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <BaseFormInput
                      v-model="item.formatted_last_contacted_at"
                      type="datetime-local"
                      label="Naposledy kontaktováno"
                      name="last_contacted_at"
                      class="col-span-full"
                    />
                    <BaseButton
                      type="button"
                      class="col-span-full"
                      @click="
                        setLastContactedAt(
                          new Date(Date.now() - new Date().getTimezoneOffset() * 60000)
                            .toISOString()
                            .slice(0, 16),
                        )
                      "
                      >Teď</BaseButton
                    >
                  </div>
                </div>
              </div>
            </LayoutContainer>
          </div>

          <div class="col-span-1 lg:col-span-4">
            <LayoutContainer>
              <div class="mb-6 flex items-center gap-2">
                <HeartIcon class="size-5 text-rose-500" />
                <LayoutTitle class="!mb-0">Úroveň zájmu</LayoutTitle>
              </div>
              <div class="space-y-5">
                <div
                  v-for="(interest, index) in item.interests"
                  :key="index"
                  class="flex items-center gap-4 rounded-xl border border-slate-100 bg-slate-50 p-3"
                >
                  <BaseFormInput
                    v-model="interest.value"
                    type="number"
                    :name="interest.key"
                    :label="interest.name"
                    class="!mb-0 flex-1"
                    min="0"
                    max="10"
                  />
                </div>
              </div>
            </LayoutContainer>
          </div>

          <div class="col-span-1 lg:col-span-4">
            <LayoutContainer class="max-h-[600px] overflow-y-auto">
              <div class="mb-6 flex items-center gap-2">
                <CheckCircleIcon class="size-5 text-emerald-500" />
                <LayoutTitle class="!mb-0">Checklist úkolů</LayoutTitle>
              </div>
              <div class="grid grid-cols-1 gap-3">
                <BaseFormCheckbox
                  v-for="(task, key) in tasks"
                  :key="key"
                  :label="task.name"
                  :name="task.id"
                  :value="item.tasks.includes(task.id)"
                  :checked="item.tasks.includes(task.id)"
                  class="!w-full rounded-xl border p-3 transition-colors hover:bg-slate-50"
                  type="badge"
                  :color="task.phase_color"
                  @change="addRemoveItemTask(task.id)"
                />
              </div>
            </LayoutContainer>
          </div>
        </div>
      </div>

      <template v-if="tabs.find((tab) => tab.current && tab.link === '#historie')">
        <LayoutContainer>
          <div class="mb-8 flex items-center justify-between border-b border-slate-100 pb-6">
            <div>
              <LayoutTitle class="!mb-1">Časová osa kontaktu</LayoutTitle>
              <p class="text-sm text-slate-500">
                Chronologický přehled všech interakcí a změn fází.
              </p>
            </div>
            <div class="flex items-center gap-3">
              <BaseButton
                variant="secondary"
                size="xl"
                type="button"
                @click="showCreateBoardCardDialog = true"
              >
                <ClipboardDocumentListIcon class="mr-2 size-5" />
                Vytvořit kartičku
              </BaseButton>
              <BaseButton
                variant="primary"
                size="xl"
                type="button"
                class="shadow-lg shadow-primary-100"
                @click="
                  historyDialog.item = {};
                  historyDialog.open = true;
                "
              >
                <PlusIcon class="mr-2 size-5" />
                Nový záznam
              </BaseButton>
            </div>
          </div>

          <div class="relative px-4">
            <ol class="relative ml-4 space-y-10 border-s-2 border-slate-200">
              <template v-for="(entry, index) in timelineItems" :key="index">
                <ContactHistoryCard
                  v-if="entry.kind === 'history'"
                  :history="entry.data"
                  @edit-history="editHistoryItem(entry.data)"
                  @delete-item="deleteHistoryItem(entry.data)"
                />
                <ContactHistoryLastContactRow
                  v-else-if="entry.kind === 'last_contact'"
                  :history="entry.data"
                />
                <ContactBoardCardHistoryItem v-else :card="entry.data" />
              </template>
            </ol>
          </div>
        </LayoutContainer>

        <ContactHistoryDialog
          v-model:show="historyDialog.open"
          v-model:item="historyDialog.item"
          :phases="phases"
          @save-item="saveHistoryItem"
        />

        <ContactBoardCardCreateDialog
          v-model:show="showCreateBoardCardDialog"
          :contact-id="item.id"
          @created="loadItem"
        />
      </template>

      <template v-if="tabs.find((tab) => tab.current && tab.link === '#lide')">
        <LayoutContainer v-if="item.contacts?.data?.length">
          <div class="mb-8">
            <LayoutTitle>Přiřazené kontakty</LayoutTitle>
            <p class="text-sm text-slate-500">
              Osoby, které jsou s tímto kontaktem v přímém vztahu.
            </p>
          </div>

          <BaseTable
            :items="item.contacts"
            :columns="[
              { key: 'id', name: 'ID', type: 'text', width: 60 },
              { key: 'firstname', name: 'Jméno', type: 'text' },
              { key: 'lastname', name: 'Příjmení', type: 'text' },
              { key: 'phone', name: 'Telefon', type: 'text' },
              { key: 'email', name: 'E-mail', type: 'text' },
              { key: 'phase', name: 'Fáze', type: 'badge', colorKey: 'phase_color' },
              { key: 'source', name: 'Zdroj', type: 'badge', colorKey: 'source_color' },
            ]"
            :actions="[{ type: 'edit', path: '/kontakty', hash: '#proces' }]"
            :loading="loading"
            :error="error"
            singular="Kontakt"
            plural="Kontakty"
            slug="contacts"
          />
        </LayoutContainer>
      </template>
    </Form>
  </div>
</template>
