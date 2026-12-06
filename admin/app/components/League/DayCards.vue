<script setup lang="ts">
const selected = defineModel<string>({ required: true });

defineProps<{
  days: { date: string; total: number }[];
  scoringType: string;
}>();

const { formatScore, dayLabel } = useLeague();
</script>

<template>
  <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
    <button
      v-for="day in days"
      :key="day.date"
      type="button"
      class="flex flex-col items-center rounded-xl px-2 py-3 text-center ring-1 transition"
      :class="
        selected === day.date
          ? 'bg-primary-600 text-white shadow-md ring-primary-600'
          : 'bg-white text-slate-700 ring-slate-200 hover:bg-primary-50 hover:ring-primary-200'
      "
      @click="selected = day.date"
    >
      <span
        class="text-[11px] font-semibold tracking-wide"
        :class="selected === day.date ? 'text-primary-100' : 'text-slate-400'"
      >
        {{ dayLabel(day.date).isToday ? 'Dnes' : dayLabel(day.date).weekday }}
      </span>
      <span class="text-2xl font-bold leading-tight">{{ dayLabel(day.date).day }}</span>
      <span
        class="text-[11px]"
        :class="selected === day.date ? 'text-primary-100' : 'text-slate-400'"
      >
        {{ dayLabel(day.date).month }}
      </span>
      <span
        class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium tabular-nums text-slate-700"
        ><span
          :class="[
            BADGE_DOT_BASE,
            badgeDot(
              selected === day.date
                ? 'bg-white/20 text-white'
                : day.total > 0
                  ? 'bg-emerald-50 text-emerald-700'
                  : day.total < 0
                    ? 'bg-red-50 text-red-700'
                    : 'bg-slate-100 text-slate-400',
            ),
          ]"
          aria-hidden="true"
        />
        {{ day.total !== 0 ? formatScore(day.total, scoringType) : '—' }}
      </span>
    </button>
  </div>
</template>
