<script lang="ts">
  let {
    width = '100%',
    height = '1rem',
    lines = 1,
    circle = false,
    label = 'Memuat',
  }: {
    width?: string;
    height?: string;
    lines?: number;
    circle?: boolean;
    label?: string;
  } = $props();
</script>

{#if circle}
  <span class="sc-skeleton" style="width:{width};height:{height};border-radius:var(--sc-radius-full)" role="status" aria-label={label}></span>
{:else}
  <div role="status" aria-label={label} aria-busy="true" style="display:flex;flex-direction:column;gap:.5rem">
    {#each Array(lines) as _, index (index)}
      <span
        class="sc-skeleton"
        style="width:{index === lines - 1 && lines > 1 ? '65%' : width};height:{height}"
      ></span>
    {/each}
  </div>
{/if}
