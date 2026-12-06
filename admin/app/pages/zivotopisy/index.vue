<script setup lang="ts">
import { ref, inject } from 'vue';

import _ from 'lodash';
import { definePageMeta } from '#imports';

const { $toast } = useNuxtApp();
const pageTitle = ref('Životopisy');

const user = useSanctumUser();

const loading = ref(false);
const error = ref(false);

const breadcrumbs = ref([
  {
    name: pageTitle.value,
    link: '/zivotopisy',
    current: false,
  },
]);

const searchString = ref(inject('searchString', ''));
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

  await client<{ id: number }>('/api/admin/biography', {
    method: 'GET',
    query: tableQuery.value,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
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
        detail: 'Nepodařilo se načíst životopisy. Zkuste to prosím později.',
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

  await client<{ id: number }>('/api/admin/biography/' + id, {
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
        detail: 'Nepodařilo se smazat položku životopisu.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
      loadItems();
    });
}

async function downloadFile(id: number) {
  loading.value = true;
  const client = useSanctumClient();

  try {
    const res = await client.raw(`/api/admin/biography/download/${id}`, {
      method: 'GET',
      credentials: 'include',
      responseType: 'blob', // klíčové pro binární data s ofetch
    });

    if (!res.ok) {
      throw new Error(`Chyba při stahování souboru (${res.status})`);
    }

    const blob: Blob = res._data as Blob;

    // název souboru z Content-Disposition
    const dispo = res.headers.get('content-disposition') || '';
    let filename = 'zivotopis_' + user.value.lastname;

    // filename*="UTF-8''nazev.pdf"
    let match = dispo.match(/filename\*=(?:UTF-8'')?([^;]+)/i);
    if (match && match[1]) {
      filename = decodeURIComponent(match[1].replace(/["']/g, '').trim());
    } else {
      // fallback: filename="nazev.pdf"
      match = dispo.match(/filename=([^;]+)/i);
      if (match && match[1]) {
        filename = match[1].replace(/["']/g, '').trim();
      }
    }

    // doplnění přípony, pokud chybí
    if (!/\.[a-z0-9]{2,8}$/i.test(filename)) {
      const ext = blob.type?.split('/')[1];
      filename += ext ? `.${ext}` : '.bin';
    }

    // stažení
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  } catch (error) {
    console.error('Download selhal:', error);
  } finally {
    loading.value = false;
  }
}

async function replicateItem(id: number) {
  loading.value = true;
  const client = useSanctumClient();

  await client<{ id: number }>('/api/admin/biography/replicate/' + id, {
    method: 'POST',
    query: tableQuery.value,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
  })
    .then(() => {
      loadItems();
    })
    .catch(() => {
      $toast.show({
        summary: 'Chyba',
        detail: 'Nepodařilo se zduplikovat životopis. Zkuste to prosím později.',
        severity: 'error',
      });
    })
    .finally(() => {
      loading.value = false;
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
      :actions="[{ type: 'add', text: 'Přidat životopis' }]"
      slug="biographies"
    />
    <BaseTable
      searchable
      add-link="/zivotopisy/pridat"
      add-label="Přidat životopis"
      :items="items"
      :columns="[
        { key: 'id', name: 'ID', type: 'text', width: 80, hidden: false, sortable: true },
        { key: 'name', name: 'Název', type: 'text', width: 80, hidden: false, sortable: true },
        {
          key: 'job_title',
          name: 'Pozice',
          type: 'text',
          width: 80,
          hidden: false,
          sortable: true,
        },
        {
          key: 'updated_at',
          name: 'Poslední úprava',
          type: 'date',
          width: 80,
          hidden: true,
          sortable: true,
        },
      ]"
      :actions="[{ type: 'download' }, { type: 'replicate' }, { type: 'edit' }, { type: 'delete' }]"
      :loading="loading"
      :error="error"
      singular="Životopis"
      :plural="pageTitle"
      :query="tableQuery"
      slug="biographies"
      :filtered="!!tableQuery.search"
      @delete-item="deleteItem"
      @retry="loadItems"
      @clear-filters="searchString = ''"
      @update-sort="updateSort"
      @update-page="updatePage"
      @update-per-page="updatePerPage"
      @download="downloadFile($event)"
      @replicate="replicateItem($event)"
    />
  </div>
</template>
