<script setup lang="ts">
import { ref, inject } from 'vue';

import _ from 'lodash';
import { definePageMeta } from '#imports';

const { $toast } = useNuxtApp();
const pageTitle = ref('Pracovní pozice');

const loading = ref(false);
const error = ref(false);

const breadcrumbs = ref([
  {
    name: pageTitle.value,
    link: '/obsah/pracovni-pozice',
    current: true,
  },
]);

const searchString = ref(inject('searchString', ''));
const selectedSiteHash = ref(inject('selectedSiteHash', ''));

const tableQuery = useListQuery(
  {
    search: null as string | null,
    paginate: 25 as number,
    page: 1 as number,
    orderBy: 'id' as string,
    orderWay: 'desc' as string,
  },
  { searchString },
);

const items = ref([]);

async function loadItems() {
  error.value = false;
  loading.value = true;
  const client = useSanctumClient();

  await client<{ id: number }>('/api/admin/career', {
    method: 'GET',
    query: tableQuery.value,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((response) => {
      items.value = response;
      tableQuery.value.page = response.page;
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst pracovní pozice. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
    });
}

async function deleteItem(id: number) {
  loading.value = true;
  const client = useSanctumClient();

  await client<{ id: number }>('/api/admin/career/' + id, {
    method: 'DELETE',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then(() => {
      $toast.show({ summary: 'Smazáno', severity: 'success' });
    })
    .catch(() => {
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se smazat položku pracovní pozice.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
      loadItems();
    });
}

function updateSort(column: string) {
  if (tableQuery.value.orderBy === column) {
    tableQuery.value.orderWay = tableQuery.value.orderWay === 'asc' ? 'desc' : 'asc';
  } else {
    tableQuery.value.orderBy = column;
    tableQuery.value.orderWay = 'asc';
  }
  loadItems();
}
function updatePage(page: number) {
  tableQuery.value.page = page;
  loadItems();
}
function updatePerPage(perPage: number) {
  tableQuery.value.paginate = perPage;
  tableQuery.value.page = 1;
  loadItems();
}

const debouncedLoadItems = _.debounce(loadItems, 400);
watch(searchString, () => {
  if ((tableQuery.value.search ?? '') === (searchString.value ?? '')) return;
  tableQuery.value.search = searchString.value;
  tableQuery.value.page = 1;
  debouncedLoadItems();
});

watch(selectedSiteHash, () => loadItems());

useHead({
  title: pageTitle,
});

onMounted(() => {
  loadItems();
});
definePageMeta({
  middleware: 'sanctum:auth',
});
</script>

<template>
  <div>
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'add', text: 'Přidat pracovní pozici' }]"
      slug="careers"
    />
    <BaseTable
      searchable
      add-link="/obsah/pracovni-pozice/pridat"
      add-label="Přidat pracovní pozici"
      :items="items"
      :columns="[
        {
          key: 'id',
          name: 'ID',
          type: 'text',
          width: 80,
          hidden: false,
          sortable: true,
        },
        {
          key: 'name',
          name: 'Název',
          type: 'text',
          width: 80,
          hidden: false,
          sortable: false,
        },
        {
          key: 'code',
          name: 'Kód',
          type: 'text',
          width: 80,
          hidden: false,
          sortable: false,
        },
        {
          key: 'position',
          name: 'Pořadí ve výpisu',
          type: 'number',
          width: 80,
          hidden: true,
          sortable: true,
        },
        {
          key: 'active',
          name: 'Aktivní',
          type: 'status',
          width: 80,
          hidden: true,
          sortable: true,
        },
        {
          key: 'application_count',
          name: 'Počet žadatelů',
          type: 'number',
          width: 80,
          hidden: true,
          sortable: true,
        },
      ]"
      :enums="{
        type: {
          'full-time': 'Plný úvazek',
          'part-time': 'Zkrácený úvazek',
          internship: 'Stáž',
          freelance: 'Freelance',
          volunteer: 'Dobrovolník',
          all: 'Všechny',
        },
      }"
      :actions="[{ type: 'edit' }, { type: 'delete' }]"
      :loading="loading"
      :error="error"
      singular="Pracovní pozici"
      plural="Pracovní pozice"
      :query="tableQuery"
      slug="careers"
      :filtered="!!tableQuery.search"
      @delete-item="deleteItem"
      @retry="loadItems"
      @clear-filters="searchString = ''"
      @update-sort="updateSort"
      @update-page="updatePage"
      @update-per-page="updatePerPage"
    />
  </div>
</template>
