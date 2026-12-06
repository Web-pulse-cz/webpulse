<script setup lang="ts">
import { ref, watch, type PropType } from 'vue';
import Draggable from 'vuedraggable';
import { TrashIcon, PlusIcon, ArrowPathIcon } from '@heroicons/vue/24/outline';
import useImageFormatMessage from '~/composables/useImageFormatMessage';

const { $toast } = useNuxtApp();
const manualUploaded = ref(false);

const props = defineProps({
  fileType: { type: String, default: 'image', required: false },
  viewType: { type: String, default: 'single', required: false },
  label: { type: String, default: 'Nahrát soubory', required: false },
  format: { type: String, default: 'service', required: true },
  type: { type: String, default: 'icon', required: false },
  multiple: { type: Boolean, default: false },
  modelValue: {
    type: [String, Array] as PropType<string | string[]>,
    default: '',
    required: false,
  },
  allowRemoteUrl: { type: Boolean, default: false, required: false },
});

const emit = defineEmits(['update-files', 'remove-file']);
const isUploadDialogVisible = ref(false);

const imageFormatMessage = useImageFormatMessage(
  props.fileType,
  props.multiple,
  props.type,
  props.format,
);

// Inicializace souborů z v-model
const files = ref<{ file: File | null; name: string; preview?: string }[]>([]);

watch(
  () => props.modelValue,
  () => {
    const value = props.modelValue;
    const names = Array.isArray(value) ? value.filter(Boolean) : value ? [value] : [];

    if (!names.length) {
      files.value = [];
      return;
    }

    files.value = names.map((name) => ({
      file: null,
      name,
      preview: `/content/images/${props.type}/${props.format}/${name}`,
    }));
  },
  { immediate: true },
);

const acceptTypes = 'image/*,application/pdf,application/msword';

function handleFileChange(event: Event) {
  const input = event.target as HTMLInputElement;
  if (!input.files) return;

  const filesArray = Array.from(input.files);
  if (props.multiple) {
    for (const file of filesArray) {
      if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
          const preview = e.target?.result as string;
          files.value.push({ file, name: file.name, preview });
        };
        reader.readAsDataURL(file);
      } else {
        files.value.push({ file, name: file.name });
      }
    }
  } else {
    const file = filesArray[0];
    if (file) {
      if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
          const preview = e.target?.result as string;
          files.value = [{ file, name: file.name, preview }];
        };
        reader.readAsDataURL(file);
      } else {
        files.value = [{ file, name: file.name }];
      }
    }
  }
  manualUploaded.value = true;
}

function removeFile(index: number) {
  files.value.splice(index, 1);
  emit(
    'remove-file',
    files.value.map((f) => f.name),
  );
}

/**
 * Dialog already mutated `files` via v-model, so we just need to keep the
 * parent's modelValue in sync. Only fire when the user removed an
 * already-uploaded item (file === null) — staged uploads aren't in modelValue
 * yet, so removing them is a local-only concern.
 */
function onDialogRemove(payload: {
  index: number;
  removed?: { file: File | null };
  remaining: { file: File | null; name: string }[];
}) {
  const wasUploaded = !!payload.removed && payload.removed.file === null;
  if (!wasUploaded) return;

  const remainingNames = payload.remaining.filter((f) => f.file === null).map((f) => f.name);
  emit('remove-file', remainingNames);
}

/**
 * Nahrání souborů z inputu na server
 */
async function uploadFiles() {
  const formData = new FormData();
  files.value.forEach(({ file }) => {
    if (file) formData.append('images[]', file);
  });

  const client = useSanctumClient();
  formData.append('securityKey', 'your_security_key_here');
  formData.append('type', props.type);

  try {
    const response = await client('/api/filemanager/upload/images', {
      method: 'POST',
      body: formData,
    });
    const result = await response;
    emit('update-files', result);

    $toast.show({
      summary: 'Hotovo',
      detail: props.multiple ? 'Soubory byly úspěšně nahrány.' : 'Soubor byl úspěšně nahrán.',
      severity: 'success',
    });

    // po úspěchu vyčisti lokální frontu
    files.value = [];
    manualUploaded.value = false;
  } catch (error) {
    console.error(error);
    $toast.show({
      summary: 'Chyba',
      detail: props.multiple
        ? 'Nepodařilo se nahrát jeden nebo více souborů. Zkus to později.'
        : 'Nepodařilo se nahrát soubor. Zkus to později.',
      severity: 'error',
    });
  }
  isUploadDialogVisible.value = false;
}

/**
 * Nahrání z URL na server
 * Počítá se s endpointem, který soubor stáhne a uloží na serveru
 * Odpověď pak předáme rodiči skrze 'update-files'
 */
const remoteUrl = ref('');
const remoteLoading = ref(false);

const REMOTE_UPLOAD_ENDPOINT = '/api/filemanager/upload/images';

function isValidUrl(url: string) {
  try {
    const u = new URL(url);
    return !!u.protocol && !!u.host;
  } catch {
    return false;
  }
}

async function uploadFromRemoteUrl() {
  if (!remoteUrl.value || !isValidUrl(remoteUrl.value)) {
    $toast.show({
      summary: 'Chyba',
      detail: 'Zadej platnou URL.',
      severity: 'error',
    });
    return;
  }

  remoteLoading.value = true;

  try {
    const client = useSanctumClient();

    const payload = {
      url: remoteUrl.value,
      type: props.type,
      fileType: props.fileType,
      multiple: props.multiple,
      securityKey: 'your_security_key_here',
    };

    const response = await client(REMOTE_UPLOAD_ENDPOINT, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(payload),
    });

    // očekáváme stejnou nebo podobnou strukturu, jako vrací upload obrázků
    const result = await response;

    // Notifikace a emit na rodiče
    $toast.show({
      summary: 'Hotovo',
      detail: 'Soubor byl úspěšně nahrán ze vzdálené adresy.',
      severity: 'success',
    });

    emit('update-files', result);

    // volitelně přidáme vizuální položku do seznamu pro náhled
    // pokud server vrací např. result.filename nebo result.path
    // níže jsou dvě nejčastější varianty, nech si tu, která odpovídá tvému API

    // varianta A: server vrátí jeden soubor
    if (!props.multiple && (result?.filename || result?.path)) {
      const displayName = result.filename || result.path.split('/').pop();
      const displayPreview =
        result.preview ||
        result.path ||
        (result.filename
          ? `/content/images/${props.type}/${props.format}/${result.filename}`
          : undefined);

      files.value = [
        {
          file: null,
          name: displayName || 'remote-file',
          preview: props.fileType === 'image' ? displayPreview : undefined,
        },
      ];
    }

    // varianta B: server vrátí pole souborů
    if (props.multiple && Array.isArray(result)) {
      files.value = result.map((item: any) => {
        const displayName = item.filename || item.path?.split('/').pop() || 'remote-file';
        const displayPreview =
          item.preview ||
          item.path ||
          (item.filename
            ? `/content/images/${props.type}/${props.format}/${item.filename}`
            : undefined);
        return {
          file: null,
          name: displayName,
          preview: props.fileType === 'image' ? displayPreview : undefined,
        };
      });
    }

    // vyčisti URL input
    remoteUrl.value = '';
  } catch (err) {
    console.error(err);
    $toast.show({
      summary: 'Chyba',
      detail: 'Nepodařilo se nahrát soubor z URL. Zkus to znovu nebo ověř, že URL je dostupná.',
      severity: 'error',
    });
  } finally {
    remoteLoading.value = false;
    isUploadDialogVisible.value = false;
  }
}
</script>

<template>
  <div class="col-span-full w-full">
    <div
      :class="[
        multiple ? 'grid-cols-2 sm:grid-cols-3 md:grid-cols-4' : 'grid-cols-1',
        'grid w-full gap-4 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 transition-colors hover:bg-slate-100/50',
      ]"
    >
      <div
        v-if="multiple || files.length === 0"
        :class="[
          !multiple ? 'col-span-full py-12' : 'col-span-1 aspect-square',
          'order-last flex cursor-pointer flex-col items-center justify-center gap-y-3 rounded-xl border-2 border-dashed border-slate-200 bg-white/60 shadow-sm transition-all hover:border-primary-300 hover:bg-primary-50',
        ]"
        @click="isUploadDialogVisible = true"
      >
        <div
          class="flex size-10 items-center justify-center rounded-full bg-primary-100 text-primary-600 transition-transform hover:scale-105 md:size-12"
        >
          <PlusIcon class="h-5 w-5 md:h-6 md:w-6" />
        </div>
        <p class="px-2 text-center text-sm font-medium text-slate-600">
          {{ files.length === 0 ? `Nahrát ${multiple ? 'obrázky' : 'obrázek'}` : 'Přidat další' }}
        </p>
      </div>

      <draggable
        v-model="files"
        item-key="name"
        style="display: contents"
        class="cursor-grab active:cursor-grabbing"
      >
        <template #item="{ element, index }">
          <div
            :class="[
              !multiple ? 'col-span-1 max-w-sm' : 'col-span-1',
              'group relative aspect-square w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-all hover:shadow-md',
            ]"
          >
            <div
              class="absolute left-2 top-2 z-10 flex gap-x-2 opacity-100 transition-opacity duration-200 md:opacity-0 md:group-hover:opacity-100"
            >
              <button
                type="button"
                class="flex h-7 w-7 items-center justify-center rounded-full bg-red-500 text-white shadow-sm ring-1 ring-red-600 transition-colors hover:bg-red-600"
                title="Smazat"
                @click="removeFile(index)"
              >
                <TrashIcon class="h-3.5 w-3.5" />
              </button>
              <button
                type="button"
                class="flex h-7 w-7 items-center justify-center rounded-full bg-amber-500 text-white shadow-sm ring-1 ring-amber-600 transition-colors hover:bg-amber-600"
                title="Nahradit"
                @click="isUploadDialogVisible = true"
              >
                <ArrowPathIcon class="h-3.5 w-3.5" />
              </button>
            </div>

            <img
              v-if="element.preview"
              :src="element.preview"
              alt="náhled"
              class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />

            <div
              v-else
              class="flex h-full w-full items-center justify-center bg-slate-100 p-4 text-center text-xs font-medium text-slate-500"
            >
              <span class="truncate">{{ element.name }}</span>
            </div>
          </div>
        </template>
      </draggable>
    </div>

    <BaseFormUploadDialog
      v-model:show="isUploadDialogVisible"
      v-model:remote-url="remoteUrl"
      v-model:files="files"
      v-model:manual-uploaded="manualUploaded"
      :message="imageFormatMessage"
      :multiple="multiple"
      :accept-types="acceptTypes"
      :allow-remote-url="true"
      :remote-loading="remoteLoading"
      @upload-remote-url="uploadFromRemoteUrl"
      @handle-file-change="handleFileChange"
      @upload-files="uploadFiles"
      @remove-staged="onDialogRemove"
    />
  </div>
</template>
