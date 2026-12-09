import { findRouteRule } from '~/components/Layout/navigation';

export function usePermissions(siteHashOverride?: Ref<string>) {
  const user = useSanctumUser();
  // inject() jen bez overridu — usePermissions se volá i z route middleware (mimo setup).
  const selectedSiteHash = siteHashOverride ?? inject<Ref<string>>('selectedSiteHash', ref(''));

  function getUserGroup() {
    if (!user?.value) return null;
    return (user.value as any).user_group ?? null;
  }

  function isSuperAdmin(): boolean {
    const userGroup = getUserGroup();
    return userGroup?.id === 1;
  }

  function groupBelongsToSite(): boolean {
    if (isSuperAdmin()) return true;

    const userGroup = getUserGroup();
    if (!userGroup) return false;

    if (userGroup.sites && userGroup.sites.length > 0 && selectedSiteHash.value) {
      return userGroup.sites.some((site: any) => site.hash === selectedSiteHash.value);
    }

    // Legacy groups without sites — allow access
    return true;
  }

  function moduleBelongsToSite(slug: string): boolean {
    if (!user?.value?.sites?.length) return true;

    const currentSite = user.value.sites.find((site: any) => site.hash === selectedSiteHash.value);

    if (
      currentSite &&
      currentSite.settings &&
      currentSite.settings.enabled_modules &&
      currentSite.is_active
    ) {
      return currentSite.settings.enabled_modules.includes(slug);
    }

    return false;
  }

  function canView(slug: string): boolean {
    // Superadmin can view everything
    if (isSuperAdmin()) return true;

    if (!groupBelongsToSite()) return false;

    const userGroup = getUserGroup();
    if (!userGroup?.permissions) return false;

    const perm = userGroup.permissions.find((p: any) => p.slug === slug);

    return perm?.permissions?.view === true;
  }

  function canEdit(slug: string): boolean {
    // Superadmin can edit everything
    if (isSuperAdmin()) return true;

    if (!groupBelongsToSite()) return false;

    const userGroup = getUserGroup();
    if (!userGroup?.permissions) return false;

    const perm = userGroup.permissions.find((p: any) => p.slug === slug);

    return perm?.permissions?.edit === true;
  }

  function canDelete(slug: string): boolean {
    // Superadmin can delete everything
    if (isSuperAdmin()) return true;

    if (!groupBelongsToSite()) return false;

    const userGroup = getUserGroup();
    if (!userGroup?.permissions) return false;

    const perm = userGroup.permissions.find((p: any) => p.slug === slug);

    return perm?.permissions?.delete === true;
  }

  /**
   * Modul musí být povolený na vybrané stránce (enabled_modules) A ve skupině (view).
   * Stejná logika jako viditelnost položky v menu.
   */
  function canAccessModule(slug?: string, onlyUserId?: number): boolean {
    if (onlyUserId && (user.value as any)?.id !== onlyUserId) return false;
    if (!slug) return true;
    return moduleBelongsToSite(slug) && canView(slug);
  }

  /** URL bez odpovídající položky v menu (/, /profil…) je volně přístupná. */
  function canAccessPath(path: string): boolean {
    const rule = findRouteRule(path);
    if (!rule) return true;
    return canAccessModule(rule.slug, rule.onlyUserId);
  }

  return {
    getUserGroup,
    canAccessModule,
    canAccessPath,
    groupBelongsToSite,
    moduleBelongsToSite,
    canView,
    canEdit,
    canDelete,
  };
}
