import type { PersonalGrowthTask } from '~/components/PersonalGrowth/TaskList.vue';

export interface PlanCheckpoint {
  id: number | null;
  date: string; // YYYY-MM-DD
  title: string;
  is_done: boolean;
  done_at?: string | null;
}

export interface PlanSection {
  id: number | null;
  category: string;
  label: string;
  notes: string;
  tasks: PersonalGrowthTask[];
  checkpoints: PlanCheckpoint[];
}

export interface PlanSummary {
  id: number;
  name: string;
  date_from: string;
  date_to: string;
  is_selected: boolean;
}

export interface Plan extends PlanSummary {
  sections: PlanSection[];
}

export interface PlanPeriod {
  name: string;
  date_from: string;
  date_to: string;
}

export const PLAN_MONTHS = [
  'Leden',
  'Únor',
  'Březen',
  'Duben',
  'Květen',
  'Červen',
  'Červenec',
  'Srpen',
  'Září',
  'Říjen',
  'Listopad',
  'Prosinec',
];

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

/** Lokální datum → YYYY-MM-DD (bez posunu přes UTC). */
export function toIsoDate(date: Date): string {
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** YYYY-MM-DD → lokální Date o půlnoci. */
export function parseIsoDate(value: string): Date | null {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value ?? '');
  if (!match) return null;
  return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
}

export function todayIso(): string {
  return toIsoDate(new Date());
}

/** Celý kalendářní měsíc posunutý o `offset` měsíců od dneška. */
export function monthPeriod(offset = 0): { date_from: string; date_to: string } {
  const now = new Date();
  const first = new Date(now.getFullYear(), now.getMonth() + offset, 1);
  const last = new Date(first.getFullYear(), first.getMonth() + 1, 0);
  return { date_from: toIsoDate(first), date_to: toIsoDate(last) };
}

/** Celé čtvrtletí posunuté o `offset` čtvrtletí od aktuálního. */
export function quarterPeriod(offset = 0): { date_from: string; date_to: string } {
  const now = new Date();
  const startMonth = Math.floor(now.getMonth() / 3) * 3 + offset * 3;
  const first = new Date(now.getFullYear(), startMonth, 1);
  const last = new Date(first.getFullYear(), first.getMonth() + 3, 0);
  return { date_from: toIsoDate(first), date_to: toIsoDate(last) };
}

/** Rozdíl ve dnech (to − from), bez vlivu letního času. */
export function daysBetween(from: string, to: string): number {
  const a = parseIsoDate(from);
  const b = parseIsoDate(to);
  if (!a || !b) return 0;
  return Math.round(
    (Date.UTC(b.getFullYear(), b.getMonth(), b.getDate()) -
      Date.UTC(a.getFullYear(), a.getMonth(), a.getDate())) /
      86_400_000,
  );
}

export function formatPlanDate(value: string, withYear = true): string {
  const date = parseIsoDate(value);
  if (!date) return '';
  return withYear
    ? `${date.getDate()}. ${date.getMonth() + 1}. ${date.getFullYear()}`
    : `${date.getDate()}. ${date.getMonth() + 1}.`;
}

/** Je období přesně jeden celý kalendářní měsíc? */
export function isWholeMonth(from: string, to: string): boolean {
  const a = parseIsoDate(from);
  const b = parseIsoDate(to);
  if (!a || !b) return false;
  const lastDay = new Date(a.getFullYear(), a.getMonth() + 1, 0).getDate();
  return (
    a.getDate() === 1 &&
    b.getFullYear() === a.getFullYear() &&
    b.getMonth() === a.getMonth() &&
    b.getDate() === lastDay
  );
}

/** Lidský zápis období: „1. 1. – 31. 3. 2027“. */
export function formatPlanPeriod(from: string, to: string): string {
  const a = parseIsoDate(from);
  const b = parseIsoDate(to);
  if (!a || !b) return '';
  if (from === to) return formatPlanDate(from);
  const sameYear = a.getFullYear() === b.getFullYear();
  return `${formatPlanDate(from, !sameYear)} – ${formatPlanDate(to)}`;
}

/** Automatický název plánu: celý měsíc → „Leden 2027“, jinak zápis období. */
export function planAutoName(from: string, to: string): string {
  if (isWholeMonth(from, to)) {
    const a = parseIsoDate(from)!;
    return `${PLAN_MONTHS[a.getMonth()]} ${a.getFullYear()}`;
  }
  return formatPlanPeriod(from, to);
}

/** České skloňování „den / dny / dní“. */
export function pluralDays(count: number): string {
  const abs = Math.abs(count);
  if (abs === 1) return `${count} den`;
  if (abs >= 2 && abs <= 4) return `${count} dny`;
  return `${count} dní`;
}

/** Checkpoint, kterému zbývá nejvýš tolik dní, se zvýrazní jako „blíží se“. */
export const PLAN_SOON_DAYS = 30;
/** …a nejvýš tolik dní jako „hoří“ (výraznější, pulzuje). */
export const PLAN_URGENT_DAYS = 7;

export type CheckpointStatus = 'done' | 'overdue' | 'today' | 'urgent' | 'soon' | 'upcoming';

export function checkpointStatus(checkpoint: PlanCheckpoint, today = todayIso()): CheckpointStatus {
  if (checkpoint.is_done) return 'done';
  if (!checkpoint.date) return 'upcoming';
  const left = daysBetween(today, checkpoint.date);
  if (left < 0) return 'overdue';
  if (left === 0) return 'today';
  if (left <= PLAN_URGENT_DAYS) return 'urgent';
  if (left <= PLAN_SOON_DAYS) return 'soon';
  return 'upcoming';
}
