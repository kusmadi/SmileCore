<script lang="ts">
  import { untrack } from 'svelte';
  import type { Snippet } from 'svelte';
  import Badge from './Badge.svelte';
  import Button from './Button.svelte';
  import EmptyState from './EmptyState.svelte';
  import Icon from './Icon.svelte';
  import Pagination from './Pagination.svelte';
  import Skeleton from './Skeleton.svelte';

  export type Row = Record<string, unknown>;

  export interface Column {
    key: string;
    header: string;
    sortable?: boolean;
    align?: 'left' | 'right' | 'center';
    /** Show the column initially; users can still toggle it. */
    visible?: boolean;
    width?: string;
    format?: (row: Row) => string | number;
    badge?: (row: Row) => 'neutral' | 'accent' | 'success' | 'warning' | 'danger' | null;
  }

  let {
    columns,
    rows,
    caption,
    label,
    selectable = false,
    searchable = true,
    searchPlaceholder = 'Cari…',
    pageSize = 8,
    loading = false,
    emptyTitle = 'Belum ada data',
    emptyDescription,
    exportFilename,
    rowKey,
    toolbar,
    bulkActions,
    toolbarEnd,
    onRowClick,
    onsort,
    rowActions,
    showFooter = true,
  }: {
    columns: Column[];
    rows: Row[];
    caption?: string;
    label?: string;
    selectable?: boolean;
    searchable?: boolean;
    searchPlaceholder?: string;
    pageSize?: number;
    loading?: boolean;
    emptyTitle?: string;
    emptyDescription?: string;
    exportFilename?: string;
    rowKey?: (row: Row, index: number) => string;
    toolbar?: Snippet;
    bulkActions?: Snippet<[Row[]]>;
    toolbarEnd?: Snippet;
    onRowClick?: (row: Row) => void;
    /** Server-side sorting hook: called with the next direction instead of sorting locally. */
    onsort?: (key: string, direction: 'asc' | 'desc') => void;
    /** Extra cell at the end of every row, e.g. detail/edit/delete buttons. */
    rowActions?: Snippet<[Row]>;
    /** Hide the built-in footer when pagination is handled by the server. */
    showFooter?: boolean;
  } = $props();

  let query = $state('');
  let sortKey = $state<string | null>(null);
  let sortDirection = $state<'asc' | 'desc'>('asc');
  let page = $state(1);
  let hidden = $state<string[]>(
    untrack(() => columns.filter((column) => column.visible === false).map((column) => column.key)),
  );
  let selected = $state<string[]>([]);

  const keyOf = $derived((row: Row, index: number) => (rowKey ? rowKey(row, index) : String(row.id ?? index)));

  const visibleColumns = $derived(columns.filter((column) => !hidden.includes(column.key)));

  const filtered = $derived.by(() => {
    const needle = query.trim().toLowerCase();
    if (needle === '') {
      return rows;
    }

    return rows.filter((row) =>
      columns.some((column) => {
        const value = column.format ? column.format(row) : row[column.key];
        return String(value ?? '').toLowerCase().includes(needle);
      }),
    );
  });

  const sorted = $derived.by(() => {
    if (sortKey === null) {
      return filtered;
    }

    const column = columns.find((candidate) => candidate.key === sortKey);
    if (!column) {
      return filtered;
    }

    const direction = sortDirection === 'asc' ? 1 : -1;

    return [...filtered].sort((left, right) => {
      const a = column.format ? column.format(left) : left[column.key];
      const b = column.format ? column.format(right) : right[column.key];

      if (typeof a === 'number' && typeof b === 'number') {
        return (a - b) * direction;
      }

      return String(a ?? '').localeCompare(String(b ?? ''), 'id', { numeric: true }) * direction;
    });
  });

  const pages = $derived(Math.max(1, Math.ceil(sorted.length / pageSize)));
  const pageRows = $derived(sorted.slice((page - 1) * pageSize, page * pageSize));
  const selectedRows = $derived(rows.filter((row, index) => selected.includes(keyOf(row, index))));
  const allOnPageSelected = $derived(
    pageRows.length > 0 && pageRows.every((row) => selected.includes(keyOf(row, rows.indexOf(row)))),
  );

  $effect(() => {
    if (page > pages) {
      page = pages;
    }
  });

  $effect(() => {
    // Reset the pager whenever a new filter narrows the result set.
    query;
    page = 1;
  });

  function cellValue(row: Row, column: Column): string {
    const value = column.format ? column.format(row) : row[column.key];
    return value === null || value === undefined ? '' : String(value);
  }

  function sort(column: Column): void {
    if (!column.sortable) {
      return;
    }

    if (sortKey === column.key) {
      sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      sortKey = column.key;
      sortDirection = 'asc';
    }

    onsort?.(column.key, sortDirection);
  }

  function toggleRow(row: Row, index: number): void {
    const key = keyOf(row, index);
    selected = selected.includes(key) ? selected.filter((item) => item !== key) : [...selected, key];
  }

  function togglePage(): void {
    const keys = pageRows.map((row) => keyOf(row, rows.indexOf(row)));

    selected = allOnPageSelected
      ? selected.filter((key) => !keys.includes(key))
      : [...new Set([...selected, ...keys])];
  }

  function toggleColumn(key: string): void {
    hidden = hidden.includes(key) ? hidden.filter((item) => item !== key) : [...hidden, key];
  }

  function exportCsv(): void {
    if (typeof document === 'undefined') {
      return;
    }

    const escape = (value: string): string => `"${value.replace(/"/g, '""')}"`;
    const lines = [
      visibleColumns.map((column) => escape(column.header)).join(','),
      ...sorted.map((row) => visibleColumns.map((column) => escape(cellValue(row, column))).join(',')),
    ];

    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = `${exportFilename ?? 'export'}.csv`;
    anchor.click();
    URL.revokeObjectURL(url);
  }
</script>

<div style="display:flex;flex-direction:column;gap:.75rem">
  {#if searchable || toolbar || exportFilename}
    <div class="sc-table__toolbar">
      {#if searchable}
        <label class="sc-visually-hidden" for="sc-table-search">{searchPlaceholder}</label>
        <div style="position:relative;min-width:12rem">
          <span style="position:absolute;left:.6rem;top:50%;transform:translateY(-50%);color:var(--sc-color-text-muted)" aria-hidden="true">
            <Icon name="search" size={14} />
          </span>
          <input
            id="sc-table-search"
            class="sc-input sc-input--sm"
            type="search"
            style="padding-left:2rem"
            placeholder={searchPlaceholder}
            bind:value={query}
          />
        </div>
      {/if}

      {@render toolbar?.()}
      <span class="sc-table__toolbar-spacer"></span>

      {#if selected.length > 0 && bulkActions}
        {@render bulkActions(selectedRows)}
      {/if}

      {@render toolbarEnd?.()}

      <details class="sc-menu">
        <summary class="sc-btn sc-btn--secondary sc-btn--sm" style="list-style:none" aria-label="Atur kolom">
          <Icon name="columns" size={14} /> Kolom
        </summary>
        <div class="sc-menu__panel" role="group" aria-label="Visibilitas kolom">
          {#each columns as column (column.key)}
            <label class="sc-check" style="padding:.35rem .5rem">
              <input
                type="checkbox"
                checked={!hidden.includes(column.key)}
                onchange={() => toggleColumn(column.key)}
              />
              <span>{column.header}</span>
            </label>
          {/each}
        </div>
      </details>

      {#if exportFilename}
        <Button variant="secondary" size="sm" onclick={exportCsv}>
          <Icon name="download" size={14} /> Ekspor CSV
        </Button>
      {/if}
    </div>
  {/if}

  {#if loading}
    <div class="sc-table-wrap" style="padding:1rem">
      <Skeleton lines={5} height="1.6rem" label="Memuat tabel" />
    </div>
  {:else if sorted.length === 0}
    <div class="sc-table-wrap">
      <EmptyState title={emptyTitle} description={emptyDescription} icon="search" />
    </div>
  {:else}
    <div class="sc-table-wrap">
      <table class="sc-table" aria-label={label ?? caption ?? 'Tabel data'}>
        {#if caption}<caption>{caption}</caption>{/if}
        <thead>
          <tr>
            {#if selectable}
              <th style="width:2.5rem">
                <input
                  type="checkbox"
                  checked={allOnPageSelected}
                  aria-label="Pilih semua baris di halaman ini"
                  onchange={togglePage}
                />
              </th>
            {/if}
            {#each visibleColumns as column (column.key)}
              <th
                scope="col"
                style="width:{column.width ?? 'auto'};text-align:{column.align ?? 'left'}"
                aria-sort={sortKey === column.key ? (sortDirection === 'asc' ? 'ascending' : 'descending') : undefined}
              >
                {#if column.sortable}
                  <button type="button" class="sc-table__sort" onclick={() => sort(column)}>
                    {column.header}
                    <Icon
                      name={sortKey === column.key && sortDirection === 'desc' ? 'arrow-down' : 'arrow-up'}
                      size={12}
                    />
                  </button>
                {:else}
                  {column.header}
                {/if}
              </th>
            {/each}
            {#if rowActions}
              <th scope="col" style="width:1%"><span class="sc-visually-hidden">Aksi</span></th>
            {/if}
          </tr>
        </thead>
        <tbody>
          {#each pageRows as row, index (keyOf(row, index))}
            {@const rowId = keyOf(row, index)}
            <tr
              aria-selected={selectable ? selected.includes(rowId) : undefined}
              onclick={() => onRowClick?.(row)}
              style={onRowClick ? 'cursor:pointer' : undefined}
            >
              {#if selectable}
                <td>
                  <input
                    type="checkbox"
                    checked={selected.includes(rowId)}
                    aria-label={`Pilih baris ${rowId}`}
                    onclick={(event) => event.stopPropagation()}
                    onchange={() => toggleRow(row, rows.indexOf(row))}
                  />
                </td>
              {/if}
              {#each visibleColumns as column (column.key)}
                {@const tone = column.badge?.(row) ?? null}
                <td style="text-align:{column.align ?? 'left'}">
                  {#if tone}
                    <Badge {tone}>{cellValue(row, column)}</Badge>
                  {:else}
                    {cellValue(row, column)}
                  {/if}
                </td>
              {/each}
              {#if rowActions}
                <!-- Aksi baris tidak boleh ikut memicu onRowClick (mis. navigasi detail). -->
                <td style="text-align:right" onclick={(event) => event.stopPropagation()}>{@render rowActions(row)}</td>
              {/if}
            </tr>
          {/each}
        </tbody>
      </table>
    </div>

    {#if showFooter}
    <div class="sc-table__footer">
      <span>
        Menampilkan {Math.min((page - 1) * pageSize + 1, sorted.length)}–{Math.min(page * pageSize, sorted.length)}
        dari {sorted.length} baris
        {#if selected.length > 0} · {selected.length} dipilih{/if}
      </span>
      {#if pages > 1}
        <Pagination bind:page pages={pages} />
      {/if}
    </div>
    {/if}
  {/if}
</div>
