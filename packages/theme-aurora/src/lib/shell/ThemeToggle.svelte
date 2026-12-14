<script lang="ts">
  import Icon from '../components/Icon.svelte';
  import { theme } from '../theme.svelte';

  let { compact = false }: { compact?: boolean } = $props();

  $effect(() => {
    if (!theme.started) {
      theme.start();
    }
  });

  const labels: Record<string, string> = {
    light: 'Mode terang',
    dark: 'Mode gelap',
    system: 'Ikuti sistem',
  };

  const icons = { light: 'sun', dark: 'moon', system: 'monitor' } as const;
  const next = $derived(
    theme.mode === 'light' ? 'Mode gelap' : theme.mode === 'dark' ? 'Ikuti sistem' : 'Mode terang',
  );
</script>

<button
  type="button"
  class="sc-topbar__icon-btn"
  aria-label={`Tema: ${labels[theme.mode]}. Ganti ke ${next}`}
  title={`${labels[theme.mode]} — klik untuk ${next.toLowerCase()}`}
  onclick={() => theme.cycle()}
>
  <Icon name={icons[theme.mode]} size={18} />
  {#if !compact}<span class="sc-visually-hidden">{labels[theme.mode]}</span>{/if}
</button>
