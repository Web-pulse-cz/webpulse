// Jednotný vzhled štítků (badge) v celém adminu: šedá pilulka, 12 px,
// barvu nese jen tečka před textem. Barva je název Tailwind barvy
// (BaseFormColorPicker), u starších záznamů hex.

export const BADGE_BASE =
  'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700';

export const BADGE_DOT_BASE = 'size-1.5 shrink-0 rounded-full';

// Literální třídy, aby je Tailwind našel při sestavení.
const DOTS: Record<string, string> = {
  red: 'bg-red-500',
  orange: 'bg-orange-500',
  amber: 'bg-amber-500',
  yellow: 'bg-yellow-400',
  lime: 'bg-lime-500',
  green: 'bg-green-500',
  emerald: 'bg-emerald-500',
  teal: 'bg-teal-500',
  cyan: 'bg-cyan-500',
  sky: 'bg-sky-500',
  blue: 'bg-blue-500',
  primary: 'bg-primary-500',
  indigo: 'bg-indigo-500',
  violet: 'bg-violet-500',
  purple: 'bg-purple-500',
  fuchsia: 'bg-fuchsia-500',
  pink: 'bg-pink-500',
  rose: 'bg-rose-500',
  slate: 'bg-slate-400',
  gray: 'bg-slate-400',
  zinc: 'bg-slate-400',
  stone: 'bg-slate-400',
  neutral: 'bg-slate-400',
  white: 'bg-white',
};

export function isHexBadgeColor(color?: string | null): boolean {
  return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(color || '');
}

/** Třídy štítku (stejné pro všechny barvy). */
export function badgeClass(_color?: string | null): string {
  return BADGE_BASE;
}

/** Třída barvy tečky pro název barvy. */
export function badgeDotClass(color?: string | null): string {
  const key = (color || '').trim().toLowerCase();
  return DOTS[key] ?? (isHexBadgeColor(color) ? '' : DOTS.slate!);
}

/** Inline styl tečky pro hex barvy ze starších záznamů. */
export function badgeDotStyle(color?: string | null): Record<string, string> {
  return isHexBadgeColor(color) ? { backgroundColor: color as string } : {};
}

type ClassValue = string | null | undefined | false | ClassValue[] | Record<string, unknown>;

function flattenClasses(value: ClassValue): string[] {
  if (!value) return [];
  if (typeof value === 'string') return value.split(/\s+/);
  if (Array.isArray(value)) return value.flatMap(flattenClasses);
  return Object.entries(value)
    .filter(([, on]) => !!on)
    .flatMap(([cls]) => cls.split(/\s+/));
}

/**
 * Barva tečky z dřívějších barevných tříd štítku (např. 'bg-emerald-50 text-emerald-700'
 * z map stavů). Bere první třídu bg-*.
 */
export function badgeDot(value: ClassValue): string {
  for (const cls of flattenClasses(value)) {
    const match = /^bg-([a-z]+)(?:-\d+)?(?:\/\d+)?$/.exec(cls);
    if (match && DOTS[match[1]!]) return DOTS[match[1]!]!;
  }
  return DOTS.slate!;
}
