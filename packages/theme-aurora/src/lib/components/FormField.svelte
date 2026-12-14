<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from './Icon.svelte';

  let {
    label,
    hint,
    error,
    required = false,
    forId,
    children,
  }: {
    label?: string;
    hint?: string;
    error?: string | null;
    required?: boolean;
    forId?: string;
    children?: Snippet;
  } = $props();

  const hintId = $derived(forId ? `${forId}-hint` : undefined);
  const errorId = $derived(forId ? `${forId}-error` : undefined);
</script>

<div class="sc-field">
  {#if label}
    <label class="sc-field__label" for={forId}>
      {label}
      {#if required}<span class="sc-field__required" aria-hidden="true">*</span>{/if}
    </label>
  {/if}

  {@render children?.()}

  {#if hint && !error}
    <p class="sc-field__hint" id={hintId}>{hint}</p>
  {/if}

  {#if error}
    <p class="sc-field__error" id={errorId} role="alert">
      <Icon name="alert-circle" size={14} />
      {error}
    </p>
  {/if}
</div>
