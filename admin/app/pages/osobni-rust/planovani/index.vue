<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/vue';
import {
  CalendarDaysIcon,
  DocumentDuplicateIcon,
  EllipsisHorizontalIcon,
  FlagIcon,
  PencilSquareIcon,
  PlusIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';
import {
  daysBetween,
  formatPlanDate,
  formatPlanPeriod,
  isWholeMonth,
  parseIsoDate,
  planAutoName,
  pluralDays,
  toIsoDate,
  todayIso,
  type Plan,
  type PlanCheckpoint,
  type PlanPeriod,
  type PlanSummary,
} from '~/composables/usePlanning';

const { $toast } = useNuxtApp();

const API = '/api/admin/personal-growth/plan';
const pageLink = '/osobni-rust/planovani';
const pageTitle = 'Plánování';
const breadcrumbs = ref([
  { name: 'Osobní růst', link: '/osobni-rust/knihy', current: false },
  { name: pageTitle, link: pageLink, current: true },
]);

const plans = ref<PlanSummary[]>([]);
const item = ref<Plan | null>(null);
const loadingList = ref(true);
const loadingPlan = ref(false);
const saving = ref(false);

const { isDirty, markClean, reset: resetDirty } = useDirtyGuard(item);

const periodDialog = ref({
  show: false,
  mode: 'create' as 'create' | 'edit' | 'duplicate',
  initial: null as PlanPeriod | null,
  saving: false,
});

const deleteDialog = ref({
  show: false,
  loading: false,
  item: { id: null as number | null, name: '' },
});

// ---------------------------------------------------------------- API helpers

function client() {
  return useSanctumClient();
}

function errorMessage(error: any, fallback: string): string {
  const errors = error?.data?.errors;
  if (errors && typeof errors === 'object') {
    const first = Object.values(errors)[0];
    if (Array.isArray(first) && first[0]) return String(first[0]);
  }
  return error?.data?.message || fallback;
}

function toastError(detail: string) {
  $toast.show({ summary: 'Chyba', detail, severity: 'error' });
}

function toastSuccess(detail: string) {
  $toast.show({ summary: 'Hotovo', detail, severity: 'success' });
}

function summaryOf(plan: Plan): PlanSummary {
  return {
    id: plan.id,
    name: plan.name,
    date_from: plan.date_from,
    date_to: plan.date_to,
    is_selected: plan.is_selected,
  };
}

/** Nastaví plán jako aktuální a promítne ho do seznamu (název, období, výběr). */
function applyPlan(plan: Plan) {
  item.value = {
    ...plan,
    sections: (plan.sections ?? []).map((section) => ({
      ...section,
      notes: section.notes ?? '',
      tasks: section.tasks ?? [],
      checkpoints: section.checkpoints ?? [],
    })),
  };

  const summary = summaryOf(plan);
  const exists = plans.value.some((p) => p.id === plan.id);
  plans.value = (exists ? plans.value : [summary, ...plans.value])
    .map((p) =>
      p.id === plan.id ? summary : { ...p, is_selected: plan.is_selected ? false : p.is_selected },
    )
    .sort((a, b) => b.date_from.localeCompare(a.date_from) || b.id - a.id);

  markClean();
}

function confirmLeaveDirty(): boolean {
  return (
    !isDirty.value || window.confirm('V aktuálním plánu máte neuložené změny. Opravdu pokračovat?')
  );
}

// ---------------------------------------------------------------- načítání

async function loadPlans() {
  loadingList.value = true;
  try {
    plans.value = await client()<PlanSummary[]>(API, {
      method: 'GET',
      headers: { Accept: 'application/json' },
    });
  } catch {
    toastError('Nepodařilo se načíst plány.');
    plans.value = [];
  } finally {
    loadingList.value = false;
  }
}

async function loadPlan(id: number) {
  loadingPlan.value = true;
  try {
    const plan = await client()<Plan>(`${API}/${id}`, {
      method: 'GET',
      headers: { Accept: 'application/json' },
    });
    applyPlan(plan);
  } catch {
    toastError('Nepodařilo se načíst plán.');
  } finally {
    loadingPlan.value = false;
  }
}

/** Uloží výběr na server — plán zůstane vybraný i při příští návštěvě. */
async function selectPlan(id: number, force = false) {
  if (!force && !confirmLeaveDirty()) return;
  loadingPlan.value = true;
  try {
    const plan = await client()<Plan>(`${API}/${id}/select`, {
      method: 'POST',
      headers: { Accept: 'application/json' },
    });
    applyPlan(plan);
  } catch {
    toastError('Plán se nepodařilo vybrat.');
  } finally {
    loadingPlan.value = false;
  }
}

async function init() {
  await loadPlans();
  const selected = plans.value.find((plan) => plan.is_selected);
  if (selected) {
    await loadPlan(selected.id);
  } else if (plans.value[0]) {
    // Ještě nic vybráno (např. po smazání) → vezmeme nejnovější a výběr uložíme.
    await selectPlan(plans.value[0].id, true);
  } else {
    item.value = null;
    resetDirty();
  }
}

// ---------------------------------------------------------------- ukládání

async function saveItem() {
  if (!item.value || saving.value) return;
  saving.value = true;
  try {
    const plan = await client()<Plan>(`${API}/${item.value.id}`, {
      method: 'POST',
      body: {
        name: item.value.name,
        date_from: item.value.date_from,
        date_to: item.value.date_to,
        sections: item.value.sections.map((section) => ({
          category: section.category,
          notes: section.notes,
          tasks: section.tasks,
          checkpoints: section.checkpoints,
        })),
      },
      headers: { Accept: 'application/json' },
    });
    applyPlan(plan);
    toastSuccess('Plán byl uložen.');
  } catch (error) {
    toastError(errorMessage(error, 'Plán se nepodařilo uložit.'));
  } finally {
    saving.value = false;
  }
}

// ---------------------------------------------------------------- dialogy

/** Návrh navazujícího období: další měsíc, jinak stejně dlouhé období hned po skončení. */
function followingPeriod(plan: PlanSummary): PlanPeriod {
  const from = parseIsoDate(plan.date_from)!;
  const to = parseIsoDate(plan.date_to)!;
  let nextFrom: Date;
  let nextTo: Date;
  if (isWholeMonth(plan.date_from, plan.date_to)) {
    nextFrom = new Date(from.getFullYear(), from.getMonth() + 1, 1);
    nextTo = new Date(nextFrom.getFullYear(), nextFrom.getMonth() + 1, 0);
  } else {
    const length = daysBetween(plan.date_from, plan.date_to);
    nextFrom = new Date(to.getFullYear(), to.getMonth(), to.getDate() + 1);
    nextTo = new Date(nextFrom.getFullYear(), nextFrom.getMonth(), nextFrom.getDate() + length);
  }
  const date_from = toIsoDate(nextFrom);
  const date_to = toIsoDate(nextTo);
  return { name: planAutoName(date_from, date_to), date_from, date_to };
}

function openCreate() {
  if (!confirmLeaveDirty()) return;
  periodDialog.value = { show: true, mode: 'create', initial: null, saving: false };
}

function openEdit() {
  if (!item.value) return;
  periodDialog.value = {
    show: true,
    mode: 'edit',
    initial: {
      name: item.value.name,
      date_from: item.value.date_from,
      date_to: item.value.date_to,
    },
    saving: false,
  };
}

function openDuplicate() {
  if (!item.value || !confirmLeaveDirty()) return;
  periodDialog.value = {
    show: true,
    mode: 'duplicate',
    initial: followingPeriod(item.value),
    saving: false,
  };
}

async function submitPeriod(period: PlanPeriod) {
  const mode = periodDialog.value.mode;

  if (mode === 'edit') {
    if (!item.value) return;
    item.value.name = period.name;
    item.value.date_from = period.date_from;
    item.value.date_to = period.date_to;
    periodDialog.value.show = false;
    await saveItem();
    return;
  }

  periodDialog.value.saving = true;
  try {
    const url = mode === 'duplicate' && item.value ? `${API}/${item.value.id}/duplicate` : API;
    const plan = await client()<Plan>(url, {
      method: 'POST',
      body: period,
      headers: { Accept: 'application/json' },
    });
    applyPlan(plan);
    periodDialog.value.show = false;
    toastSuccess(mode === 'duplicate' ? 'Plán byl zduplikován.' : 'Plán byl vytvořen.');
  } catch (error) {
    toastError(
      errorMessage(
        error,
        mode === 'duplicate' ? 'Plán se nepodařilo zduplikovat.' : 'Plán se nepodařilo vytvořit.',
      ),
    );
  } finally {
    periodDialog.value.saving = false;
  }
}

function openDelete() {
  if (!item.value) return;
  deleteDialog.value = {
    show: true,
    loading: false,
    item: { id: item.value.id, name: item.value.name },
  };
}

async function deleteItem(id: number) {
  deleteDialog.value.loading = true;
  try {
    await client()(`${API}/${id}`, {
      method: 'DELETE',
      headers: { Accept: 'application/json' },
    });
    deleteDialog.value.show = false;
    toastSuccess('Plán byl smazán.');
    item.value = null;
    resetDirty();
    await init();
  } catch {
    toastError('Plán se nepodařilo smazat.');
  } finally {
    deleteDialog.value.loading = false;
  }
}

// ---------------------------------------------------------------- přehled

const today = todayIso();

const overview = computed(() => {
  const plan = item.value;
  if (!plan) return null;

  const total = daysBetween(plan.date_from, plan.date_to) + 1;
  let status: string;
  let elapsed: number;
  if (today < plan.date_from) {
    elapsed = 0;
    status = `Začíná za ${pluralDays(daysBetween(today, plan.date_from))}`;
  } else if (today > plan.date_to) {
    elapsed = total;
    status = 'Období skončilo';
  } else {
    elapsed = daysBetween(plan.date_from, today) + 1;
    const left = daysBetween(today, plan.date_to);
    status = left === 0 ? 'Poslední den' : `Zbývá ${pluralDays(left)}`;
  }

  const tasks = plan.sections.flatMap((s) => s.tasks);
  const checkpoints = plan.sections.flatMap((s) =>
    s.checkpoints.map((c) => ({ ...c, label: s.label })),
  );

  const next = checkpoints
    .filter((c) => !c.is_done && c.date >= today)
    .sort((a, b) => a.date.localeCompare(b.date))[0] as
    | (PlanCheckpoint & { label: string })
    | undefined;

  return {
    status,
    timePercent: total > 0 ? Math.round((elapsed / total) * 100) : 0,
    tasksDone: tasks.filter((t) => t.is_done).length,
    tasksTotal: tasks.length,
    checkpointsDone: checkpoints.filter((c) => c.is_done).length,
    checkpointsTotal: checkpoints.length,
    overdue: checkpoints.filter((c) => !c.is_done && c.date < today).length,
    next,
  };
});

const headerActions = computed(() => (item.value ? [{ type: 'save' }] : []));

useHead({ title: pageTitle });

onMounted(init);

definePageMeta({
  middleware: 'sanctum:auth',
});
</script>

<template>
  <div class="space-y-6 pb-20">
    <LayoutHeader
      :title="pageTitle"
      description="Rozplánujte si období po oblastech života a hlídejte si checkpointy."
      :breadcrumbs="breadcrumbs"
      :actions="headerActions"
      slug="plans"
      :saving="saving"
      @save="saveItem"
    />

    <!-- Výběr plánu + akce -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
      <PersonalGrowthPlanPicker
        :plans="plans"
        :selected-id="item?.id ?? null"
        :loading="loadingList || loadingPlan"
        @select="selectPlan"
      />

      <div class="flex items-center gap-2">
        <BaseButton variant="primary" size="lg" @click="openCreate">
          <PlusIcon class="mr-2 size-4" aria-hidden="true" />
          Nový plán
        </BaseButton>

        <Menu v-if="item" as="div" class="relative">
          <MenuButton
            aria-label="Další akce s plánem"
            class="bg-white inline-flex size-10 items-center justify-center rounded-lg ring-1 ring-inset ring-slate-300 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
          >
            <EllipsisHorizontalIcon class="size-5 text-slate-500" aria-hidden="true" />
          </MenuButton>
          <transition
            enter-active-class="transition duration-100 ease-out"
            enter-from-class="scale-95 opacity-0"
            enter-to-class="scale-100 opacity-100"
            leave-active-class="transition duration-75 ease-in"
            leave-from-class="scale-100 opacity-100"
            leave-to-class="scale-95 opacity-0"
          >
            <MenuItems
              class="bg-white absolute right-0 z-40 mt-2 w-56 origin-top-right overflow-hidden rounded-xl p-1.5 shadow-xl shadow-slate-200/50 ring-1 ring-slate-200 focus:outline-none sm:left-0 sm:right-auto sm:origin-top-left"
            >
              <MenuItem v-slot="{ active }">
                <button
                  type="button"
                  :class="[
                    active ? 'bg-slate-50 text-primary-600' : 'text-slate-700',
                    'flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium',
                  ]"
                  @click="openEdit"
                >
                  <PencilSquareIcon class="size-4 text-slate-400" aria-hidden="true" />
                  Upravit název a období
                </button>
              </MenuItem>
              <MenuItem v-slot="{ active }">
                <button
                  type="button"
                  :class="[
                    active ? 'bg-slate-50 text-primary-600' : 'text-slate-700',
                    'flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium',
                  ]"
                  @click="openDuplicate"
                >
                  <DocumentDuplicateIcon class="size-4 text-slate-400" aria-hidden="true" />
                  Duplikovat plán
                </button>
              </MenuItem>
              <MenuItem v-slot="{ active }">
                <button
                  type="button"
                  :class="[
                    active ? 'bg-red-50 text-red-700' : 'text-red-600',
                    'flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium',
                  ]"
                  @click="openDelete"
                >
                  <TrashIcon class="size-4" aria-hidden="true" />
                  Smazat plán
                </button>
              </MenuItem>
            </MenuItems>
          </transition>
        </Menu>
      </div>
    </div>

    <!-- Načítání -->
    <div
      v-if="(loadingList || loadingPlan) && !item"
      class="animate-pulse space-y-6"
      aria-busy="true"
    >
      <div class="bg-white h-28 rounded-xl ring-1 ring-slate-200" />
      <div class="bg-white h-80 rounded-xl ring-1 ring-slate-200" />
    </div>

    <!-- Prázdný stav -->
    <LayoutContainer v-else-if="!item" class="!mt-0">
      <div class="mx-auto flex max-w-md flex-col items-center py-10 text-center">
        <div class="bg-slate-900 text-white flex size-12 items-center justify-center rounded-xl">
          <CalendarDaysIcon class="size-6" aria-hidden="true" />
        </div>
        <h2 class="mt-4 font-display text-lg font-semibold text-slate-900">
          {{ plans.length ? 'Vyberte plán' : 'Zatím nemáte žádný plán' }}
        </h2>
        <p class="mt-1 text-sm text-slate-500">
          Plán pokrývá zvolené období a dělí se na rodinu a vztahy, finance, zdraví, osobní růst a
          růst byznysu. Ke každé oblasti si zapíšete záměr, úkoly a checkpointy.
        </p>
        <BaseButton class="mt-6" variant="primary" size="lg" @click="openCreate">
          <PlusIcon class="mr-2 size-4" aria-hidden="true" />
          Vytvořit první plán
        </BaseButton>
      </div>
    </LayoutContainer>

    <template v-else>
      <!-- Přehled plánu -->
      <LayoutContainer v-if="overview" class="!mt-0" :class="{ 'opacity-60': loadingPlan }">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
          <div class="min-w-0 flex-1">
            <h2 class="truncate font-display text-xl font-semibold text-slate-900">
              {{ item.name }}
            </h2>
            <p class="mt-0.5 text-sm text-slate-500">
              {{ formatPlanPeriod(item.date_from, item.date_to) }} · {{ overview.status }}
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
              <div
                class="h-full rounded-full bg-primary-500 transition-all"
                :style="{ width: `${overview.timePercent}%` }"
              />
            </div>
          </div>

          <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:w-auto lg:shrink-0">
            <div class="rounded-lg bg-slate-50 px-4 py-3">
              <dt class="label-caps text-slate-500">Úkoly</dt>
              <dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900">
                {{ overview.tasksDone }} / {{ overview.tasksTotal }}
              </dd>
            </div>
            <div class="rounded-lg bg-slate-50 px-4 py-3">
              <dt class="label-caps text-slate-500">Checkpointy</dt>
              <dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900">
                {{ overview.checkpointsDone }} / {{ overview.checkpointsTotal }}
                <span v-if="overview.overdue" class="text-red-600 ml-1 text-xs font-medium">
                  {{ overview.overdue }} po termínu
                </span>
              </dd>
            </div>
            <div class="col-span-2 rounded-lg bg-slate-50 px-4 py-3 sm:col-span-1 sm:max-w-56">
              <dt class="label-caps flex items-center gap-1 text-slate-500">
                <FlagIcon class="size-3.5" aria-hidden="true" />
                Nejbližší checkpoint
              </dt>
              <dd v-if="overview.next" class="mt-1 text-sm text-slate-900">
                <span class="font-semibold tabular-nums">
                  {{ formatPlanDate(overview.next.date, false) }}
                </span>
                · {{ overview.next.label }}
                <span class="mt-0.5 block truncate text-slate-500">{{ overview.next.title }}</span>
              </dd>
              <dd v-else class="mt-1 text-sm text-slate-400">Žádný nadcházející</dd>
            </div>
          </dl>
        </div>

        <nav
          class="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-5"
          aria-label="Oblasti plánu"
        >
          <a
            v-for="section in item.sections"
            :key="section.category"
            :href="`#plan-${section.category}`"
            class="bg-white rounded-full px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-200 transition hover:bg-slate-50 hover:text-slate-900"
          >
            {{ section.label }}
          </a>
        </nav>
      </LayoutContainer>

      <!-- Kategorie -->
      <div :class="{ 'pointer-events-none opacity-60': loadingPlan }">
        <PersonalGrowthPlanSection
          v-for="(section, index) in item.sections"
          :key="`${item.id}-${section.category}`"
          v-model="item.sections[index]"
          :date-from="item.date_from"
          :date-to="item.date_to"
        />
      </div>
    </template>

    <PersonalGrowthPlanPeriodDialog
      v-model:show="periodDialog.show"
      :mode="periodDialog.mode"
      :initial="periodDialog.initial"
      :saving="periodDialog.saving || saving"
      @submit="submitPeriod"
    />

    <BaseDialogDelete
      v-model:show="deleteDialog.show"
      v-model:item="deleteDialog.item"
      :loading="deleteDialog.loading"
      title="Smazat plán"
      :message="`Plán „${deleteDialog.item.name}“ se smaže celý — včetně poznámek, úkolů a checkpointů ve všech oblastech. Tuto akci nelze vrátit.`"
      @delete-item="deleteItem"
    />
  </div>
</template>
