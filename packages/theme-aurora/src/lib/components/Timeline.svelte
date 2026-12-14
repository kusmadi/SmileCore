<script lang="ts">
  let {
    items,
    label = 'Aktivitas',
  }: {
    items: Array<{ title: string; meta?: string; time?: string; tone?: 'accent' | 'success' | 'warning' | 'danger' }>;
    label?: string;
  } = $props();

  const colors: Record<string, string> = {
    accent: 'var(--sc-color-accent)',
    success: 'var(--sc-color-success)',
    warning: 'var(--sc-color-warning)',
    danger: 'var(--sc-color-danger)',
  };
</script>

<ol class="sc-timeline" aria-label={label}>
  {#each items as item, index (index)}
    <li class="sc-timeline__item">
      <span class="sc-timeline__dot" style="background:{colors[item.tone ?? 'accent']}" aria-hidden="true"></span>
      <div class="sc-timeline__body">
        <p class="sc-timeline__title">{item.title}</p>
        <p class="sc-timeline__meta">
          {#if item.time}<time>{item.time}</time>{/if}
          {#if item.time && item.meta} · {/if}
          {item.meta ?? ''}
        </p>
      </div>
    </li>
  {/each}
</ol>
