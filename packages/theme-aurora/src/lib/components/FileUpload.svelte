<script lang="ts">
  import Icon from './Icon.svelte';
  import { uid } from '../utils';

  let {
    id = uid('upload'),
    label = 'Berkas',
    accept,
    multiple = false,
    maxSize,
    hint,
    error,
    disabled = false,
    onchange,
  }: {
    id?: string;
    label?: string;
    accept?: string;
    multiple?: boolean;
    maxSize?: number;
    hint?: string;
    error?: string | null;
    disabled?: boolean;
    onchange?: (files: File[]) => void;
  } = $props();

  let message = $state<string | null>(null);

  function handle(event: Event): void {
    const input = event.currentTarget as HTMLInputElement;
    const files = Array.from(input.files ?? []);

    message = null;

    if (maxSize !== undefined) {
      const tooLarge = files.find((file) => file.size > maxSize);
      if (tooLarge) {
        message = `${tooLarge.name} melebihi batas ${Math.round(maxSize / 1024)} KB.`;
        input.value = '';
        return;
      }
    }

    onchange?.(files);
  }
</script>

<div class="sc-field">
  <label class="sc-field__label" for={id}>{label}</label>
  <div class="sc-upload">
    <Icon name="upload" size={20} />
    <input {id} type="file" {accept} {multiple} {disabled} onchange={handle} />
    {#if hint}<span>{hint}</span>{/if}
  </div>
  {#if message}
    <p class="sc-field__error" role="alert"><Icon name="alert-circle" size={14} />{message}</p>
  {/if}
  {#if error}
    <p class="sc-field__error" role="alert"><Icon name="alert-circle" size={14} />{error}</p>
  {/if}
</div>
