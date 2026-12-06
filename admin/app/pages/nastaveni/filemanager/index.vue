<script setup lang="ts">
import { ref, inject } from 'vue';

import _ from 'lodash';
import { definePageMeta } from '#imports';

const { $toast } = useNuxtApp();
const pageTitle = ref('Filemanager');

const loading = ref(false);
const error = ref(false);

const breadcrumbs = ref([
  {
    name: pageTitle.value,
    link: '/nastaveni/filemanager',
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
    orderWay: 'asc' as string,
    entity_type: '' as string,
  },
  { searchString },
);

const items = ref([]);

async function loadItems() {
  error.value = false;
  loading.value = true;
  const client = useSanctumClient();

  await client<{ id: number }>('/api/admin/filemanager', {
    method: 'GET',
    query: tableQuery.value,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((response) => {
      if (response?.data && Array.isArray(response.data)) {
        response.data = response.data.map((row: any) => ({
          ...row,
          dimensions: row.width && row.height ? `${row.width} × ${row.height}` : '—',
        }));
      }
      items.value = response;
      tableQuery.value.page = response?.currentPage ?? tableQuery.value.page;
    })
    .catch(() => {
      error.value = true;
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se načíst filemanager. Zkuste to prosím později.',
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

  await client('/api/admin/filemanager/' + id, {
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
        detail: 'Nepodařilo se smazat záznam filemanageru.',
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
watch(
  () => tableQuery.value.entity_type,
  () => loadItems(),
);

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
      :actions="[{ type: 'add', text: 'Přidat formát' }]"
      slug="filemanagers"
    />
    <BaseTable
      searchable
      add-link="/nastaveni/filemanager/pridat"
      add-label="Přidat formát"
      :items="items"
      :columns="[
        { key: 'id', name: 'ID', type: 'text', width: 60, hidden: false, sortable: true },
        {
          key: 'entity_type',
          name: 'Typ entity',
          type: 'text',
          width: 120,
          hidden: false,
          sortable: true,
        },
        {
          key: 'format',
          name: 'Formát',
          type: 'text',
          width: 100,
          hidden: false,
          sortable: true,
        },
        {
          key: 'dimensions',
          name: 'Rozměry',
          type: 'text',
          width: 110,
          hidden: false,
          sortable: false,
        },
        {
          key: 'mode',
          name: 'Mód',
          type: 'text',
          width: 80,
          hidden: false,
          sortable: true,
        },
        {
          key: 'crop_position',
          name: 'Pozice ořezu',
          type: 'text',
          width: 110,
          hidden: false,
          sortable: false,
        },
        {
          key: 'path',
          name: 'Adresář',
          type: 'text',
          width: 120,
          hidden: true,
          sortable: false,
        },
        {
          key: 'position',
          name: 'Pořadí',
          type: 'text',
          width: 70,
          hidden: true,
          sortable: true,
        },
      ]"
      :actions="[{ type: 'edit' }, { type: 'delete' }]"
      :loading="loading"
      :error="error"
      singular="Formát"
      plural="Formáty"
      :query="tableQuery"
      slug="filemanagers"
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
