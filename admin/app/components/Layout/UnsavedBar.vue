<script setup lang="ts">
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
      class="no-print sticky bottom-4 z-30 mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 shadow-lg ring-1 ring-slate-200"
      role="status"
    >
      <span class="flex items-center gap-2 text-sm font-medium text-slate-700">
        <span class="size-2 rounded-full bg-amber-500" aria-hidden="true" />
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
