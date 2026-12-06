export type ThemeMode = 'light' | 'dark' | 'system';

export const THEME_STORAGE_KEY = 'wp-theme';

/**
 * Světlý / tmavý / podle systému. Volba se pamatuje v localStorage; třídu .dark
 * na <html> nastaví už skript v <head> (nuxt.config), aby stránka neblikla.
 */
export function useThemeMode() {
  const mode = useState<ThemeMode>('themeMode', () => 'light');
  const isDark = useState<boolean>('themeIsDark', () => false);

  function systemPrefersDark(): boolean {
    return import.meta.client && window.matchMedia('(prefers-color-scheme: dark)').matches;
  }

  function apply() {
    if (!import.meta.client) return;
    const dark = mode.value === 'dark' || (mode.value === 'system' && systemPrefersDark());
    document.documentElement.classList.toggle('dark', dark);
    isDark.value = dark;
  }

  function setMode(next: ThemeMode) {
    mode.value = next;
    try {
      localStorage.setItem(THEME_STORAGE_KEY, next);
    } catch {
      // storage nedostupné – volba platí do obnovení stránky
    }
    apply();
  }

  return { mode, isDark, setMode, apply };
}
