<script lang="ts">
  let {
    id,
    value = $bindable(''),
    placeholder,
    name,
    rows = 4,
    required = false,
    disabled = false,
    readonly = false,
    invalid = false,
    describedBy,
    maxlength,
    oninput,
  }: {
    id?: string;
    value?: string;
    placeholder?: string;
    name?: string;
    rows?: number;
    required?: boolean;
    disabled?: boolean;
    readonly?: boolean;
    invalid?: boolean;
    describedBy?: string;
    maxlength?: number;
    oninput?: (event: Event) => void;
  } = $props();
</script>

<textarea
  {id}
  class="sc-textarea"
  bind:value
  {placeholder}
  {name}
  {rows}
  {required}
  {disabled}
  {readonly}
  {maxlength}
  aria-invalid={invalid || undefined}
  aria-describedby={describedBy}
  {oninput}
></textarea>
