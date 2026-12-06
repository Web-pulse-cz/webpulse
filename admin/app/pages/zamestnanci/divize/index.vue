<script setup lang="ts">
import { ref, inject } from 'vue';
import _ from 'lodash';
import { definePageMeta } from '#imports';

const { $toast } = useNuxtApp();
const selectedSiteHash = ref(inject('selectedSiteHash', ''));
const pageTitle = ref('Divize');
const loading = ref(false);
const error = ref(false);

const breadcrumbs = ref([
  { name: 'Zaměstnanci', link: '/zamestnanci', current: false },
  { name: pageTitle.value, link: '/zamestnanci/divize', current: true },
]);

const searchString = ref(inject('searchString', ''));
const tableQuery = useListQuery(
  {
    search: null as string | null,
    paginate: 25,
    page: 1,
    orderBy: 'position',
    orderWay: 'asc',
  },
  { searchString },
);
const items = ref([]);

async function loadItems() {
  error.value = false;
  loading.value = true;
  const client = useSanctumClient();
  await client('/api/admin/employee/division', {
    method: 'GET',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  })
    .then((r) => {
      items.value = { data: r };
    })
    .catch(() => {
      error.value = true;
    })
    .finally(() => {
      loading.value = false;
    });
}

async function deleteItem(id: number) {
  const client = useSanctumClient();
  await client('/api/admin/employee/division/' + id, {
    method: 'DELETE',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-Site-Hash': selectedSiteHash.value,
    },
  }).then(() => {
    $toast.show({ summary: 'Smazáno', severity: 'success' });
    loadItems();
  });
}

function updateSort(column: string) {
  if (tableQuery.value.orderBy === column)
    tableQuery.value.orderWay = tableQuery.value.orderWay === 'asc' ? 'desc' : 'asc';
  else {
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

watch(selectedSiteHash, () => loadItems());
useHead({
  title: pageTitle,
});
onMounted(() => {
  loadItems();
});
definePageMeta({ middleware: 'sanctum:auth' });
</script>

<template>
  <div>
    <LayoutHeader
      :title="pageTitle"
      :breadcrumbs="breadcrumbs"
      :actions="[{ type: 'add', text: 'Přidat divizi' }]"
      slug="employees"
    />
    <BaseTable
      searchable
      add-link="/zamestnanci/divize/pridat"
      add-label="Přidat divizi"
      :items="items"
      :columns="[
        { key: 'id', name: 'ID', type: 'text', width: 60, hidden: false, sortable: true },
        { key: 'name', name: 'Název', type: 'text', width: 200, hidden: false, sortable: true },
        {
          key: 'head_employee_name',
          name: 'Vedoucí',
          type: 'text',
          width: 150,
          hidden: false,
          sortable: false,
        },
        { key: 'phone', name: 'Telefon', type: 'text', width: 120, hidden: true, sortable: false },
        { key: 'email', name: 'E-mail', type: 'text', width: 150, hidden: true, sortable: false },
        {
          key: 'employees_count',
          name: 'Zaměstnanců',
          type: 'number',
          width: 80,
          hidden: false,
          sortable: false,
          decimals: 0,
        },
      ]"
      :actions="[{ type: 'edit' }, { type: 'delete' }]"
      :loading="loading"
      :error="error"
      singular="Divize"
      plural="Divize"
      :query="tableQuery"
      slug="employees"
      @delete-item="deleteItem"
      @retry="loadItems"
      @update-sort="updateSort"
      @update-page="updatePage"
      @update-per-page="updatePerPage"
    />
  </div>
</template>
