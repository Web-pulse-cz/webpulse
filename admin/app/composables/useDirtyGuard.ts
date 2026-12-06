import type { ComputedRef, InjectionKey, Ref } from 'vue';

export interface DirtyGuardContext {
  isDirty: ComputedRef<boolean>;
  canDiscard: boolean;
  discard: () => void;
}

/** LayoutHeader stránky si přes tento klíč zobrazí lištu „Máte neuložené změny“. */
export const DIRTY_GUARD_KEY: InjectionKey<DirtyGuardContext> = Symbol('dirtyGuard');

type DirtySource = Ref<unknown> | (() => unknown);

interface DirtyGuardOptions {
  message?: string;
}

/**
 * Hlídá neuložené změny ve formuláři.
 *
 * - `markClean()` uloží snapshot aktuálního stavu (volat po načtení a po úspěšném uložení).
 * - Dokud nebyl zavolán `markClean()`, formulář není nikdy „dirty“.
 * - Při odchodu z route s neuloženými změnami se zeptá na potvrzení,
 *   při zavření/obnovení okna zobrazí nativní dialog prohlížeče.
 */
export function useDirtyGuard(source: DirtySource, opts: DirtyGuardOptions = {}) {
  const message = opts.message ?? 'Máte neuložené změny. Opravdu odejít?';
  const getter = typeof source === 'function' ? source : () => source.value;

  const snapshot = ref<string | null>(null);

  function serialize(): string {
    try {
      return JSON.stringify(getter()) ?? '';
    } catch {
      return '';
    }
  }

  const isDirty = computed(() => snapshot.value !== null && serialize() !== snapshot.value);

  /**
   * Uloží snapshot okamžitě (aby následný router.push neprošel přes potvrzení)
   * a znovu po nextTick, aby se zahrnuly normalizace provedené child komponentami.
   */
  function markClean() {
    snapshot.value = serialize();
    nextTick(() => {
      snapshot.value = serialize();
    });
  }

  function reset() {
    snapshot.value = null;
  }

  /** Vrátí formulář do stavu posledního snapshotu (jen když je zdrojem ref). */
  const canDiscard = typeof source !== 'function';

  function discard() {
    if (!canDiscard || snapshot.value === null) return;
    (source as Ref<unknown>).value = JSON.parse(snapshot.value);
  }

  onBeforeRouteLeave(() => {
    if (isDirty.value && !window.confirm(message)) {
      return false;
    }
  });

  function onBeforeUnload(event: BeforeUnloadEvent) {
    if (!isDirty.value) return;
    event.preventDefault();
    event.returnValue = '';
  }

  onMounted(() => {
    window.addEventListener('beforeunload', onBeforeUnload);
  });

  onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
  });

  provide(DIRTY_GUARD_KEY, { isDirty, canDiscard, discard });

  return {
    isDirty,
    markClean,
    reset,
    discard,
    canDiscard,
  };
}
