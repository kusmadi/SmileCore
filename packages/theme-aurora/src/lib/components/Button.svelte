<script lang="ts">
  import type { Snippet } from 'svelte';
  import { cx } from '../utils';

  type Variant = 'primary' | 'secondary' | 'ghost' | 'outline' | 'danger';
  type Size = 'sm' | 'md' | 'lg';

  let {
    variant = 'primary',
    size = 'md',
    type = 'button',
    href,
    disabled = false,
    loading = false,
    block = false,
    iconOnly = false,
    ariaLabel,
    title,
    name,
    value,
    form,
    onclick,
    children,
  }: {
    variant?: Variant;
    size?: Size;
    type?: 'button' | 'submit' | 'reset';
    href?: string;
    disabled?: boolean;
    loading?: boolean;
    block?: boolean;
    iconOnly?: boolean;
    ariaLabel?: string;
    title?: string;
    name?: string;
    value?: string;
    form?: string;
    onclick?: (event: MouseEvent) => void;
    children?: Snippet;
  } = $props();

  const classes = $derived(
    cx(
      'sc-btn',
      `sc-btn--${variant}`,
      size !== 'md' && `sc-btn--${size}`,
      iconOnly && 'sc-btn--icon',
      block && 'sc-btn--block',
    ),
  );
</script>

{#if href && !disabled}
  <a {href} class={classes} aria-label={ariaLabel} {title} {onclick}>
    {#if loading}<span class="sc-spinner" aria-hidden="true"></span>{/if}
    {@render children?.()}
  </a>
{:else}
  <button
    {type}
    class={classes}
    {disabled}
    aria-busy={loading || undefined}
    aria-label={ariaLabel}
    {title}
    {name}
    {value}
    {form}
    {onclick}
  >
    {#if loading}<span class="sc-spinner" aria-hidden="true"></span>{/if}
    {@render children?.()}
  </button>
{/if}
