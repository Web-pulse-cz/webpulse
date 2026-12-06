<script setup lang="ts">
import { ExclamationTriangleIcon } from '@heroicons/vue/20/solid';

// Lišta u spodního okraje okna, dokud má formulář neuložené změny.
withDefaults(
  defineProps<{
    show: boolean;
    saving?: boolean;
    /** Skrýt „Zahodit“, když stránka neumí vrátit původní stav. */
    canDiscard?: boolean;
  }>(),
  { saving: false, canDiscard: true },
);

const emit = defineEmits<{ save: []; discard: [] }>();
</script>

<template>
  <Transition
    enter-active-class="transition duration-150 ease-out"
    enter-from-class="translate-y-2 opacity-0"
    enter-to-class="translate-y-0 opacity-100"
    leave-active-class="transition duration-100 ease-in"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0"
  >
    <div
      v-if="show"
      class="mx-auto mt-6 flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 py-2.5 pl-4 pr-2.5 shadow-lg ring-1 ring-amber-300"
      role="status"
    >
      <span class="flex items-center gap-2.5 text-sm font-medium text-amber-900">
        <ExclamationTriangleIcon class="size-5 shrink-0 text-amber-600" aria-hidden="true" />
        Máte neuložené změny
      </span>
      <div class="flex items-center gap-2">
        <BaseButton
          v-if="canDiscard"
          variant="secondary"
          :disabled="saving"
          @click="emit('discard')"
        >
          Zahodit
        </BaseButton>
        <BaseButton :loading="saving" @click="emit('save')">Uložit změny</BaseButton>
      </div>
    </div>
  </Transition>
</template>
