// Jednotný vzhled štítků (badge) v celém adminu: pilulka, 12 px, světlý podklad
// a tmavší text stejné barvy. Barva je název Tailwind barvy (BaseFormColorPicker),
// u starších záznamů hex.

export const BADGE_BASE =
  'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium';

const NEUTRAL = 'bg-slate-100 text-slate-700';

// Literální třídy, aby je Tailwind našel při sestavení.
const TONES: Record<string, string> = {
  red: 'bg-red-50 text-red-700',
  orange: 'bg-orange-50 text-orange-700',
  amber: 'bg-amber-50 text-amber-700',
  yellow: 'bg-yellow-50 text-yellow-700',
  lime: 'bg-lime-50 text-lime-700',
  green: 'bg-green-50 text-green-700',
  emerald: 'bg-emerald-50 text-emerald-700',
  teal: 'bg-teal-50 text-teal-700',
  cyan: 'bg-cyan-50 text-cyan-700',
  sky: 'bg-sky-50 text-sky-700',
  blue: 'bg-blue-50 text-blue-700',
  primary: 'bg-primary-50 text-primary-700',
  indigo: 'bg-indigo-50 text-indigo-700',
  violet: 'bg-violet-50 text-violet-700',
  purple: 'bg-purple-50 text-purple-700',
  fuchsia: 'bg-fuchsia-50 text-fuchsia-700',
  pink: 'bg-pink-50 text-pink-700',
  rose: 'bg-rose-50 text-rose-700',
  slate: NEUTRAL,
  gray: NEUTRAL,
  zinc: NEUTRAL,
  stone: NEUTRAL,
  neutral: NEUTRAL,
};

export function isHexBadgeColor(color?: string | null): boolean {
  return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(color || '');
}

/** Barevné třídy štítku (bez rozměrů). */
export function badgeTone(color?: string | null): string {
  const key = (color || '').trim().toLowerCase();
  if (TONES[key]) return TONES[key];
  return isHexBadgeColor(color) ? '' : NEUTRAL;
}

/** Kompletní třídy štítku. */
export function badgeClass(color?: string | null): string {
  return `${BADGE_BASE} ${badgeTone(color)}`;
}

/** Inline styl pro hex barvy uložené ve starších záznamech. */
export function badgeStyle(color?: string | null): Record<string, string> {
  if (!isHexBadgeColor(color)) return {};
  return { backgroundColor: `${color}1a`, color: color as string };
}
