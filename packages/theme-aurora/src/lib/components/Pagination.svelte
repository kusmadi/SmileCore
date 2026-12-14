<script lang="ts">
  import Icon from './Icon.svelte';

  let {
    page = $bindable(1),
    pages,
    label = 'Pagination',
    siblings = 1,
  }: {
    page?: number;
    pages: number;
    label?: string;
    siblings?: number;
  } = $props();

  const total = $derived(Math.max(1, pages));

  const windowed = $derived.by(() => {
    const result: Array<number | 'gap'> = [];
    const start = Math.max(2, page - siblings);
    const end = Math.min(total - 1, page + siblings);

    result.push(1);
    if (start > 2) result.push('gap');
    for (let index = start; index <= end; index += 1) result.push(index);
    if (end < total - 1) result.push('gap');
    if (total > 1) result.push(total);

    return result;
  });

  function go(target: number): void {
    if (target >= 1 && target <= total) {
      page = target;
    }
  }
</script>

<nav class="sc-pagination" aria-label={label}>
  <button type="button" class="sc-pagination__page" disabled={page <= 1} aria-label="Halaman sebelumnya" onclick={() => go(page - 1)}>
    <Icon name="chevron-left" size={14} />
  </button>

  {#each windowed as item, index (index)}
    {#if item === 'gap'}
      <span class="sc-pagination__page" aria-hidden="true">…</span>
    {:else}
      <button
        type="button"
        class="sc-pagination__page"
        aria-current={item === page ? 'page' : undefined}
        aria-label={`Halaman ${item}`}
        onclick={() => go(item)}
      >
        {item}
      </button>
    {/if}
  {/each}

  <button type="button" class="sc-pagination__page" disabled={page >= total} aria-label="Halaman berikutnya" onclick={() => go(page + 1)}>
    <Icon name="chevron-right" size={14} />
  </button>
</nav>
