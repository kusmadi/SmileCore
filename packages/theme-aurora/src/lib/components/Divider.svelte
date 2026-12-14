<script lang="ts">
  let { vertical = false, label }: { vertical?: boolean; label?: string } = $props();
</script>

{#if vertical}
  <hr class="sc-divider sc-divider--vertical" aria-orientation="vertical" aria-label={label} />
{:else}
  <hr class="sc-divider" aria-label={label} />
{/if}
