<script lang="ts">
  import type { Snippet } from 'svelte';
  import Button from './Button.svelte';
  import Icon from './Icon.svelte';

  let {
    open = $bindable(false),
    title,
    description,
    size = 'md',
    closable = true,
    footer,
    children,
  }: {
    open?: boolean;
    title: string;
    description?: string;
    size?: 'sm' | 'md' | 'lg';
    closable?: boolean;
    footer?: Snippet;
    children?: Snippet;
  } = $props();

  let panel = $state<HTMLDivElement | null>(null);

  const widths: Record<string, string> = { sm: '24rem', md: '32rem', lg: '44rem' };

  $effect(() => {
    if (!open) {
      return;
    }

    const previous = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    panel?.querySelector<HTMLElement>('button, [href], input, select, textarea')?.focus();

    return () => {
      document.body.style.overflow = previous;
    };
  });

  function onkeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open && closable) {
      open = false;
    }
  }
</script>

<svelte:window onkeydown={onkeydown} />

{#if open}
  <div
    class="sc-overlay sc-overlay--center"
    role="presentation"
    onclick={(event) => {
      if (closable && event.target === event.currentTarget) open = false;
    }}
  >
    <div
      class="sc-dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="sc-dialog-title"
      aria-describedby={description ? 'sc-dialog-description' : undefined}
      style="width:min({widths[size]}, 100%)"
      bind:this={panel}
    >
      <div class="sc-card__header">
        <div>
          <h2 class="sc-dialog__title" id="sc-dialog-title">{title}</h2>
          {#if description}<p class="sc-dialog__description" id="sc-dialog-description">{description}</p>{/if}
        </div>
        {#if closable}
          <Button variant="ghost" size="sm" iconOnly ariaLabel="Tutup dialog" onclick={() => (open = false)}>
            <Icon name="x" size={16} />
          </Button>
        {/if}
      </div>

      {#if children}<div>{@render children()}</div>{/if}

      {#if footer}
        <div class="sc-dialog__actions">{@render footer()}</div>
      {:else}
        <div class="sc-dialog__actions">
          <Button variant="secondary" onclick={() => (open = false)}>Tutup</Button>
        </div>
      {/if}
    </div>
  </div>
{/if}
