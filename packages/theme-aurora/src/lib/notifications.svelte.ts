export type Tone = 'info' | 'success' | 'warning' | 'danger';

export interface Toast {
  id: number;
  title: string;
  message?: string;
  tone: Tone;
  /** Milliseconds before auto-dismiss; 0 keeps it until dismissed. */
  duration: number;
}

export interface ToastOptions {
  title: string;
  message?: string;
  tone?: Tone;
  duration?: number;
}

const MAX_VISIBLE = 5;
let sequence = 0;

class ToastStore {
  items = $state<Toast[]>([]);
  #timers = new Map<number, ReturnType<typeof setTimeout>>();

  push(options: ToastOptions): number {
    const id = ++sequence;
    const toast: Toast = {
      id,
      title: options.title,
      message: options.message,
      tone: options.tone ?? 'info',
      duration: options.duration ?? 5000,
    };

    this.items = [...this.items, toast].slice(-MAX_VISIBLE);

    if (toast.duration > 0 && typeof setTimeout === 'function') {
      this.#timers.set(
        id,
        setTimeout(() => this.dismiss(id), toast.duration),
      );
    }

    return id;
  }

  success(title: string, message?: string, duration?: number): number {
    return this.push({ title, message, tone: 'success', duration });
  }

  info(title: string, message?: string, duration?: number): number {
    return this.push({ title, message, tone: 'info', duration });
  }

  warning(title: string, message?: string, duration?: number): number {
    return this.push({ title, message, tone: 'warning', duration });
  }

  error(title: string, message?: string, duration?: number): number {
    return this.push({ title, message, tone: 'danger', duration: duration ?? 8000 });
  }

  dismiss(id: number): void {
    const timer = this.#timers.get(id);
    if (timer !== undefined) {
      clearTimeout(timer);
      this.#timers.delete(id);
    }

    this.items = this.items.filter((toast) => toast.id !== id);
  }

  clear(): void {
    for (const timer of this.#timers.values()) {
      clearTimeout(timer);
    }
    this.#timers.clear();
    this.items = [];
  }

  get count(): number {
    return this.items.length;
  }
}

export const toasts = new ToastStore();

export interface AppNotification {
  id: string;
  title: string;
  body?: string;
  time: string;
  tone?: Tone;
  read?: boolean;
  href?: string;
}

class NotificationStore {
  items = $state<AppNotification[]>([]);

  set(items: AppNotification[]): void {
    this.items = items;
  }

  add(item: AppNotification): void {
    this.items = [item, ...this.items];
  }

  markRead(id: string): void {
    this.items = this.items.map((item) => (item.id === id ? { ...item, read: true } : item));
  }

  markAllRead(): void {
    this.items = this.items.map((item) => ({ ...item, read: true }));
  }

  remove(id: string): void {
    this.items = this.items.filter((item) => item.id !== id);
  }

  clear(): void {
    this.items = [];
  }

  get unread(): number {
    return this.items.filter((item) => item.read !== true).length;
  }
}

export const notifications = new NotificationStore();
