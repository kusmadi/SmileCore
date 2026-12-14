<script lang="ts">
  import type { Snippet } from 'svelte';
  import { cx } from '../utils';

  let {
    tone = 'neutral',
    variant = 'soft',
    children,
  }: {
    tone?: 'neutral' | 'accent' | 'success' | 'warning' | 'danger';
    variant?: 'soft' | 'outline';
    children?: Snippet;
  } = $props();

  const classes = $derived(
    cx('sc-badge', tone !== 'neutral' && `sc-badge--${tone}`, variant === 'outline' && 'sc-badge--outline'),
  );
</script>

<span class={classes}>{@render children?.()}</span>
