<script lang="ts">
  import Icon from './Icon.svelte';
  import type { IconName } from './Icon.svelte';

  export interface CommandItem {
    id: string;
    label: string;
    group?: string;
    hint?: string;
    icon?: IconName;
    keywords?: string;
    onSelect?: () => void;
  }

  let {
    open = $bindable(false),
    items,
    placeholder = 'Cari halaman, aksi, atau pengaturan…',
    label = 'Command palette',
  }: {
    open?: boolean;
    items: CommandItem[];
    placeholder?: string;
    label?: string;
  } = $props();

  let query = $state('');
  let cursor = $state(0);
  let input = $state<HTMLInputElement | null>(null);

  const results = $derived.by(() => {
    const needle = query.trim().toLowerCase();
    if (needle === '') {
      return items;
    }

    return items.filter((item) =>
      `${item.label} ${item.group ?? ''} ${item.keywords ?? ''}`.toLowerCase().includes(needle),
    );
  });

  const grouped = $derived.by(() => {
    const map = new Map<string, CommandItem[]>();
    for (const item of results) {
      const group = item.group ?? 'Umum';
      map.set(group, [...(map.get(group) ?? []), item]);
    }
    return [...map.entries()];
  });

  $effect(() => {
    if (open) {
      query = '';
      cursor = 0;
      input?.focus();
    }
  });

  $effect(() => {
    cursor = 0;
  });

  function choose(item: CommandItem): void {
    item.onSelect?.();
    open = false;
  }

  function onkeydown(event: KeyboardEvent): void {
    if (!open) {
      return;
    }

    if (event.key === 'Escape') {
      open = false;
    } else if (event.key === 'ArrowDown') {
      event.preventDefault();
      cursor = Math.min(cursor + 1, results.length - 1);
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      cursor = Math.max(cursor - 1, 0);
    } else if (event.key === 'Enter') {
      event.preventDefault();
      const item = results[cursor];
      if (item) {
        choose(item);
      }
    }
  }
</script>

<svelte:window onkeydown={onkeydown} />

{#if open}
  <div
    class="sc-overlay sc-overlay--center"
    role="presentation"
    style="align-items:flex-start;padding-top:12vh"
    onclick={(event) => { if (event.target === event.currentTarget) open = false; }}
  >
    <div class="sc-command" role="dialog" aria-modal="true" aria-label={label}>
      <div class="sc-command__search">
        <Icon name="search" size={18} />
        <input
          class="sc-command__input"
          type="search"
          {placeholder}
          aria-label={placeholder}
          bind:value={query}
          bind:this={input}
        />
        <span class="sc-kbd">Esc</span>
      </div>

      {#if results.length === 0}
        <p class="sc-command__empty">Tidak ada hasil untuk “{query}”.</p>
      {:else}
        <ul class="sc-command__list" role="listbox" aria-label="Hasil">
          {#each grouped as [group, groupItems] (group)}
            <li role="presentation">
              <div class="sc-menu__label">{group}</div>
              <ul style="margin:0;padding:0;list-style:none">
                {#each groupItems as item (item.id)}
                  {@const index = results.indexOf(item)}
                  <li
                    class="sc-command__item"
                    role="option"
                    tabindex="-1"
                    aria-selected={index === cursor}
                    onmouseenter={() => (cursor = index)}
                    onclick={() => choose(item)}
                    onkeydown={(event) => {
                      if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        choose(item);
                      }
                    }}
                  >
                    {#if item.icon}<Icon name={item.icon} size={16} />{/if}
                    <span>{item.label}</span>
                    {#if item.hint}<small>{item.hint}</small>{/if}
                  </li>
                {/each}
              </ul>
            </li>
          {/each}
        </ul>
      {/if}
    </div>
  </div>
{/if}
