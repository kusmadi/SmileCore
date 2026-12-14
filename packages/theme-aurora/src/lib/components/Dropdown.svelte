<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';
  import { cx } from '../utils';

  export interface MenuItem {
    label: string;
    icon?: IconName;
    href?: string;
    danger?: boolean;
    disabled?: boolean;
    onSelect?: () => void;
  }

  let {
    label,
    items,
    align = 'right',
    trigger,
  }: {
    label: string;
    items: Array<MenuItem | 'separator' | { heading: string }>;
    align?: 'left' | 'right';
    trigger?: Snippet;
  } = $props();

  let open = $state(false);
  let container = $state<HTMLDivElement | null>(null);

  function close(): void {
    open = false;
  }

  function onwindowclick(event: MouseEvent): void {
    if (open && container !== null && !container.contains(event.target as Node)) {
      close();
    }
  }

  function onkeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open) {
      close();
    }
  }
</script>

<svelte:window onclick={onwindowclick} onkeydown={onkeydown} />

<div class="sc-menu" bind:this={container}>
  <button
    type="button"
    class={cx('sc-btn', trigger ? 'sc-btn--ghost' : 'sc-btn--secondary')}
    aria-haspopup="menu"
    aria-expanded={open}
    aria-label={label}
    onclick={() => (open = !open)}
  >
    {#if trigger}
      {@render trigger()}
    {:else}
      {label}
      <Icon name="chevron-down" size={14} />
    {/if}
  </button>

  {#if open}
    <div class="sc-menu__panel" role="menu" aria-label={label} style={align === 'left' ? 'left:0;right:auto' : undefined}>
      {#each items as item, index (index)}
        {#if item === 'separator'}
          <div class="sc-menu__separator" role="separator"></div>
        {:else if 'heading' in item}
          <div class="sc-menu__label">{item.heading}</div>
        {:else}
          {#if item.href}
            <a
              class="sc-menu__item"
              class:sc-menu__item--danger={item.danger}
              href={item.href}
              role="menuitem"
              onclick={close}
            >
              {#if item.icon}<Icon name={item.icon} size={16} />{/if}
              {item.label}
            </a>
          {:else}
            <button
              type="button"
              class="sc-menu__item"
              class:sc-menu__item--danger={item.danger}
              role="menuitem"
              disabled={item.disabled}
              onclick={() => {
                item.onSelect?.();
                close();
              }}
            >
              {#if item.icon}<Icon name={item.icon} size={16} />{/if}
              {item.label}
            </button>
          {/if}
        {/if}
      {/each}
    </div>
  {/if}
</div>
