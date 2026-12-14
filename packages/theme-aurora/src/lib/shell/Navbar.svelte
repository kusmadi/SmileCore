<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from '../components/Icon.svelte';
  import ThemeToggle from './ThemeToggle.svelte';

  let {
    onMenuToggle,
    menuExpanded,
    searchPlaceholder = 'Cari…',
    onSearch,
    showThemeToggle = true,
    actions,
    notifications,
    children,
    title,
  }: {
    onMenuToggle?: () => void;
    menuExpanded?: boolean;
    searchPlaceholder?: string;
    onSearch?: () => void;
    showThemeToggle?: boolean;
    actions?: Snippet;
    notifications?: Snippet;
    children?: Snippet;
    title?: string;
  } = $props();

  const shortcut = $derived(
    typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘K' : 'Ctrl K',
  );
</script>

<header class="sc-topbar">
  <div class="sc-topbar__left">
    {#if onMenuToggle}
      <button
        type="button"
        class="sc-topbar__icon-btn sc-topbar__menu"
        aria-label="Buka menu navigasi"
        aria-expanded={menuExpanded}
        onclick={onMenuToggle}
      >
        <Icon name="menu" size={18} />
      </button>
    {/if}

    {#if title}<span class="sc-topbar__title">{title}</span>{/if}

    {#if onSearch}
      <button type="button" class="sc-topbar__search" onclick={onSearch} aria-keyshortcuts="Meta+K Control+K">
        <Icon name="search" size={14} />
        <span>{searchPlaceholder}</span>
        <span class="sc-kbd">{shortcut}</span>
      </button>
    {/if}
  </div>

  <div class="sc-topbar__right">
    {@render actions?.()}
    {@render notifications?.()}
    {#if showThemeToggle}<ThemeToggle />{/if}
    {@render children?.()}
  </div>
</header>
