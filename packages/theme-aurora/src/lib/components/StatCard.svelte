<script lang="ts">
  import type { Snippet } from 'svelte';
  import Card from './Card.svelte';
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';
  import { cx, formatNumber } from '../utils';

  let {
    label,
    value,
    delta,
    deltaLabel,
    icon,
    footer,
  }: {
    label: string;
    value: number | string;
    delta?: number;
    deltaLabel?: string;
    icon?: IconName;
    footer?: Snippet;
  } = $props();

  const display = $derived(typeof value === 'number' ? formatNumber(value) : value);
  const up = $derived((delta ?? 0) >= 0);
</script>

<Card>
  <div class="sc-stat">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem">
      <span class="sc-stat__label">{label}</span>
      {#if icon}
        <span style="color:var(--sc-color-accent)"><Icon name={icon} size={18} /></span>
      {/if}
    </div>
    <span class="sc-stat__value">{display}</span>
    {#if delta !== undefined}
      <span class="sc-stat__meta">
        <span class={cx('sc-trend', up ? 'sc-trend--up' : 'sc-trend--down')}>
          <Icon name={up ? 'trending-up' : 'trending-down'} size={14} />
          {Math.abs(delta)}%
        </span>
        {deltaLabel ?? 'dibanding periode lalu'}
      </span>
    {/if}
    {#if footer}{@render footer()}{/if}
  </div>
</Card>
