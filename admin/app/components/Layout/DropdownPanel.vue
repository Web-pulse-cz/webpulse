<script setup lang="ts">
import { MenuItems } from '@headlessui/vue';

// Shared header dropdown panel (Headless UI <Menu> child): transition + styled <MenuItems>.
const props = withDefaults(
  defineProps<{
    /** Tailwind width class of the panel. */
    width?: string;
    /** Which edge the panel aligns to (header = right, sidebar = left). */
    align?: 'left' | 'right';
  }>(),
  { width: 'w-56', align: 'right' },
);
</script>

<template>
  <transition
    enter-active-class="transition ease-out duration-150"
    enter-from-class="transform opacity-0 scale-95 translate-y-1"
    enter-to-class="transform opacity-100 scale-100 translate-y-0"
    leave-active-class="transition ease-in duration-100"
    leave-from-class="transform opacity-100 scale-100 translate-y-0"
    leave-to-class="transform opacity-0 scale-95 translate-y-1"
  >
    <MenuItems
      class="absolute z-10 mt-2 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-slate-200 focus:outline-none"
      :class="[
        width,
        props.align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right',
      ]"
    >
      <slot />
    </MenuItems>
  </transition>
</template>
