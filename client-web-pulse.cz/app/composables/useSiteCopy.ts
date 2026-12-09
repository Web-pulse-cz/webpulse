import { computed } from 'vue';
import { SITE_COPY } from '~/content/site';

/** Texty úvodní stránky v aktuálním jazyce (výchozí čeština). */
export function useSiteCopy() {
  const { locale } = useI18n();
  return computed(() => SITE_COPY[locale.value] ?? SITE_COPY.cs!);
}
