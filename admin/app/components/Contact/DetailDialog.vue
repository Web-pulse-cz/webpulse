<script setup lang="ts">
import { Dialog, DialogPanel, TransitionChild, TransitionRoot } from '@headlessui/vue';

/**
 * Celý detail kontaktu (stejný jako /kontakty/[id]) v dialogu – rychlá úprava z tabulky.
 */
const show = defineModel('show', {
  type: Boolean,
  default: false,
});

const props = withDefaults(
  defineProps<{
    contactId: number | string | null;
    initialTab?: string;
  }>(),
  {
    initialTab: '#proces',
  },
);

const emit = defineEmits<{
  saved: [];
}>();

const detailRef = ref<{ isDirty: boolean } | null>(null);

function requestClose() {
  if (detailRef.value?.isDirty && !window.confirm('Máte neuložené změny. Opravdu zavřít?')) {
    return;
  }
  show.value = false;
}
</script>

<template>
  <TransitionRoot as="template" :show="show">
    <Dialog class="relative z-50" @close="requestClose">
      <TransitionChild
        as="template"
        enter="ease-out duration-300"
        enter-from="opacity-0"
        enter-to="opacity-100"
        leave="ease-in duration-200"
        leave-from="opacity-100"
        leave-to="opacity-0"
      >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" />
      </TransitionChild>

      <div class="fixed inset-0 z-10 w-screen">
        <div class="flex h-full items-end justify-center p-2 sm:items-center sm:p-6">
          <TransitionChild
            as="template"
            enter="ease-out duration-300"
            enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            enter-to="opacity-100 translate-y-0 sm:scale-100"
            leave="ease-in duration-200"
            leave-from="opacity-100 translate-y-0 sm:scale-100"
            leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          >
            <DialogPanel
              class="relative flex max-h-full w-full max-w-7xl flex-col overflow-hidden rounded-xl bg-background text-left shadow-2xl"
            >
              <div class="overflow-y-auto p-4 sm:p-6">
                <ContactDetail
                  v-if="props.contactId"
                  :key="String(props.contactId)"
                  ref="detailRef"
                  :contact-id="props.contactId"
                  :initial-tab="props.initialTab"
                  embedded
                  @saved="emit('saved')"
                  @close="show = false"
                />
              </div>
            </DialogPanel>
          </TransitionChild>
        </div>
      </div>
    </Dialog>
  </TransitionRoot>
</template>
