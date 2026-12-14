<script lang="ts">
  import type { Snippet } from 'svelte';
  import { uid } from '../utils';

  let { text, children }: { text: string; children?: Snippet } = $props();

  const id = uid('tooltip');
  let visible = $state(false);
</script>

<span
  class="sc-tooltip"
  role="presentation"
  onmouseenter={() => (visible = true)}
  onmouseleave={() => (visible = false)}
  onfocusin={() => (visible = true)}
  onfocusout={() => (visible = false)}
>
  <span aria-describedby={visible ? id : undefined}>{@render children?.()}</span>
  {#if visible}
    <span class="sc-tooltip__bubble" role="tooltip" {id}>{text}</span>
  {/if}
</span>
