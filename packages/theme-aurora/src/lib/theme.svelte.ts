/**
 * Aurora theme controller: light / dark / system, persisted, accent override.
 *
 * Framework-agnostic on purpose so PHP pages can call `theme.setMode()` from a
 * small inline script while Svelte apps use the same reactive store.
 */
export type ThemeMode = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';

const STORAGE_KEY = 'smilecore.theme';
const ACCENT_KEY = 'smilecore.accent';

function systemTheme(): ResolvedTheme {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
    return 'light';
  }

  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

class ThemeController {
  mode = $state<ThemeMode>('system');
  resolved = $state<ResolvedTheme>('light');
  accent = $state<string | null>(null);

  #target: HTMLElement | null = null;
  #media: MediaQueryList | null = null;
  #started = false;

  /** Reads the persisted choice and starts following the system preference. */
  start(target?: HTMLElement): void {
    if (typeof document === 'undefined') {
      return;
    }

    this.#target = target ?? document.documentElement;

    try {
      const stored = window.localStorage.getItem(STORAGE_KEY);
      if (stored === 'light' || stored === 'dark' || stored === 'system') {
        this.mode = stored;
      }
      this.accent = window.localStorage.getItem(ACCENT_KEY);
    } catch {
      // Private mode / disabled storage: keep in-memory defaults.
    }

    this.#media = window.matchMedia('(prefers-color-scheme: dark)');
    this.#media.addEventListener('change', this.#onSystemChange);
    this.#started = true;
    this.apply();
  }

  #onSystemChange = (): void => {
    if (this.mode === 'system') {
      this.apply();
    }
  };

  setMode(mode: ThemeMode): void {
    this.mode = mode;

    try {
      window.localStorage.setItem(STORAGE_KEY, mode);
    } catch {
      // Ignore storage failures; the current session still changes.
    }

    this.apply();
  }

  /** light → dark → system → light */
  cycle(): void {
    const order: ThemeMode[] = ['light', 'dark', 'system'];
    this.setMode(order[(order.indexOf(this.mode) + 1) % order.length]);
  }

  toggle(): void {
    this.setMode(this.resolved === 'dark' ? 'light' : 'dark');
  }

  setAccent(color: string | null): void {
    this.accent = color;

    try {
      if (color === null) {
        window.localStorage.removeItem(ACCENT_KEY);
      } else {
        window.localStorage.setItem(ACCENT_KEY, color);
      }
    } catch {
      // Ignore storage failures.
    }

    this.apply();
  }

  apply(): void {
    this.resolved = this.mode === 'system' ? systemTheme() : this.mode;

    const target = this.#target;
    if (target === null) {
      return;
    }

    target.dataset.theme = this.resolved;
    target.style.colorScheme = this.resolved;

    if (this.accent === null) {
      target.style.removeProperty('--sc-color-accent');
      target.style.removeProperty('--sc-color-accent-hover');
      target.style.removeProperty('--sc-color-accent-soft');
    } else {
      target.style.setProperty('--sc-color-accent', this.accent);
      target.style.setProperty('--sc-color-accent-hover', this.accent);
      target.style.setProperty('--sc-color-accent-soft', `color-mix(in srgb, ${this.accent} 18%, transparent)`);
    }
  }

  stop(): void {
    this.#media?.removeEventListener('change', this.#onSystemChange);
    this.#media = null;
    this.#started = false;
  }

  get started(): boolean {
    return this.#started;
  }
}

export const theme = new ThemeController();
