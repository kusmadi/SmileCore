<script lang="ts">
  import Icon from './Icon.svelte';

  let {
    items,
    label = 'Breadcrumb',
  }: {
    items: Array<{ label: string; href?: string }>;
    label?: string;
  } = $props();
</script>

<nav aria-label={label}>
  <ol class="sc-breadcrumb">
    {#each items as item, index (item.label + index)}
      <li style="display:inline-flex;align-items:center;gap:.25rem">
        {#if item.href && index < items.length - 1}
          <a href={item.href}>{item.label}</a>
        {:else}
          <span class="sc-breadcrumb__current" aria-current={index === items.length - 1 ? 'page' : undefined}>
            {item.label}
          </span>
        {/if}
        {#if index < items.length - 1}<Icon name="chevron-right" size={12} />{/if}
      </li>
    {/each}
  </ol>
</nav>
