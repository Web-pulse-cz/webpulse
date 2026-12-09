<script setup lang="ts">
import { ref, provide, computed, watch, watchEffect, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import { Dialog, DialogPanel, TransitionChild, TransitionRoot } from '@headlessui/vue';
import {
  Bars3Icon,
  XMarkIcon,
  ChevronDoubleLeftIcon,
  ChevronDoubleRightIcon,
  ArrowTopRightOnSquareIcon,
} from '@heroicons/vue/24/outline';
import { MagnifyingGlassIcon } from '@heroicons/vue/24/solid';
import { menuSections } from '~/components/Layout/navigation';
import { applyMenuOrder, useMenuOrder } from '~/composables/useMenuOrder';
import { useActivityStore } from '~/../stores/activityStore';
import { useLanguageStore } from '~/../stores/languageStore';
import { useCountryStore } from '~/../stores/countryStore';
import { useCurrencyStore } from '~/../stores/currencyStore';
import { useTaxRateStore } from '~/../stores/taxRateStore';
import { useCashflowCategoryStore } from '~/../stores/cashflowCategoryStore';

const activityStore = useActivityStore();
const languageStore = useLanguageStore();
const countryStore = useCountryStore();
const currencyStore = useCurrencyStore();
const taxRateStore = useTaxRateStore();
const cashflowCategoryStore = useCashflowCategoryStore();

const route = useRoute();
const user = useSanctumUser();
const { logout, refreshIdentity } = useSanctumAuth();
const sidebarOpen = ref(false);

const sidebarCollapsed = ref(
  import.meta.client ? localStorage.getItem('sidebarCollapsed') === '1' : false,
);
const sidebarHovered = ref(false);
const isSidebarExpanded = computed(() => !sidebarCollapsed.value || sidebarHovered.value);

function toggleSidebarCollapsed() {
  sidebarCollapsed.value = !sidebarCollapsed.value;
  if (import.meta.client) {
    localStorage.setItem('sidebarCollapsed', sidebarCollapsed.value ? '1' : '0');
  }
}

const searchString = ref('');

// Drobečkovou navigaci nastavuje LayoutHeader aktuální stránky (zobrazuje se v horní liště).
const pageBreadcrumbs = useState<{ name: string; link: string; current?: boolean }[]>(
  'pageBreadcrumbs',
  () => [],
);
provide('searchString', searchString);

// Header search filters the current list page only — reset it when leaving the page.
watch(
  () => route.path,
  () => {
    searchString.value = '';
  },
);

const commandPaletteOpen = ref(false);
const isMac = ref(false);

const selectedSiteHash = ref(
  import.meta.client ? localStorage.getItem('selectedSiteHash') || '' : '',
);
provide('selectedSiteHash', selectedSiteHash);

const navigation = ref(menuSections);

const { load: loadMenuOrder } = useMenuOrder(selectedSiteHash);

async function reloadMenuOrder() {
  const rows = await loadMenuOrder();
  navigation.value = applyMenuOrder(menuSections, rows);
}

watch(selectedSiteHash, reloadMenuOrder, { immediate: true });

const quickAccess = ref([{ name: '', link: '/', target: null }]);

function isRouteActive(link: string | undefined | null, currentPath: string): boolean {
  if (!link) return false;
  if (link === '/') return currentPath === '/';

  return currentPath === link || currentPath.startsWith(link + '/');
}

watchEffect(() => {
  if (!route?.path) return;
  const currentPath = route.path;

  navigation.value.forEach((group) => {
    group.menu.forEach((item) => {
      let hasActiveSubmenu = false;

      if (item.submenu) {
        item.submenu.forEach((subItem) => {
          subItem.current = isRouteActive(subItem.link, currentPath);
          if (subItem.current) {
            hasActiveSubmenu = true;
          }
        });
      }

      item.current = hasActiveSubmenu || isRouteActive(item.link, currentPath);
    });
  });
});

const { canAccessModule, canAccessPath } = usePermissions(selectedSiteHash);

function isMenuItemVisible(item: any): boolean {
  return canAccessModule(item.slug, item.onlyUserId);
}

// Po přepnutí stránky (nebo načtení identity) může aktuální modul přestat být povolený.
watch([selectedSiteHash, () => user?.value], () => {
  if (!import.meta.client || !user?.value || !selectedSiteHash.value) return;
  if (!canAccessPath(route.path)) navigateTo('/');
});

// Podpoložky s vlastním slugem filtrujeme zvlášť; rodič bez viditelných podpoložek zmizí.
function filterMenuItem(item: any): any | null {
  if (!isMenuItemVisible(item)) return null;
  if (!item.submenu?.some((sub: any) => sub.slug)) return item;
  const submenu = item.submenu.filter((sub: any) => isMenuItemVisible(sub));
  return submenu.length ? { ...item, submenu } : null;
}

// Sections containing only items the user may see (permissions, site modules, onlyUserId).
const visibleNavigation = computed(() =>
  navigation.value
    .map((group) => ({ ...group, menu: group.menu.map(filterMenuItem).filter(Boolean) }))
    .filter((group) => group.menu.length > 0),
);

async function handleLogout() {
  try {
    await logout();
  } catch {
    // Token už API neuznává – identita je stejně pryč, jen přesměrujeme.
  }
  await navigateTo('/login');
}

// Periodické ověření identity. Dřív se volalo refreshIdentity() bez await a hned
// se kontroloval user – když byl user zrovna null (např. po 401 z jiného requestu),
// zavolal se logout(), který vyhodil "User is not authenticated" (token se nesmazal),
// a router.push('/login'). Rozběhnutý refreshIdentity pak usera vrátil zpět →
// uživatel stál na /login jako přihlášený a login() padal na "already authenticated".
// Interval se navíc nikdy nečistil, takže běžel dál i na login stránce.
let identityTimer: ReturnType<typeof setInterval> | undefined;

async function checkIdentity() {
  try {
    await refreshIdentity();
  } catch (error) {
    const status = (error as { response?: { status?: number } })?.response?.status;
    // Odhlásit jen při skutečně neplatném tokenu; síťové chyby / 5xx session nechají být.
    if (status === 401 || status === 419) {
      if (identityTimer) clearInterval(identityTimer);
      user.value = null;
      await navigateTo('/login');
    }
  }
}

function getQuickAccess() {
  if (user?.value?.quick_access) {
    quickAccess.value = user.value.quick_access;
  }
}

watchEffect(() => {
  getQuickAccess();
});

interface SiteOption {
  label: string;
  name: string;
  value: string;
  url?: string;
}

const sitesForSelect = computed<SiteOption[]>(() => {
  if (!user?.value?.sites) return [];
  return user.value.sites.map(
    (site: { name: string; hash: string; url?: string; is_secure?: boolean }) => ({
      label: site.name,
      name: site.name,
      value: site.hash,
      url: site.url ? `${site.is_secure ? 'https' : 'http'}://${site.url}` : '',
    }),
  );
});

function selectSite(hash: string) {
  selectedSiteHash.value = hash;
}

const selectedSiteUrl = computed(() => {
  const site = user?.value?.sites?.find((s: any) => s.hash === selectedSiteHash.value);
  if (!site?.url) return 'https://web-pulse.cz';
  return `${site.is_secure ? 'https' : 'http'}://${site.url}`;
});

watch(
  () => selectedSiteHash.value,
  (newValue) => {
    // SSR safe check
    if (import.meta.client && newValue) {
      localStorage.setItem('selectedSiteHash', newValue);
    }
    checkIdentity();
  },
);

// Auto-select first assigned site when user loads without a valid selection
// (first login, or stored hash belongs to a site the user is not assigned to)
watch(
  () => user?.value?.sites,
  (sites: any[] | undefined) => {
    if (!import.meta.client || !sites?.length) return;
    const isValid = sites.some((s: any) => s.hash === selectedSiteHash.value);
    if (!selectedSiteHash.value || !isValid) {
      selectedSiteHash.value = sites[0].hash;
    }
  },
  { immediate: true },
);

onMounted(() => {
  isMac.value = /Mac|iPhone|iPad/i.test(navigator.platform || navigator.userAgent);
  checkIdentity();
  getQuickAccess();

  // Číselníky modulů načítáme jen s přístupem k modulu (backend jinak vrátí 403).
  if (['activities', 'users_has_activities', 'contacts'].some((slug) => canAccessModule(slug))) {
    activityStore.fetchActivities();
  }
  languageStore.fetchLanguages();
  countryStore.fetchCountries();
  currencyStore.fetchCurrencies();
  taxRateStore.fetchTaxRates();
  if (canAccessModule('cashflows')) {
    cashflowCategoryStore.fetchCategories();
  }

  identityTimer = setInterval(checkIdentity, 60000);
});

onBeforeUnmount(() => {
  if (identityTimer) clearInterval(identityTimer);
});
</script>

<template>
  <div class="min-h-screen bg-background font-sans">
    <TransitionRoot as="template" :show="sidebarOpen">
      <Dialog class="relative z-50 lg:hidden" @close="sidebarOpen = false">
        <TransitionChild
          as="template"
          enter="transition-opacity ease-linear duration-300"
          enter-from="opacity-0"
          enter-to="opacity-100"
          leave="transition-opacity ease-linear duration-300"
          leave-from="opacity-100"
          leave-to="opacity-0"
        >
          <div class="fixed inset-0 bg-slate-900/40" />
        </TransitionChild>

        <div class="fixed inset-0 flex">
          <TransitionChild
            as="template"
            enter="transition ease-in-out duration-300 transform"
            enter-from="-translate-x-full"
            enter-to="translate-x-0"
            leave="transition ease-in-out duration-300 transform"
            leave-from="translate-x-0"
            leave-to="-translate-x-full"
          >
            <DialogPanel class="relative mr-16 flex w-full max-w-xs flex-1">
              <TransitionChild
                as="template"
                enter="ease-in-out duration-300"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="ease-in-out duration-300"
                leave-from="opacity-100"
                leave-to="opacity-0"
              >
                <div class="absolute left-full top-0 flex w-16 justify-center pt-5">
                  <button
                    type="button"
                    class="-m-2.5 rounded-full p-2.5 transition-colors hover:bg-white/10"
                    @click="sidebarOpen = false"
                  >
                    <span class="sr-only">Zavřít menu</span>
                    <XMarkIcon class="size-6 text-white" aria-hidden="true" />
                  </button>
                </div>
              </TransitionChild>

              <div
                class="flex grow flex-col gap-y-4 overflow-y-auto bg-white px-3 pb-6 pt-4 shadow-xl"
              >
                <LayoutSiteSwitcher
                  :sites="sitesForSelect"
                  :selected-hash="selectedSiteHash"
                  :site-url="selectedSiteUrl"
                  @select="selectSite"
                />
                <button
                  type="button"
                  class="flex h-9 w-full shrink-0 items-center gap-2 rounded-lg bg-slate-100 px-2.5 text-sm text-slate-500 transition-colors hover:bg-slate-200/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  @click="
                    sidebarOpen = false;
                    commandPaletteOpen = true;
                  "
                >
                  <MagnifyingGlassIcon class="size-4 shrink-0" aria-hidden="true" />
                  <span class="min-w-0 flex-1 truncate text-left">Hledat nebo přejít…</span>
                </button>
                <LayoutSidebarFavorites :items="quickAccess" @navigate="sidebarOpen = false" />
                <LayoutSidebarNav
                  :sections="visibleNavigation"
                  :show-filter="false"
                  id-prefix="sidebar-mobile"
                  @navigate="sidebarOpen = false"
                />
                <div class="shrink-0 border-t border-slate-200 pt-3">
                  <LayoutSidebarUser @logout="handleLogout" @navigate="sidebarOpen = false" />
                </div>
              </div>
            </DialogPanel>
          </TransitionChild>
        </div>
      </Dialog>
    </TransitionRoot>

    <div
      class="hidden lg:fixed lg:inset-y-0 lg:z-50 lg:flex lg:flex-col lg:transition-all lg:duration-200"
      :class="isSidebarExpanded ? 'lg:w-[17rem]' : 'lg:w-20'"
      @mouseenter="sidebarCollapsed && (sidebarHovered = true)"
      @mouseleave="sidebarHovered = false"
    >
      <div
        class="flex grow flex-col gap-y-4 overflow-y-auto border-r border-slate-200 bg-white pb-4 pt-4 transition-shadow duration-200 [scrollbar-color:theme(colors.slate.300)_transparent] [scrollbar-width:thin]"
        :class="[
          'px-3',
          sidebarCollapsed && sidebarHovered ? 'shadow-[8px_0_32px_-8px_rgba(16,24,40,0.18)]' : '',
        ]"
      >
        <LayoutSiteSwitcher
          :sites="sitesForSelect"
          :selected-hash="selectedSiteHash"
          :site-url="selectedSiteUrl"
          :collapsed="!isSidebarExpanded"
          @select="selectSite"
        />

        <button
          type="button"
          class="flex h-9 w-full shrink-0 items-center gap-2 rounded-lg bg-slate-100 text-sm text-slate-500 transition-colors hover:bg-slate-200/70 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
          :class="isSidebarExpanded ? 'px-2.5' : 'justify-center'"
          :title="
            isSidebarExpanded ? undefined : 'Hledat a přejít (' + (isMac ? '⌘' : 'Ctrl') + ' K)'
          "
          :aria-keyshortcuts="isMac ? 'Meta+K' : 'Control+K'"
          @click="commandPaletteOpen = true"
        >
          <MagnifyingGlassIcon class="size-4 shrink-0" aria-hidden="true" />
          <template v-if="isSidebarExpanded">
            <span class="min-w-0 flex-1 truncate text-left">Hledat nebo přejít…</span>
            <kbd
              class="shrink-0 rounded border border-slate-200 bg-white px-1.5 py-px font-sans text-[11px] font-normal leading-4 text-slate-500"
              >{{ isMac ? '⌘K' : 'Ctrl K' }}</kbd
            >
          </template>
          <span v-else class="sr-only">Hledat a přejít</span>
        </button>

        <LayoutSidebarFavorites v-if="isSidebarExpanded" :items="quickAccess" />

        <LayoutSidebarNav
          :sections="visibleNavigation"
          :collapsed="!isSidebarExpanded"
          :show-filter="false"
          id-prefix="sidebar-desktop"
        />

        <div class="shrink-0 space-y-1 border-t border-slate-200 pt-3">
          <LayoutSidebarUser :collapsed="!isSidebarExpanded" @logout="handleLogout" />
          <button
            type="button"
            class="group flex w-full items-center rounded-lg px-2.5 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            :class="isSidebarExpanded ? 'justify-start gap-x-3' : 'justify-center'"
            :title="sidebarCollapsed ? 'Rozbalit menu' : 'Sbalit menu'"
            :aria-pressed="sidebarCollapsed"
            @click="toggleSidebarCollapsed"
          >
            <ChevronDoubleRightIcon
              v-if="sidebarCollapsed"
              class="size-5 shrink-0 text-slate-500 transition-colors group-hover:text-slate-700"
              aria-hidden="true"
            />
            <ChevronDoubleLeftIcon
              v-else
              class="size-5 shrink-0 text-slate-500 transition-colors group-hover:text-slate-700"
              aria-hidden="true"
            />
            <span v-if="isSidebarExpanded">{{
              sidebarCollapsed ? 'Rozbalit menu' : 'Sbalit menu'
            }}</span>
            <span v-else class="sr-only">Rozbalit menu</span>
          </button>
        </div>
      </div>
    </div>

    <div
      class="flex min-h-screen flex-col transition-all duration-200"
      :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-[17rem]'"
    >
      <main class="flex-1 pb-12 pt-6">
        <div class="mx-auto w-full max-w-screen-2xl px-4 sm:px-6 lg:px-8">
          <slot />
          <!-- Lišta „Máte neuložené změny“ (LayoutHeader ji sem teleportuje) -->
          <div id="page-bottom-bar" class="no-print sticky bottom-4 z-30" />
        </div>
      </main>

      <!-- Horní lišta je v DOM až za obsahem (order-first ji vykreslí nahoře), aby při SSR
           už měla drobečkovou navigaci, kterou nastaví LayoutHeader stránky. -->
      <header
        class="no-print sticky top-0 z-40 order-first flex h-14 shrink-0 items-center gap-x-3 border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8"
      >
        <button
          type="button"
          class="-m-2 rounded-lg p-2 text-slate-700 hover:bg-slate-100 lg:hidden"
          @click="sidebarOpen = true"
        >
          <span class="sr-only">Otevřít menu</span>
          <Bars3Icon class="size-6" aria-hidden="true" />
        </button>

        <LayoutBreadcrumbs
          v-if="pageBreadcrumbs.length"
          :pages="pageBreadcrumbs"
          class="min-w-0 flex-1"
        />
        <span v-else class="flex-1" />

        <button
          type="button"
          class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
          @click="commandPaletteOpen = true"
        >
          <MagnifyingGlassIcon class="size-5" aria-hidden="true" />
          <span class="sr-only">Hledat nebo přejít</span>
        </button>
        <a
          :href="selectedSiteUrl"
          target="_blank"
          rel="noopener"
          class="hidden shrink-0 items-center gap-1.5 rounded-lg px-2 py-1.5 text-[13px] font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:flex"
        >
          Zobrazit web
          <ArrowTopRightOnSquareIcon class="size-4" aria-hidden="true" />
          <span class="sr-only">(otevře se v novém okně)</span>
        </a>
      </header>
    </div>

    <LayoutCommandPalette
      v-model:open="commandPaletteOpen"
      :sections="visibleNavigation"
      :quick-access="quickAccess"
      :sites="sitesForSelect"
      :selected-site-hash="selectedSiteHash"
      @select-site="selectSite"
    />

    <UiToastContainer />
  </div>
</template>
