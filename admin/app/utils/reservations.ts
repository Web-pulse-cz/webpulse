// Společné texty a barvy pro restaurační rezervace (stav, zdroj, formátování času).

export type ReservationStatus =
  | 'pending'
  | 'confirmed'
  | 'seated'
  | 'completed'
  | 'cancelled'
  | 'no_show';

export const RESERVATION_STATUS: Record<
  ReservationStatus,
  { label: string; dot: string; block: string }
> = {
  pending: {
    label: 'Čeká',
    dot: 'bg-amber-500',
    block: 'bg-amber-50 text-amber-900 ring-amber-300 dark:bg-amber-500/15 dark:text-amber-100',
  },
  confirmed: {
    label: 'Potvrzeno',
    dot: 'bg-primary-500',
    block:
      'bg-primary-50 text-primary-900 ring-primary-300 dark:bg-primary-500/15 dark:text-primary-100',
  },
  seated: {
    label: 'Usazení',
    dot: 'bg-emerald-500',
    block:
      'bg-emerald-50 text-emerald-900 ring-emerald-300 dark:bg-emerald-500/15 dark:text-emerald-100',
  },
  completed: {
    label: 'Odešli',
    dot: 'bg-slate-400',
    block: 'bg-slate-100 text-slate-500 ring-slate-200',
  },
  cancelled: {
    label: 'Zrušeno',
    dot: 'bg-red-500',
    block: 'bg-red-50 text-red-700 ring-red-200 line-through opacity-60',
  },
  no_show: {
    label: 'Nedorazili',
    dot: 'bg-red-600',
    block: 'bg-red-50 text-red-700 ring-red-200 opacity-70',
  },
};

export const RESERVATION_SOURCE: Record<string, string> = {
  manual: 'Ručně',
  web: 'Web',
  phone: 'Telefon',
  email: 'E-mail',
  walk_in: 'Bez rezervace',
};

export const RESERVATION_STATUS_OPTIONS = (
  Object.keys(RESERVATION_STATUS) as ReservationStatus[]
).map((value) => ({ value, name: RESERVATION_STATUS[value].label }));

export const RESERVATION_SOURCE_OPTIONS = Object.entries(RESERVATION_SOURCE).map(
  ([value, name]) => ({ value, name }),
);

/** Další krok v provozu pro daný stav (Potvrdit → Usadit → Odešli). */
export function nextReservationActions(status: string): {
  status: ReservationStatus;
  label: string;
  variant: 'primary' | 'success' | 'secondary' | 'danger';
}[] {
  switch (status) {
    case 'pending':
      return [
        { status: 'confirmed', label: 'Potvrdit', variant: 'primary' },
        { status: 'seated', label: 'Usadit', variant: 'success' },
        { status: 'cancelled', label: 'Zrušit', variant: 'danger' },
      ];
    case 'confirmed':
      return [
        { status: 'seated', label: 'Usadit', variant: 'success' },
        { status: 'no_show', label: 'Nedorazili', variant: 'danger' },
      ];
    case 'seated':
      return [{ status: 'completed', label: 'Odešli', variant: 'secondary' }];
    default:
      return [];
  }
}

export function timeToMinutes(time?: string | null): number | null {
  if (!time) return null;
  const [h, m] = time.split(':');
  return Number(h) * 60 + Number(m || 0);
}

export function minutesToTime(minutes: number): string {
  const m = Math.max(0, Math.min(minutes, 24 * 60 - 1));
  return `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
}

/** Dnešní datum jako YYYY-MM-DD v místním čase. */
export function isoDate(date = new Date()): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function shiftIsoDate(iso: string, days: number): string {
  const [y, m, d] = iso.split('-').map(Number);
  return isoDate(new Date(y, m - 1, d + days));
}

const WEEKDAYS = ['neděle', 'pondělí', 'úterý', 'středa', 'čtvrtek', 'pátek', 'sobota'];

export function formatDayCz(iso: string): string {
  const [y, m, d] = iso.split('-').map(Number);
  const date = new Date(y, m - 1, d);
  return `${WEEKDAYS[date.getDay()]} ${d}. ${m}. ${y}`;
}

/** Nejbližší čas zaokrouhlený nahoru na interval (pro „Bez rezervace“). */
export function roundedNow(step = 15): string {
  const now = new Date();
  const minutes = Math.ceil((now.getHours() * 60 + now.getMinutes()) / step) * step;
  return minutesToTime(minutes);
}
