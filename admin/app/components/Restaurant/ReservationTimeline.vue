<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Časová osa dne: řádek = stůl, bloky = rezervace a blokace.
// Kliknutím do volného místa se založí rezervace na ten stůl a čas.
const props = defineProps<{ day: any }>();
const emit = defineEmits<{
  open: [reservation: any];
  create: [payload: { table_id: number; time: string }];
}>();

const PX_PER_MIN = 1.6;
const ROW = 60;

const now = ref(new Date());
let timer: ReturnType<typeof setInterval> | null = null;
onMounted(() => {
  timer = setInterval(() => (now.value = new Date()), 60_000);
});
onBeforeUnmount(() => {
  if (timer) clearInterval(timer);
});

const visible = computed(() =>
  (props.day?.reservations || []).filter((r: any) => !['cancelled', 'no_show'].includes(r.status)),
);

function endOf(r: any): number {
  const from = timeToMinutes(r.time_from) ?? 0;
  const to = timeToMinutes(r.time_to);
  return to && to > from ? to : from + (props.day?.default_duration_minutes || 120);
}

const range = computed(() => {
  let start = timeToMinutes(props.day?.open) ?? 11 * 60;
  let end = timeToMinutes(props.day?.close) ?? 22 * 60;
  for (const r of visible.value) {
    start = Math.min(start, timeToMinutes(r.time_from) ?? start);
    end = Math.max(end, endOf(r));
  }
  start = Math.floor(start / 60) * 60;
  end = Math.min(24 * 60, Math.ceil(end / 60) * 60);
  return { start, end };
});

const hours = computed(() => {
  const list: number[] = [];
  for (let m = range.value.start; m < range.value.end; m += 60) list.push(m);
  return list;
});

const width = computed(() => (range.value.end - range.value.start) * PX_PER_MIN);

function x(minutes: number) {
  return (minutes - range.value.start) * PX_PER_MIN;
}

function itemsFor(tableId: number) {
  return visible.value
    .filter((r: any) => r.table_id === tableId || (r.extra_table_ids || []).includes(tableId))
    .map((r: any) => {
      const from = timeToMinutes(r.time_from) ?? 0;
      return {
        r,
        joined: r.table_id !== tableId,
        style: {
          left: `${x(from)}px`,
          width: `${Math.max(36, (endOf(r) - from) * PX_PER_MIN - 4)}px`,
        },
      };
    });
}

function blocksFor(tableId: number) {
  return (props.day?.blocks || [])
    .filter((b: any) => b.table_id === null || b.table_id === tableId)
    .map((b: any) => {
      const from = b.time_from ? timeToMinutes(b.time_from)! : range.value.start;
      const to = b.time_to ? timeToMinutes(b.time_to)! : range.value.end;
      return {
        b,
        style: {
          left: `${x(Math.max(from, range.value.start))}px`,
          width: `${Math.max(0, (Math.min(to, range.value.end) - Math.max(from, range.value.start)) * PX_PER_MIN)}px`,
        },
      };
    });
}

const nowX = computed(() => {
  if (!props.day?.is_today) return null;
  const m = now.value.getHours() * 60 + now.value.getMinutes();
  if (m < range.value.start || m > range.value.end) return null;
  return x(m);
});

function onRowClick(event: MouseEvent, tableId: number) {
  const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
  const minutes = range.value.start + (event.clientX - rect.left) / PX_PER_MIN;
  const rounded = Math.floor(minutes / 15) * 15;
  emit('create', { table_id: tableId, time: minutesToTime(rounded) });
}
</script>

<template>
  <div class="bg-white overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200">
    <div v-if="!day?.tables?.length" class="p-8 text-center text-sm text-slate-500">
      Zatím nemáte založené žádné stoly.
      <NuxtLink to="/restaurace/stoly/pridat" class="font-medium text-primary-600"
        >Přidat stůl</NuxtLink
      >
    </div>
    <div v-else class="flex">
      <!-- Stoly -->
      <div class="w-36 shrink-0 border-r border-slate-200">
        <div class="h-9 border-b border-slate-200" />
        <div
          v-for="table in day.tables"
          :key="table.id"
          class="flex flex-col justify-center border-b border-slate-100 px-3 last:border-b-0"
          :style="{ height: ROW + 'px' }"
        >
          <span class="text-sm font-semibold text-slate-900">Stůl {{ table.number }}</span>
          <span class="truncate text-xs text-slate-500">
            {{ table.seats }} míst<template v-if="table.location"> · {{ table.location }}</template>
          </span>
        </div>
      </div>

      <!-- Osa -->
      <div class="min-w-0 flex-1 overflow-x-auto">
        <div class="relative" :style="{ width: width + 'px' }">
          <div class="flex h-9 border-b border-slate-200">
            <div
              v-for="h in hours"
              :key="h"
              class="shrink-0 border-l border-slate-100 pl-1.5 pt-2 text-xs font-medium text-slate-500"
              :style="{ width: 60 * PX_PER_MIN + 'px' }"
            >
              {{ minutesToTime(h) }}
            </div>
          </div>

          <div
            v-for="table in day.tables"
            :key="table.id"
            class="relative cursor-copy border-b border-slate-100 last:border-b-0 hover:bg-slate-50/60"
            :style="{ height: ROW + 'px' }"
            :title="'Klikněte pro novou rezervaci na stůl ' + table.number"
            @click="onRowClick($event, table.id)"
          >
            <div
              v-for="h in hours"
              :key="h"
              class="absolute inset-y-0 border-l border-slate-100"
              :style="{ left: x(h) + 'px' }"
              aria-hidden="true"
            />
            <div
              v-for="(block, i) in blocksFor(table.id)"
              :key="'b' + i"
              class="absolute inset-y-1.5 overflow-hidden rounded-md border border-dashed border-slate-300 bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600"
              :style="block.style"
              :title="block.b.reason || 'Blokováno'"
              @click.stop
            >
              {{ block.b.reason || 'Blokováno' }}
            </div>
            <button
              v-for="item in itemsFor(table.id)"
              :key="item.r.id"
              type="button"
              class="absolute inset-y-1.5 flex flex-col justify-center overflow-hidden rounded-md px-2 text-left ring-1 ring-inset transition-shadow hover:shadow-md"
              :class="(RESERVATION_STATUS as any)[item.r.status]?.block"
              :style="item.style"
              @click.stop="emit('open', item.r)"
            >
              <span class="truncate text-xs font-semibold">
                {{ item.r.time_from }} · {{ item.r.guest_full_name }}
              </span>
              <span class="truncate text-[11px] opacity-80">
                {{ item.r.guests_count }} os.<template v-if="item.joined">
                  · spojeno se stolem {{ item.r.table_number }}</template
                ><template v-else-if="item.r.extra_table_numbers?.length">
                  · + stůl {{ item.r.extra_table_numbers.join(', ') }}</template
                ><template v-if="item.r.note"> · {{ item.r.note }}</template>
              </span>
            </button>
          </div>

          <div
            v-if="nowX !== null"
            class="pointer-events-none absolute bottom-0 top-9 w-0.5 bg-red-500"
            :style="{ left: nowX + 'px' }"
            aria-hidden="true"
          />
        </div>
      </div>
    </div>
  </div>
</template>
