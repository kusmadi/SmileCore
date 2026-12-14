<script lang="ts">
  let {
    id,
    checked = $bindable(false),
    label,
    description,
    name,
    disabled = false,
    onchange,
  }: {
    id?: string;
    checked?: boolean;
    label: string;
    description?: string;
    name?: string;
    disabled?: boolean;
    onchange?: (event: Event) => void;
  } = $props();
</script>

<label class="sc-switch" for={id}>
  <input id={id} type="checkbox" role="switch" bind:checked {name} {disabled} {onchange} />
  <span class="sc-switch__track" aria-hidden="true"><span class="sc-switch__thumb"></span></span>
  <span class="sc-check__text">
    <span>{label}</span>
    {#if description}<span class="sc-check__description">{description}</span>{/if}
  </span>
</label>
