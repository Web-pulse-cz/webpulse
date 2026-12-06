import { defineNuxtPlugin } from '#app';
import { THEME_STORAGE_KEY, type ThemeMode } from '~/composables/useThemeMode';

// Načte uloženou volbu vzhledu a při „Podle systému“ sleduje změnu v systému.
export default defineNuxtPlugin(() => {
  const { mode, apply } = useThemeMode();

  try {
    const stored = localStorage.getItem(THEME_STORAGE_KEY) as ThemeMode | null;
    if (stored === 'light' || stored === 'dark' || stored === 'system') mode.value = stored;
  } catch {
    // ignore
  }
  apply();

  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (mode.value === 'system') apply();
  });
});
