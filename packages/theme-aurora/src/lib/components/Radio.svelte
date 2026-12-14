<script lang="ts">
  let {
    id,
    value = $bindable(''),
    options,
    name,
    legend,
    disabled = false,
    inline = false,
    onchange,
  }: {
    id?: string;
    value?: string;
    options: Array<{ value: string; label: string; description?: string; disabled?: boolean }>;
    name?: string;
    legend?: string;
    disabled?: boolean;
    inline?: boolean;
    onchange?: (event: Event) => void;
  } = $props();
</script>

<div class="sc-field" role="radiogroup" aria-labelledby={legend ? `${id}-legend` : undefined}>
  {#if legend}
    <span class="sc-field__label" id={`${id}-legend`}>{legend}</span>
  {/if}
  <div style={inline ? 'display:flex;flex-wrap:wrap;gap:1rem' : 'display:flex;flex-direction:column;gap:.5rem'}>
    {#each options as option, index (option.value)}
      <label class="sc-check" for={`${id}-${index}`}>
        <input
          id={`${id}-${index}`}
          type="radio"
          {name}
          value={option.value}
          bind:group={value}
          {disabled}
          onchange={option.disabled ? undefined : onchange}
        />
        <span class="sc-check__text">
          <span>{option.label}</span>
          {#if option.description}<span class="sc-check__description">{option.description}</span>{/if}
        </span>
      </label>
    {/each}
  </div>
</div>
