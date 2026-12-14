import './styles/aurora.css';

export { default as Icon } from './lib/components/Icon.svelte';
export type { IconName } from './lib/components/Icon.svelte';

export { default as Button } from './lib/components/Button.svelte';
export { default as Input } from './lib/components/Input.svelte';
export { default as Textarea } from './lib/components/Textarea.svelte';
export { default as Select } from './lib/components/Select.svelte';
export { default as Checkbox } from './lib/components/Checkbox.svelte';
export { default as Radio } from './lib/components/Radio.svelte';
export { default as Switch } from './lib/components/Switch.svelte';
export { default as FormField } from './lib/components/FormField.svelte';
export { default as FileUpload } from './lib/components/FileUpload.svelte';

export { default as Badge } from './lib/components/Badge.svelte';
export { default as Avatar } from './lib/components/Avatar.svelte';
export { default as Card } from './lib/components/Card.svelte';
export { default as Divider } from './lib/components/Divider.svelte';
export { default as Tooltip } from './lib/components/Tooltip.svelte';

export { default as Alert } from './lib/components/Alert.svelte';
export { default as ToastHost } from './lib/components/ToastHost.svelte';
export { default as Dialog } from './lib/components/Dialog.svelte';
export { default as Drawer } from './lib/components/Drawer.svelte';
export { default as Progress } from './lib/components/Progress.svelte';
export { default as Skeleton } from './lib/components/Skeleton.svelte';
export { default as EmptyState } from './lib/components/EmptyState.svelte';

export { default as Tabs } from './lib/components/Tabs.svelte';
export { default as Breadcrumb } from './lib/components/Breadcrumb.svelte';
export { default as Pagination } from './lib/components/Pagination.svelte';
export { default as Dropdown } from './lib/components/Dropdown.svelte';
export type { MenuItem } from './lib/components/Dropdown.svelte';
export { default as CommandPalette } from './lib/components/CommandPalette.svelte';
export type { CommandItem } from './lib/components/CommandPalette.svelte';

export { default as DataTable } from './lib/components/DataTable.svelte';
export type { Column, Row } from './lib/components/DataTable.svelte';
export { default as StatCard } from './lib/components/StatCard.svelte';
export { default as Timeline } from './lib/components/Timeline.svelte';

export { default as LineChart } from './lib/components/charts/LineChart.svelte';
export { default as BarChart } from './lib/components/charts/BarChart.svelte';
export { default as DonutChart } from './lib/components/charts/DonutChart.svelte';

export { default as AppShell } from './lib/shell/AppShell.svelte';
export { default as Sidebar } from './lib/shell/Sidebar.svelte';
export { default as Navbar } from './lib/shell/Navbar.svelte';
export { default as ThemeToggle } from './lib/shell/ThemeToggle.svelte';
export { default as NotificationCenter } from './lib/shell/NotificationCenter.svelte';
export { default as UserMenu } from './lib/shell/UserMenu.svelte';

export { theme } from './lib/theme.svelte';
export type { ThemeMode, ResolvedTheme } from './lib/theme.svelte';
export { toasts, notifications } from './lib/notifications.svelte';
export type { Toast, ToastOptions, Tone, AppNotification } from './lib/notifications.svelte';
export { filterNav, isNavItemActive } from './lib/nav';
export type { NavGroup, NavItem, BreadcrumbItem, ShellUser } from './lib/nav';
export { cx, formatDate, formatNumber, formatRelative, uid } from './lib/utils';
export { createApiClient, ApiClientError } from './lib/api';
export type { ApiClient, ApiClientOptions, ApiRequestOptions, ApiQueryValue } from './lib/api';
