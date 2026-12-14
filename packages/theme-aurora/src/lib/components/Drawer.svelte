<script lang="ts">
  import type { Snippet } from 'svelte';
  import Button from './Button.svelte';
  import Icon from './Icon.svelte';

  let {
    open = $bindable(false),
    title,
    side = 'left',
    children,
    footer,
  }: {
    open?: boolean;
    title: string;
    side?: 'left' | 'right';
    children?: Snippet;
    footer?: Snippet;
  } = $props();

  function onkeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open) {
      open = false;
    }
  }
</script>

<svelte:window onkeydown={onkeydown} />

{#if open}
  <div class="sc-overlay" role="presentation" onclick={(event) => { if (event.target === event.currentTarget) open = false; }}>
    <div
      class="sc-drawer"
      class:sc-drawer--right={side === 'right'}
      role="dialog"
      aria-modal="true"
      aria-labelledby="sc-drawer-title"
      style="z-index:var(--sc-z-dialog)"
    >
      <div class="sc-card__header">
        <h2 class="sc-dialog__title" id="sc-drawer-title">{title}</h2>
        <Button variant="ghost" size="sm" iconOnly ariaLabel="Tutup panel" onclick={() => (open = false)}>
          <Icon name="x" size={16} />
        </Button>
      </div>
      <div style="flex:1;overflow-y:auto;display:flex;flex-direction:column;gap:1rem">
        {@render children?.()}
      </div>
      {#if footer}<div class="sc-dialog__actions">{@render footer()}</div>{/if}
    </div>
  </div>
{/if}
