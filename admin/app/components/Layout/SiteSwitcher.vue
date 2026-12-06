<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { ChevronUpDownIcon, CheckIcon } from '@heroicons/vue/20/solid';
import {
  ArrowTopRightOnSquareIcon,
  MagnifyingGlassIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';

interface SiteOption {
  label: string;
  name: string;
  value: string;
  url?: string;
}

// Výběr webu v horní části sidebaru – podle vybraného webu se mění celé menu.
// Weby se vybírají v modálním okně, aby se vešly i dlouhé názvy a adresy.
const props = withDefaults(
  defineProps<{
    sites: SiteOption[];
    selectedHash: string;
    siteUrl: string;
    /** Icon-only rail mode (desktop collapsed sidebar). */
    collapsed?: boolean;
  }>(),
  { collapsed: false },
);

const emit = defineEmits<{ select: [hash: string] }>();

const open = ref(false);
const query = ref('');
const searchInput = ref<HTMLInputElement | null>(null);
const listRef = ref<HTMLElement | null>(null);

const selectedName = computed(
  () => props.sites.find((s) => s.value === props.selectedHash)?.name || 'Web Pulse',
);

function initialsOf(name: string): string {
  const words = String(name)
    .replace(/^https?:\/\//, '')
    .split(/[\s.\-_]+/)
    .filter(Boolean);
  const [first = '?', second] = words;
  return (second ? `${first.charAt(0)}${second.charAt(0)}` : first.slice(0, 2)).toUpperCase();
}

const initials = computed(() => initialsOf(selectedName.value));

function normalize(value: string): string {
  return value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

const filteredSites = computed(() => {
  const q = normalize(query.value);
  if (!q) return props.sites;
  return props.sites.filter(
    (site) => normalize(site.name).includes(q) || normalize(site.url ?? '').includes(q),
  );
});

// Vyhledávání má smysl až od pár webů.
const showSearch = computed(() => props.sites.length > 5);

watch(open, async (isOpen) => {
  if (!isOpen) return;
  query.value = '';
  await nextTick();
  if (!showSearch.value) {
    listRef.value?.querySelector<HTMLElement>('[aria-current="true"], button')?.focus();
  }
});

function choose(hash: string) {
  if (hash !== props.selectedHash) emit('select', hash);
  open.value = false;
}

function chooseFirst() {
  const first = filteredSites.value[0];
  if (first) choose(first.value);
}

// Šipky nahoru/dolů mezi položkami seznamu (a z vyhledávání do seznamu).
function moveFocus(event: KeyboardEvent) {
  const items = Array.from(listRef.value?.querySelectorAll<HTMLElement>('button') ?? []);
  if (!items.length) return;
  const index = items.indexOf(document.activeElement as HTMLElement);
  event.preventDefault();
  if (event.key === 'ArrowDown') items[Math.min(index + 1, items.length - 1)]?.focus();
  else if (index <= 0) searchInput.value?.focus();
  else items[index - 1]?.focus();
}
</script>

<template>
  <div class="shrink-0">
    <button
      type="button"
      class="flex w-full items-center gap-3 rounded-lg text-left transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
      :class="collapsed ? 'justify-center p-1.5' : 'p-2 ring-1 ring-slate-200'"
      :title="collapsed ? selectedName : undefined"
      aria-haspopup="dialog"
      @click="open = true"
    >
      <span
        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-600 text-xs font-semibold text-white"
        aria-hidden="true"
        >{{ initials }}</span
      >
      <span v-if="!collapsed" class="flex min-w-0 flex-1 flex-col">
        <span class="truncate text-sm font-semibold text-slate-900">{{ selectedName }}</span>
        <span class="text-xs text-slate-500">
          {{ sites.length > 1 ? 'Přepnout web' : 'Váš web' }}
        </span>
      </span>
      <ChevronUpDownIcon
        v-if="!collapsed"
        class="size-4 shrink-0 text-slate-500"
        aria-hidden="true"
      />
      <span class="sr-only">Vybrat web, aktuálně {{ selectedName }}</span>
    </button>

    <TransitionRoot as="template" :show="open">
      <Dialog
        class="relative z-[60]"
        :initial-focus="showSearch ? searchInput : undefined"
        @close="open = false"
      >
        <TransitionChild
          as="template"
          enter="ease-out duration-200"
          enter-from="opacity-0"
          enter-to="opacity-100"
          leave="ease-in duration-150"
          leave-from="opacity-100"
          leave-to="opacity-0"
        >
          <div class="fixed inset-0 bg-slate-900/40" />
        </TransitionChild>

        <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
          <div class="flex min-h-full items-start justify-center p-4 pt-[10vh]">
            <TransitionChild
              as="template"
              enter="ease-out duration-200"
              enter-from="opacity-0 scale-95"
              enter-to="opacity-100 scale-100"
              leave="ease-in duration-150"
              leave-from="opacity-100 scale-100"
              leave-to="opacity-0 scale-95"
            >
              <DialogPanel
                class="flex max-h-[75vh] w-full max-w-lg flex-col overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-slate-200"
              >
                <div class="flex items-center justify-between gap-4 px-5 pb-3 pt-5">
                  <DialogTitle as="h2" class="font-display text-lg font-semibold text-slate-900">
                    Vyberte web
                  </DialogTitle>
                  <button
                    type="button"
                    class="-m-1.5 rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                    @click="open = false"
                  >
                    <XMarkIcon class="size-5" aria-hidden="true" />
                    <span class="sr-only">Zavřít</span>
                  </button>
                </div>

                <div v-if="showSearch" class="px-5 pb-3">
                  <div class="relative">
                    <label for="site-switcher-search" class="sr-only">Hledat web</label>
                    <MagnifyingGlassIcon
                      class="pointer-events-none absolute inset-y-0 left-3 h-full w-4 text-slate-500"
                      aria-hidden="true"
                    />
                    <input
                      id="site-switcher-search"
                      ref="searchInput"
                      v-model="query"
                      type="search"
                      autocomplete="off"
                      placeholder="Hledat podle názvu nebo adresy…"
                      class="block h-10 w-full rounded-lg border-0 bg-white pl-9 pr-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-300 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-primary-500"
                      @keydown.enter.prevent="chooseFirst"
                      @keydown.down="moveFocus"
                    />
                  </div>
                </div>

                <ul
                  ref="listRef"
                  role="list"
                  class="min-h-0 flex-1 overflow-y-auto border-t border-slate-200 p-2"
                  @keydown.up="moveFocus"
                  @keydown.down="moveFocus"
                >
                  <li v-for="site in filteredSites" :key="site.value">
                    <button
                      type="button"
                      :aria-current="site.value === selectedHash ? 'true' : undefined"
                      :class="[
                        site.value === selectedHash
                          ? 'bg-primary-50'
                          : 'hover:bg-slate-50 focus:bg-slate-50',
                        'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-500',
                      ]"
                      @click="choose(site.value)"
                    >
                      <span
                        :class="[
                          site.value === selectedHash
                            ? 'bg-primary-600 text-white'
                            : 'bg-slate-100 text-slate-700',
                          'flex size-9 shrink-0 items-center justify-center rounded-lg text-xs font-semibold',
                        ]"
                        aria-hidden="true"
                        >{{ initialsOf(site.name) }}</span
                      >
                      <span class="flex min-w-0 flex-1 flex-col">
                        <span
                          :class="[
                            site.value === selectedHash ? 'text-primary-700' : 'text-slate-900',
                            'break-words text-sm font-medium',
                          ]"
                          >{{ site.name }}</span
                        >
                        <span v-if="site.url" class="break-all text-[13px] text-slate-500">{{
                          site.url.replace(/^https?:\/\//, '')
                        }}</span>
                      </span>
                      <CheckIcon
                        v-if="site.value === selectedHash"
                        class="size-5 shrink-0 text-primary-600"
                        aria-hidden="true"
                      />
                      <span v-if="site.value === selectedHash" class="sr-only">(vybráno)</span>
                    </button>
                  </li>
                  <li
                    v-if="!filteredSites.length"
                    class="px-3 py-6 text-center text-sm text-slate-500"
                  >
                    Žádný web neodpovídá hledání.
                  </li>
                </ul>

                <div
                  class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-3"
                >
                  <span class="text-[13px] text-slate-500">
                    {{ sites.length }}
                    {{ sites.length === 1 ? 'web' : sites.length < 5 ? 'weby' : 'webů' }}
                  </span>
                  <a
                    :href="siteUrl"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-[13px] font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                  >
                    Zobrazit vybraný web
                    <ArrowTopRightOnSquareIcon class="size-4" aria-hidden="true" />
                    <span class="sr-only">(otevře se v novém okně)</span>
                  </a>
                </div>
              </DialogPanel>
            </TransitionChild>
          </div>
        </div>
      </Dialog>
    </TransitionRoot>
  </div>
</template>
