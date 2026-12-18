<script setup lang="ts">
import { computed, type Component } from 'vue';
import {
  BanknotesIcon,
  BriefcaseIcon,
  ClipboardDocumentCheckIcon,
  FlagIcon,
  HeartIcon,
  PencilSquareIcon,
  SparklesIcon,
  UsersIcon,
} from '@heroicons/vue/24/outline';
import type { PlanSection } from '~/composables/usePlanning';

// Jedna kategorie plánu: volný text, odškrtávací úkoly a časová osa checkpointů.
const section = defineModel<PlanSection>({ required: true });

defineProps<{
  dateFrom: string;
  dateTo: string;
}>();

const CATEGORY_META: Record<string, { icon: Component; accent: string; placeholder: string }> = {
  family: {
    icon: UsersIcon,
    accent: 'bg-rose-500',
    placeholder: 'Na čem chci ve vztazích a s rodinou zapracovat, co spolu zažijeme…',
  },
  finance: {
    icon: BanknotesIcon,
    accent: 'bg-emerald-600',
    placeholder: 'Finanční cíle, rozpočet, spoření, investice…',
  },
  health: {
    icon: HeartIcon,
    accent: 'bg-sky-500',
    placeholder: 'Pohyb, spánek, strava, prevence…',
  },
  personal_growth: {
    icon: SparklesIcon,
    accent: 'bg-violet-500',
    placeholder: 'Co se chci naučit, jaké knihy přečíst, jaké návyky vybudovat…',
  },
  business: {
    icon: BriefcaseIcon,
    accent: 'bg-amber-500',
    placeholder: 'Obchodní cíle, klienti, produkt, marketing…',
  },
};

const meta = computed(
  () =>
    CATEGORY_META[section.value.category] ?? {
      icon: FlagIcon,
      accent: 'bg-slate-900',
      placeholder: 'Co chci v tomto období dokázat…',
    },
);

const progress = computed(() => {
  const items = [...section.value.tasks, ...section.value.checkpoints];
  const done = items.filter((item) => item.is_done).length;
  return { done, total: items.length };
});
</script>

<template>
  <LayoutContainer :id="`plan-${section.category}`" class="scroll-mt-24">
    <div class="mb-6 flex items-center gap-3 border-b border-slate-100 pb-5">
      <div :class="[meta.accent, 'text-white flex size-9 items-center justify-center rounded-lg']">
        <component :is="meta.icon" class="size-5" aria-hidden="true" />
      </div>
      <LayoutTitle class="!mb-0 flex-1">{{ section.label }}</LayoutTitle>
      <span v-if="progress.total" class="text-xs font-medium tabular-nums text-slate-500">
        {{ progress.done }} / {{ progress.total }} hotovo
      </span>
    </div>

    <PersonalGrowthPlanRoadmap
      class="mb-8"
      :checkpoints="section.checkpoints"
      :date-from="dateFrom"
      :date-to="dateTo"
      :id-prefix="`plan-${section.category}`"
    />

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-2">
      <div class="space-y-6">
        <div>
          <div class="mb-2 flex items-center gap-2">
            <PencilSquareIcon class="size-4 text-slate-400" aria-hidden="true" />
            <span class="label-caps text-slate-500">Záměr a poznámky</span>
          </div>
          <textarea
            v-model="section.notes"
            rows="4"
            :placeholder="meta.placeholder"
            :aria-label="`${section.label} — záměr a poznámky`"
            class="block min-h-28 w-full resize-y rounded-xl border-0 px-4 py-3 text-sm leading-relaxed text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 [field-sizing:content] placeholder:text-slate-400 hover:ring-slate-400 focus:ring-2 focus:ring-inset focus:ring-primary-500"
          />
        </div>

        <div>
          <div class="mb-2 flex items-center gap-2">
            <ClipboardDocumentCheckIcon class="size-4 text-slate-400" aria-hidden="true" />
            <span class="label-caps text-slate-500">Úkoly</span>
          </div>
          <PersonalGrowthTaskList v-model="section.tasks" placeholder="Přidat úkol…" />
        </div>
      </div>

      <div>
        <div class="mb-2 flex items-center gap-2">
          <FlagIcon class="size-4 text-slate-400" aria-hidden="true" />
          <span class="label-caps text-slate-500">Checkpointy</span>
        </div>
        <PersonalGrowthPlanTimeline
          v-model="section.checkpoints"
          :date-from="dateFrom"
          :date-to="dateTo"
          :id-prefix="`plan-${section.category}`"
        />
      </div>
    </div>
  </LayoutContainer>
</template>
