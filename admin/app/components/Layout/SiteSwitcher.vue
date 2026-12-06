<script setup lang="ts">
import { computed } from 'vue';
import { Menu, MenuButton, MenuItem } from '@headlessui/vue';
import { ChevronUpDownIcon } from '@heroicons/vue/20/solid';
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline';

interface SiteOption {
  label: string;
  name: string;
  value: string;
}

// Výběr webu v horní části sidebaru – podle vybraného webu se mění celé menu.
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

const selectedName = computed(
  () => props.sites.find((s) => s.value === props.selectedHash)?.name || 'Web Pulse',
);

const initials = computed(() => {
  const words = String(selectedName.value)
    .replace(/^https?:\/\//, '')
    .split(/[\s.\-_]+/)
    .filter(Boolean);
  const [first = '?', second] = words;
  return (second ? `${first.charAt(0)}${second.charAt(0)}` : first.slice(0, 2)).toUpperCase();
});
</script>

<template>
  <Menu as="div" class="relative shrink-0">
    <MenuButton
      class="flex w-full items-center gap-3 rounded-lg text-left transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
      :class="collapsed ? 'justify-center p-1.5' : 'p-2 ring-1 ring-slate-200'"
      :title="collapsed ? selectedName : undefined"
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
    </MenuButton>

    <LayoutDropdownPanel width="w-64" align="left">
      <template v-if="sites.length > 1">
        <div class="label-caps px-3 py-2 text-slate-500">Vyberte web</div>
        <MenuItem v-for="site in sites" :key="site.value" v-slot="{ active }">
          <button
            type="button"
            :class="[
              selectedHash === site.value
                ? 'bg-primary-50 font-semibold text-primary-700'
                : active
                  ? 'bg-slate-100 text-slate-900'
                  : 'text-slate-700',
              'flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium',
            ]"
            :aria-current="selectedHash === site.value ? 'true' : undefined"
            @click="emit('select', site.value)"
          >
            <span
              :class="[
                selectedHash === site.value ? 'bg-primary-500' : 'bg-slate-300',
                'size-2 shrink-0 rounded-full',
              ]"
              aria-hidden="true"
            />
            <span class="truncate">{{ site.name }}</span>
          </button>
        </MenuItem>
        <div class="my-1 h-px bg-slate-200" aria-hidden="true" />
      </template>
      <MenuItem v-slot="{ active }">
        <a
          :href="siteUrl"
          target="_blank"
          rel="noopener"
          :class="[
            active ? 'bg-slate-100 text-slate-900' : 'text-slate-700',
            'flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium',
          ]"
        >
          Zobrazit web
          <ArrowTopRightOnSquareIcon class="size-4 text-slate-500" aria-hidden="true" />
          <span class="sr-only">(otevře se v novém okně)</span>
        </a>
      </MenuItem>
    </LayoutDropdownPanel>
  </Menu>
</template>
