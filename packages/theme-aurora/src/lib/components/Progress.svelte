<script lang="ts">
  import { cx } from '../utils';

  let {
    value,
    max = 100,
    label,
    tone = 'accent',
    showValue = false,
  }: {
    value: number;
    max?: number;
    label?: string;
    tone?: 'accent' | 'success' | 'warning' | 'danger';
    showValue?: boolean;
  } = $props();

  const percent = $derived(Math.max(0, Math.min(100, max === 0 ? 0 : (value / max) * 100)));
</script>

<div class={cx('sc-progress', tone !== 'accent' && `sc-progress--${tone}`)}>
  <div
    class="sc-progress__bar"
    role="progressbar"
    aria-valuenow={Math.round(value)}
    aria-valuemin={0}
    aria-valuemax={max}
    aria-label={label ?? 'Progres'}
    style="width:{percent}%"
  ></div>
</div>
{#if showValue}
  <p class="sc-field__hint">{Math.round(percent)}% dari {max}</p>
{/if}
