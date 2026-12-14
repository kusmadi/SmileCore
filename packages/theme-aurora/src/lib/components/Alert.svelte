<script lang="ts">
  import type { Snippet } from 'svelte';
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';
  import { cx } from '../utils';

  let {
    tone = 'info',
    title,
    dismissible = false,
    ondismiss,
    children,
  }: {
    tone?: 'info' | 'success' | 'warning' | 'danger';
    title?: string;
    dismissible?: boolean;
    ondismiss?: () => void;
    children?: Snippet;
  } = $props();

  const icons: Record<string, IconName> = {
    info: 'info',
    success: 'check-circle',
    warning: 'alert-triangle',
    danger: 'alert-circle',
  };
</script>

<div class={cx('sc-alert', tone !== 'info' && `sc-alert--${tone}`)} role={tone === 'danger' ? 'alert' : 'status'}>
  <Icon name={icons[tone]} size={18} />
  <div style="flex:1">
    {#if title}<p class="sc-alert__title">{title}</p>{/if}
    {#if children}<div class="sc-alert__body">{@render children()}</div>{/if}
  </div>
  {#if dismissible}
    <button type="button" class="sc-btn sc-btn--ghost sc-btn--icon sc-btn--sm" aria-label="Tutup notifikasi" onclick={ondismiss}>
      <Icon name="x" size={14} />
    </button>
  {/if}
</div>
