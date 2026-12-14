<script lang="ts">
  import type { Snippet } from 'svelte';
  import Breadcrumb from '../components/Breadcrumb.svelte';
  import CommandPalette from '../components/CommandPalette.svelte';
  import type { CommandItem } from '../components/CommandPalette.svelte';
  import Icon from '../components/Icon.svelte';
  import ToastHost from '../components/ToastHost.svelte';
  import type { BreadcrumbItem, NavGroup } from '../nav';
  import Navbar from './Navbar.svelte';
  import NotificationCenter from './NotificationCenter.svelte';
  import Sidebar from './Sidebar.svelte';
  import UserMenu from './UserMenu.svelte';
  import type { ShellUser } from '../nav';

  let {
    nav,
    brand = { name: 'SmileCore', href: '/', initials: 'SC' },
    activePath = '',
    can,
    title,
    breadcrumbs = [],
    pageTitle,
    pageSubtitle,
    pageActions,
    toolbar,
    user,
    commands = [],
    searchPlaceholder = 'Cari…',
    sidebarCollapsed = $bindable(false),
    footerText,
    footer,
    children,
  }: {
    nav: NavGroup[];
    brand?: { name: string; href?: string; initials?: string };
    activePath?: string;
    can?: (permission: string) => boolean;
    title?: string;
    breadcrumbs?: BreadcrumbItem[];
    pageTitle?: string;
    pageSubtitle?: string;
    pageActions?: Snippet;
    toolbar?: Snippet;
    user?: ShellUser;
    commands?: CommandItem[];
    searchPlaceholder?: string;
    sidebarCollapsed?: boolean;
    footerText?: string;
    footer?: Snippet;
    children?: Snippet;
  } = $props();

  let mobileOpen = $state(false);
  let commandOpen = $state(false);

  function onkeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && mobileOpen) {
      mobileOpen = false;
      return;
    }

    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      commandOpen = !commandOpen;
    }
  }

  // Halaman di belakang drawer tidak boleh ikut tergulir saat drawer terbuka.
  $effect(() => {
    if (!mobileOpen) return;

    const previous = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    return () => {
      document.body.style.overflow = previous;
    };
  });
</script>

<svelte:window onkeydown={onkeydown} />

{#snippet navbarExtras()}
  <div style="display:flex;align-items:center;gap:.25rem">
    <NotificationCenter />
    {#if user}<UserMenu {user} />{/if}
    <button
      type="button"
      class="sc-topbar__icon-btn sc-shell__collapser"
      aria-label={sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'}
      aria-pressed={sidebarCollapsed}
      onclick={() => (sidebarCollapsed = !sidebarCollapsed)}
    >
      <Icon name={sidebarCollapsed ? 'chevron-right' : 'chevron-left'} size={16} />
    </button>
  </div>
{/snippet}

<div class="sc-app">
  <div class="sc-shell" class:sc-shell--collapsed={sidebarCollapsed}>
    <Sidebar
      groups={nav}
      {brand}
      {activePath}
      {can}
      collapsed={sidebarCollapsed}
      onNavigate={() => (mobileOpen = false)}
    />

    <div class="sc-shell__content">
      <Navbar
        {title}
        {searchPlaceholder}
        menuExpanded={mobileOpen}
        onMenuToggle={() => (mobileOpen = true)}
        onSearch={commands.length > 0 ? () => (commandOpen = true) : undefined}
        notifications={navbarExtras}
      />

      <main class="sc-page" id="sc-main">
        {#if breadcrumbs.length > 0}
          <Breadcrumb items={breadcrumbs} />
        {/if}

        {#if pageTitle || pageSubtitle || pageActions || toolbar}
          <div class="sc-page__header">
            <div class="sc-page__heading">
              {#if pageTitle}<h1 class="sc-page__title">{pageTitle}</h1>{/if}
              {#if pageSubtitle}<p class="sc-page__subtitle">{pageSubtitle}</p>{/if}
            </div>
            <div class="sc-page__actions">
              {#if toolbar}{@render toolbar()}{/if}
              {@render pageActions?.()}
            </div>
          </div>
        {/if}

        {@render children?.()}
      </main>

      {#if footerText || footer}
        <footer class="sc-footer">{#if footer}{@render footer()}{:else}{footerText}{/if}</footer>
      {/if}
    </div>
  </div>

  {#if mobileOpen}
    <button type="button" class="sc-shell__backdrop sc-shell__backdrop--open" aria-label="Tutup menu" onclick={() => (mobileOpen = false)}></button>
    <div class="sc-shell__drawer">
      <Sidebar
        groups={nav}
        {brand}
        {activePath}
        {can}
        id="sc-sidebar-mobile"
        onNavigate={() => (mobileOpen = false)}
        onClose={() => (mobileOpen = false)}
      />
    </div>
  {/if}

  {#if commands.length > 0}
    <CommandPalette bind:open={commandOpen} items={commands} />
  {/if}

  <ToastHost />
</div>
