<script lang="ts">
  import type { Snippet } from 'svelte';
  import { cx } from '../utils';

  let {
    title,
    description,
    glass = false,
    flush = false,
    padding = true,
    class: className,
    actions,
    footer,
    children,
  }: {
    title?: string;
    description?: string;
    glass?: boolean;
    flush?: boolean;
    padding?: boolean;
    class?: string;
    actions?: Snippet;
    footer?: Snippet;
    children?: Snippet;
  } = $props();
</script>

<section class={cx('sc-card', glass && 'sc-card--glass', flush && 'sc-card--flush', className)} style={padding ? undefined : 'padding:0'}>
  {#if title || description || actions}
    <header class="sc-card__header">
      <div>
        {#if title}<h2 class="sc-card__title">{title}</h2>{/if}
        {#if description}<p class="sc-card__description">{description}</p>{/if}
      </div>
      {#if actions}<div>{@render actions()}</div>{/if}
    </header>
  {/if}

  {#if children}
    <div class="sc-card__body">{@render children()}</div>
  {/if}

  {#if footer}
    <footer class="sc-card__footer">{@render footer()}</footer>
  {/if}
</section>
