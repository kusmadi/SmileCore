<script lang="ts">
  import type { HTMLInputAttributes } from 'svelte/elements';
  import { cx } from '../utils';

  type Type =
    | 'text'
    | 'email'
    | 'password'
    | 'number'
    | 'search'
    | 'tel'
    | 'url'
    | 'date'
    | 'time'
    | 'datetime-local';

  let {
    id,
    type = 'text',
    value = $bindable(''),
    placeholder,
    name,
    autocomplete,
    required = false,
    disabled = false,
    readonly = false,
    invalid = false,
    size = 'md',
    describedBy,
    min,
    max,
    step,
    maxlength,
    inputmode,
    oninput,
    onchange,
  }: {
    id?: string;
    type?: Type;
    value?: string | number;
    placeholder?: string;
    name?: string;
    autocomplete?: HTMLInputAttributes['autocomplete'];
    required?: boolean;
    disabled?: boolean;
    readonly?: boolean;
    invalid?: boolean;
    size?: 'sm' | 'md';
    describedBy?: string;
    min?: string | number;
    max?: string | number;
    step?: string | number;
    maxlength?: number;
    inputmode?: 'text' | 'numeric' | 'decimal' | 'email' | 'tel' | 'search';
    oninput?: (event: Event) => void;
    onchange?: (event: Event) => void;
  } = $props();
</script>

{#if type === 'number'}
  <input
    {id}
    {type}
    class={cx('sc-input', size === 'sm' && 'sc-input--sm')}
    bind:value
    {placeholder}
    {name}
    {autocomplete}
    {required}
    {disabled}
    {readonly}
    {min}
    {max}
    {step}
    {maxlength}
    aria-invalid={invalid || undefined}
    aria-describedby={describedBy}
    {oninput}
    {onchange}
  />
{:else}
  <input
    {id}
    {type}
    class={cx('sc-input', size === 'sm' && 'sc-input--sm')}
    bind:value
    {placeholder}
    {name}
    {autocomplete}
    {required}
    {disabled}
    {readonly}
    {maxlength}
    {inputmode}
    aria-invalid={invalid || undefined}
    aria-describedby={describedBy}
    {oninput}
    {onchange}
  />
{/if}
