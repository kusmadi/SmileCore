<script lang="ts">
  import Badge from '../components/Badge.svelte';
  import Icon from '../components/Icon.svelte';
  import { notifications } from '../notifications.svelte';
  import { formatRelative } from '../utils';

  let {
    emptyTitle = 'Tidak ada notifikasi',
    label = 'Notifikasi',
    onopen,
  }: {
    emptyTitle?: string;
    label?: string;
    onopen?: () => void;
  } = $props();

  let open = $state(false);
  let wrap = $state<HTMLDivElement | null>(null);

  function toggle(): void {
    open = !open;
    if (open) {
      onopen?.();
    }
  }

  function onwindowclick(event: MouseEvent): void {
    if (open && wrap !== null && !wrap.contains(event.target as Node)) {
      open = false;
    }
  }

  function onkeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open) {
      open = false;
    }
  }
</script>

<svelte:window onclick={onwindowclick} onkeydown={onkeydown} />

<div class="sc-notifications-wrap" bind:this={wrap}>
  <button
    type="button"
    class="sc-topbar__icon-btn"
    aria-label={notifications.unread > 0 ? `${label}, ${notifications.unread} belum dibaca` : label}
    aria-expanded={open}
    aria-haspopup="dialog"
    onclick={toggle}
  >
    <Icon name="bell" size={18} />
    {#if notifications.unread > 0}<span class="sc-topbar__dot" aria-hidden="true"></span>{/if}
  </button>

  {#if open}
    <div class="sc-notifications" role="dialog" aria-label={label} style="position:absolute;right:0;top:calc(100% + .5rem);z-index:var(--sc-z-dialog)">
      <div class="sc-notifications__header">
        <span>{label}</span>
        <div style="display:flex;align-items:center;gap:.5rem">
          {#if notifications.unread > 0}<Badge tone="accent">{notifications.unread} baru</Badge>{/if}
          <button
            type="button"
            class="sc-btn sc-btn--ghost sc-btn--sm"
            onclick={() => notifications.markAllRead()}
          >
            Tandai dibaca
          </button>
        </div>
      </div>

      {#if notifications.items.length === 0}
        <p class="sc-command__empty">{emptyTitle}</p>
      {:else}
        <ul class="sc-notifications__list">
          {#each notifications.items as item (item.id)}
            <li>
              <button
                type="button"
                class="sc-notification"
                class:sc-notification--unread={item.read !== true}
                onclick={() => {
                  notifications.markRead(item.id);
                  if (item.href) {
                    window.location.href = item.href;
                  }
                }}
              >
                <Icon name={item.tone === 'danger' ? 'alert-circle' : item.tone === 'success' ? 'check-circle' : 'info'} size={18} />
                <span class="sc-notification__title" style="flex:1">
                  {item.title}
                  <span class="sc-notification__meta" style="display:block">
                    {item.body ?? ''}
                    {#if item.body} · {/if}{formatRelative(item.time)}
                  </span>
                </span>
              </button>
            </li>
          {/each}
        </ul>
      {/if}
    </div>
  {/if}
</div>
