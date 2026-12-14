<script lang="ts">
  let {
    id,
    checked = $bindable(false),
    label,
    description,
    name,
    value,
    disabled = false,
    required = false,
    onchange,
  }: {
    id?: string;
    checked?: boolean;
    label: string;
    description?: string;
    name?: string;
    value?: string;
    disabled?: boolean;
    required?: boolean;
    onchange?: (event: Event) => void;
  } = $props();
</script>

<label class="sc-check" for={id}>
  <input
    {id}
    type="checkbox"
    bind:checked
    {name}
    {value}
    {disabled}
    {required}
    {onchange}
  />
  <span class="sc-check__text">
    <span>{label}</span>
    {#if description}<span class="sc-check__description">{description}</span>{/if}
  </span>
</label>
