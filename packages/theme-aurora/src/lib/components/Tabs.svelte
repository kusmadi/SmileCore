<script lang="ts">
  import type { Snippet } from 'svelte';

  let {
    tabs,
    value = $bindable(''),
    label = 'Tab',
    children,
  }: {
    tabs: Array<{ id: string; label: string; badge?: string | number }>;
    value?: string;
    label?: string;
    children?: Snippet<[string]>;
  } = $props();

  const active = $derived(value === '' ? (tabs[0]?.id ?? '') : value);

  function select(id: string): void {
    value = id;
  }

  function onkeydown(event: KeyboardEvent, index: number): void {
    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') {
      return;
    }

    event.preventDefault();
    const delta = event.key === 'ArrowRight' ? 1 : -1;
    const next = tabs[(index + delta + tabs.length) % tabs.length];
    select(next.id);
    document.getElementById(`sc-tab-${next.id}`)?.focus();
  }
</script>

<div class="sc-tabs" role="tablist" aria-label={label}>
  {#each tabs as tab, index (tab.id)}
    <button
      type="button"
      class="sc-tab"
      role="tab"
      id={`sc-tab-${tab.id}`}
      aria-selected={active === tab.id}
      aria-controls={`sc-tabpanel-${tab.id}`}
      tabindex={active === tab.id ? 0 : -1}
      onclick={() => select(tab.id)}
      onkeydown={(event) => onkeydown(event, index)}
    >
      {tab.label}
      {#if tab.badge !== undefined}<span class="sc-badge sc-badge--accent">{tab.badge}</span>{/if}
    </button>
  {/each}
</div>

<div
  id={`sc-tabpanel-${active}`}
  role="tabpanel"
  aria-labelledby={`sc-tab-${active}`}
  tabindex="0"
  style="padding-top:1rem"
>
  {@render children?.(active)}
</div>
