/**
 * Přímý vstup přes URL do modulu, který uživatel nemá povolený
 * na vybrané stránce (enabled_modules) A ve skupině (view) → přesměrování na úvod.
 *
 * Vybraná stránka žije v localStorage, proto se kontrola dělá jen na klientovi
 * (při hydrataci se middleware spouští znovu). Backend musí práva vynucovat zvlášť.
 */
export default defineNuxtRouteMiddleware((to) => {
  if (import.meta.server) return;

  const user = useSanctumUser<any>();
  // Nepřihlášený → řeší sanctum:auth.
  if (!user.value) return;

  const sites: any[] = user.value.sites ?? [];
  let siteHash = localStorage.getItem('selectedSiteHash') || '';
  // Stejný fallback jako layout: neplatná/prázdná volba → první přiřazená stránka.
  if (sites.length && !sites.some((s) => s.hash === siteHash)) {
    siteHash = sites[0].hash;
  }

  const { canAccessPath } = usePermissions(ref(siteHash));
  if (!canAccessPath(to.path)) {
    return navigateTo('/');
  }
});
