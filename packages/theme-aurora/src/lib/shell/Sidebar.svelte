<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from '../components/Icon.svelte';
  import type { NavGroup, NavItem } from '../nav';
  import { filterNav, isNavItemActive } from '../nav';
  import { cx } from '../utils';

  let {
    groups,
    brand = { name: 'SmileCore', href: '/', initials: 'SC' },
    activePath = '',
    collapsed = false,
    can,
    footer,
    onNavigate,
    onClose,
    label = 'Navigasi utama',
    id = 'sc-sidebar',
  }: {
    groups: NavGroup[];
    brand?: { name: string; href?: string; initials?: string };
    activePath?: string;
    collapsed?: boolean;
    can?: (permission: string) => boolean;
    footer?: Snippet;
    onNavigate?: (item: NavItem) => void;
    onClose?: () => void;
    label?: string;
    id?: string;
  } = $props();

  const visible = $derived(
    groups
      .map((group) => ({ ...group, items: filterNav(group.items, can) }))
      .filter((group) => group.items.length > 0),
  );
</script>

<div class="sc-sidebar" id={id}>
  <a class="sc-sidebar__brand" href={brand.href ?? '/'} title={collapsed ? brand.name : undefined}>
    <span class="sc-sidebar__logo" aria-hidden="true">{brand.initials ?? brand.name.slice(0, 1)}</span>
    <span>{brand.name}</span>
  </a>

  {#if onClose}
    <button type="button" class="sc-sidebar__close" aria-label="Tutup menu navigasi" onclick={onClose}>
      <Icon name="x" size={16} />
    </button>
  {/if}

  <nav class="sc-sidebar__nav" aria-label={label}>
    {#each visible as group, groupIndex (group.label ?? groupIndex)}
      <div class="sc-nav-group">
        {#if group.label}<span class="sc-nav-group__label">{group.label}</span>{/if}
        {#each group.items as item (item.label)}
          {@const active = isNavItemActive(item, activePath)}
          <a
            class={cx('sc-nav-link', active && 'sc-nav-link--active')}
            href={item.href ?? '#'}
            aria-current={active ? 'page' : undefined}
            title={collapsed ? item.label : undefined}
            onclick={() => onNavigate?.(item)}
          >
            {#if item.icon}<span class="sc-nav-link__icon"><Icon name={item.icon} size={18} /></span>{/if}
            <span class="sc-nav-link__label">{item.label}</span>
            {#if item.badge !== undefined}
              <span class="sc-nav-link__badge sc-badge sc-badge--accent">{item.badge}</span>
            {/if}
          </a>

          {#if item.children && item.children.length > 0 && !collapsed}
            <div class="sc-nav-sub">
              {#each filterNav(item.children, can) as child (child.label)}
                {@const childActive = isNavItemActive(child, activePath)}
                <a
                  class={cx('sc-nav-link', childActive && 'sc-nav-link--active')}
                  href={child.href ?? '#'}
                  aria-current={childActive ? 'page' : undefined}
                  onclick={() => onNavigate?.(child)}
                >
                  <span class="sc-nav-link__label">{child.label}</span>
                </a>
              {/each}
            </div>
          {/if}
        {/each}
      </div>
    {/each}
  </nav>

  {#if footer}
    <div class="sc-sidebar__footer">{@render footer()}</div>
  {/if}
</div>
