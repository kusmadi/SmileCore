<script lang="ts">
  let {
    id,
    value = $bindable(''),
    options,
    placeholder,
    name,
    required = false,
    disabled = false,
    invalid = false,
    describedBy,
    onchange,
  }: {
    id?: string;
    value?: string;
    options: Array<{ value: string; label: string; disabled?: boolean }>;
    placeholder?: string;
    name?: string;
    required?: boolean;
    disabled?: boolean;
    invalid?: boolean;
    describedBy?: string;
    onchange?: (event: Event) => void;
  } = $props();
</script>

<select
  {id}
  class="sc-select"
  bind:value
  {name}
  {required}
  {disabled}
  aria-invalid={invalid || undefined}
  aria-describedby={describedBy}
  {onchange}
>
  {#if placeholder}<option value="">{placeholder}</option>{/if}
  {#each options as option (option.value)}
    <option value={option.value} disabled={option.disabled}>{option.label}</option>
  {/each}
</select>
