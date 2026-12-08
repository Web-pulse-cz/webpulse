import { inject, ref } from 'vue';

// Volání API restauračních rezervací s hlavičkou vybraného webu.
export function useReservationApi() {
  const selectedSiteHash = ref(inject('selectedSiteHash', ''));
  const client = useSanctumClient();

  function request<T = any>(
    path: string,
    options: {
      method?: 'GET' | 'POST' | 'DELETE';
      query?: Record<string, any>;
      body?: unknown;
    } = {},
  ): Promise<T> {
    return client(`/api/admin/food/reservation${path}`, {
      method: options.method ?? 'GET',
      query: options.query,
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Site-Hash': selectedSiteHash.value,
      },
    }) as Promise<T>;
  }

  function tables(): Promise<any[]> {
    return client('/api/admin/food/table', {
      method: 'GET',
      query: { paginate: 200, page: 1, orderBy: 'position', orderWay: 'asc' },
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Site-Hash': selectedSiteHash.value,
      },
    }).then((r: any) => r?.data || r || []);
  }

  return { request, tables, selectedSiteHash };
}
