<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';

  let {
    title,
    description,
    icon = 'folder',
    action,
  }: {
    title: string;
    description?: string;
    icon?: IconName;
    action?: Snippet;
  } = $props();
</script>

<div class="sc-empty" role="status">
  <span class="sc-empty__icon"><Icon name={icon} size={22} /></span>
  <p class="sc-empty__title">{title}</p>
  {#if description}<p class="sc-empty__description">{description}</p>{/if}
  {#if action}{@render action()}{/if}
</div>
