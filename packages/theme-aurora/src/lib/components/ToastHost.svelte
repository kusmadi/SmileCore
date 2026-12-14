<script lang="ts">
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';
  import { toasts } from '../notifications.svelte';

  const icons: Record<string, IconName> = {
    info: 'info',
    success: 'check-circle',
    warning: 'alert-triangle',
    danger: 'alert-circle',
  };
</script>

<div class="sc-toast-host" aria-live="polite" aria-atomic="false">
  {#each toasts.items as toast (toast.id)}
    <div class="sc-toast sc-toast--{toast.tone}" role="status">
      <Icon name={icons[toast.tone]} size={18} />
      <div class="sc-toast__content">
        <p class="sc-toast__title">{toast.title}</p>
        {#if toast.message}<p class="sc-toast__message">{toast.message}</p>{/if}
      </div>
      <button
        type="button"
        class="sc-btn sc-btn--ghost sc-btn--icon sc-btn--sm"
        aria-label="Tutup notifikasi"
        onclick={() => toasts.dismiss(toast.id)}
      >
        <Icon name="x" size={14} />
      </button>
    </div>
  {/each}
</div>
