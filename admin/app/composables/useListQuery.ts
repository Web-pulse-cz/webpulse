import type { Ref } from 'vue';
import type { LocationQuery, LocationQueryRaw } from 'vue-router';

interface ListQueryOptions {
  /** Injektovaný searchString z layoutu – při obnovení z URL se do něj propíše hledaný výraz. */
  searchString?: Ref<string | null | undefined>;
  /**
   * Pamatovat si stav v localStorage (per cesta). Při návratu na seznam bez query v URL
   * (odkaz z menu, breadcrumb, „Uložit a zpět“) se poslední filtry obnoví. Default true.
   */
  persist?: boolean;
}

const STORAGE_PREFIX = 'listQuery:';

function readStored(path: string): LocationQuery | null {
  try {
    const raw = localStorage.getItem(STORAGE_PREFIX + path);
    const parsed = raw ? JSON.parse(raw) : null;
    return parsed && typeof parsed === 'object' && Object.keys(parsed).length ? parsed : null;
  } catch {
    return null;
  }
}

function writeStored(path: string, query: LocationQueryRaw): void {
  try {
    if (Object.keys(query).length) {
      localStorage.setItem(STORAGE_PREFIX + path, JSON.stringify(query));
    } else {
      localStorage.removeItem(STORAGE_PREFIX + path);
    }
  } catch {
    // localStorage nedostupný (private mode, kvóta) – stav jen v URL
  }
}

function parseValue(raw: unknown, defaultValue: unknown): unknown {
  const value = Array.isArray(raw) ? raw[0] : raw;
  if (value === null || value === undefined) return defaultValue;
  const str = String(value);

  if (typeof defaultValue === 'number') {
    const num = Number(str);
    return Number.isFinite(num) ? num : defaultValue;
  }
  if (typeof defaultValue === 'boolean') {
    return str === 'true' || str === '1';
  }
  if (defaultValue !== null && typeof defaultValue === 'object') {
    try {
      const parsed = JSON.parse(str);
      return parsed && typeof parsed === 'object' ? parsed : defaultValue;
    } catch {
      return defaultValue;
    }
  }
  return str;
}

function serializeValue(value: unknown): string | null {
  if (value === null || value === undefined || value === '') return null;
  if (typeof value === 'object') {
    const json = JSON.stringify(value);
    return json === '{}' || json === '[]' ? null : json;
  }
  return String(value);
}

/**
 * Stav seznamu (stránkování, řazení, hledání, filtry) synchronizovaný s `route.query`.
 *
 * Při inicializaci se hodnoty obnoví z URL (čísla/boolean/objekty se parsují podle
 * typu výchozí hodnoty), každá změna se propíše do URL přes `router.replace`.
 * Do URL se zapisují jen hodnoty odlišné od výchozích.
 */
export function useListQuery<T extends Record<string, unknown>>(
  defaults: T,
  options: ListQueryOptions = {},
): Ref<T> {
  const route = useRoute();
  const router = useRouter();

  function fromRoute(query: LocationQuery): T {
    const result = JSON.parse(JSON.stringify(defaults)) as T;
    (Object.keys(defaults) as (keyof T)[]).forEach((key) => {
      if (query[key as string] !== undefined) {
        result[key] = parseValue(query[key as string], defaults[key]) as T[keyof T];
      }
    });
    return result;
  }

  const ownPath = route.path;
  const ownKeys = Object.keys(defaults);
  const persist = (options.persist ?? true) && import.meta.client;

  function ownQuery(value: T): LocationQueryRaw {
    const result: LocationQueryRaw = {};
    (ownKeys as (keyof T & string)[]).forEach((key) => {
      const serialized = serializeValue(value[key]);
      if (serialized !== null && serialized !== serializeValue(defaults[key])) {
        result[key] = serialized;
      }
    });
    return result;
  }

  // URL bez vlastních klíčů → obnovit poslední uložený stav
  const urlHasOwnKeys = ownKeys.some((key) => route.query[key] !== undefined);
  const stored = persist && !urlHasOwnKeys ? readStored(ownPath) : null;

  const listQuery = ref(fromRoute(stored ?? route.query)) as Ref<T>;

  if (stored) {
    router.replace({ query: { ...route.query, ...ownQuery(listQuery.value) }, hash: route.hash });
  }

  if (options.searchString && listQuery.value.search) {
    options.searchString.value = String(listQuery.value.search);
  }

  watch(
    listQuery,
    (value) => {
      // Stránka už mohla být opuštěna (např. doběhl request po navigaci jinam).
      if (router.currentRoute.value.path !== ownPath) return;

      const own = ownQuery(value);
      if (persist) writeStored(ownPath, own);

      const nextQuery: LocationQueryRaw = {
        ...Object.fromEntries(
          Object.entries(router.currentRoute.value.query).filter(([key]) => !ownKeys.includes(key)),
        ),
        ...own,
      };

      const current = router.currentRoute.value;
      if (JSON.stringify(nextQuery) === JSON.stringify(current.query)) return;

      router.replace({ query: nextQuery, hash: current.hash });
    },
    { deep: true },
  );

  return listQuery;
}
