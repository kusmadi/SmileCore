import type { IconName } from './components/Icon.svelte';

export interface NavItem {
  label: string;
  href?: string;
  icon?: IconName;
  badge?: string | number;
  /** Permission slug checked against the `can` callback of the sidebar. */
  permission?: string;
  hidden?: boolean;
  active?: boolean;
  children?: NavItem[];
}

export interface NavGroup {
  label?: string;
  items: NavItem[];
}

export interface BreadcrumbItem {
  label: string;
  href?: string;
}

export interface ShellUser {
  name: string;
  email?: string;
  role?: string;
  avatar?: string;
}

/** Marks the item (or one of its children) as the current page. */
export function isNavItemActive(item: NavItem, path: string): boolean {
  if (item.active !== undefined) {
    return item.active;
  }

  if (item.children && item.children.length > 0) {
    return item.children.some((child) => isNavItemActive(child, path));
  }

  if (item.href === undefined) {
    return false;
  }

  if (item.href === '/' || item.href === '') {
    return path === item.href;
  }

  return path === item.href || path.startsWith(`${item.href}/`);
}

/** Filters by permission without mutating the application's menu configuration. */
export function filterNav(items: NavItem[], can?: (permission: string) => boolean): NavItem[] {
  return items
    .filter((item) => !item.hidden && (item.permission === undefined || can === undefined || can(item.permission)))
    .map((item) => ({ ...item, children: item.children ? filterNav(item.children, can) : undefined }));
}
