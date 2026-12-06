<script setup lang="ts">
import { computed } from 'vue';
import { ArrowRightStartOnRectangleIcon } from '@heroicons/vue/24/outline';

// Přihlášený uživatel ve spodní části sidebaru: profil a odhlášení.
withDefaults(defineProps<{ collapsed?: boolean }>(), { collapsed: false });
const emit = defineEmits<{ logout: []; navigate: [] }>();

const user = useSanctumUser<{ firstname?: string; lastname?: string }>();

const fullName = computed(() =>
  [user.value?.firstname, user.value?.lastname].filter(Boolean).join(' '),
);
const initials = computed(
  () =>
    `${user.value?.firstname?.charAt(0) ?? ''}${user.value?.lastname?.charAt(0) ?? ''}`.toUpperCase() ||
    'U',
);
</script>

<template>
  <div class="flex flex-col gap-2" :class="collapsed ? 'items-center' : ''">
    <LayoutThemeSwitch :collapsed="collapsed" />
    <div class="flex w-full items-center gap-3" :class="collapsed ? 'flex-col gap-1' : ''">
      <NuxtLink
        to="/profil"
        class="flex min-w-0 flex-1 items-center gap-3 rounded-lg p-1.5 transition-colors hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
        :class="collapsed ? 'justify-center' : ''"
        :title="collapsed ? fullName : undefined"
        @click="emit('navigate')"
      >
        <span
          class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700"
          aria-hidden="true"
          >{{ initials }}</span
        >
        <span v-if="!collapsed" class="flex min-w-0 flex-col">
          <span class="truncate text-sm font-medium text-slate-900">{{ fullName }}</span>
          <span class="text-xs text-slate-500">Profil a nastavení</span>
        </span>
        <span v-else class="sr-only">Profil: {{ fullName }}</span>
      </NuxtLink>
      <button
        type="button"
        class="flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
        title="Odhlásit se"
        @click="emit('logout')"
      >
        <ArrowRightStartOnRectangleIcon class="size-5" aria-hidden="true" />
        <span class="sr-only">Odhlásit se</span>
      </button>
    </div>
  </div>
</template>
