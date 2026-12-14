<script lang="ts">
  export interface BarSeries {
    key: string;
    label: string;
    color?: string;
  }

  let {
    data,
    series,
    xKey = 'label',
    height = 220,
    title,
    formatValue = (value: number) => String(value),
  }: {
    data: Array<Record<string, string | number>>;
    series: BarSeries[];
    xKey?: string;
    height?: number;
    title?: string;
    formatValue?: (value: number) => string;
  } = $props();

  const width = 640;
  const padding = { top: 16, right: 16, bottom: 28, left: 44 };
  const palette = ['var(--sc-color-accent)', 'var(--sc-color-violet)', 'var(--sc-color-cyan)'];

  const values = $derived(data.flatMap((row) => series.map((entry) => Number(row[entry.key] ?? 0))));
  const maxValue = $derived(Math.max(1, ...values));
  const plotWidth = $derived(width - padding.left - padding.right);
  const plotHeight = $derived(height - padding.top - padding.bottom);
  const groupWidth = $derived(data.length === 0 ? plotWidth : plotWidth / data.length);
  const barWidth = $derived(Math.min(28, (groupWidth * 0.66) / Math.max(1, series.length)));

  const y = (value: number): number => padding.top + plotHeight - (value / maxValue) * plotHeight;
  const color = (entry: BarSeries, index: number): string => entry.color ?? palette[index % palette.length];
  const ticks = $derived([0, 0.25, 0.5, 0.75, 1].map((ratio) => maxValue * ratio));
  const summary = $derived(
    `${title ?? 'Grafik batang'}: ${data.length} kategori, ${series.map((entry) => entry.label).join(', ')}. Nilai tertinggi ${formatValue(maxValue)}.`,
  );
</script>

<figure style="margin:0;display:flex;flex-direction:column;gap:.75rem">
  <svg class="sc-chart" viewBox="0 0 {width} {height}" role="img" aria-label={summary} preserveAspectRatio="xMidYMid meet">
    <title>{title ?? 'Grafik batang'}</title>

    <g class="sc-chart__grid">
      {#each ticks as tick (tick)}
        <line x1={padding.left} x2={width - padding.right} y1={y(tick)} y2={y(tick)} />
        <text class="sc-chart__axis" x={padding.left - 8} y={y(tick) + 4} text-anchor="end">{formatValue(Math.round(tick))}</text>
      {/each}
    </g>

    {#each data as row, index (index)}
      {@const groupStart = padding.left + index * groupWidth + (groupWidth - barWidth * series.length) / 2}
      {#each series as entry, seriesIndex (entry.key)}
        <rect
          class="sc-chart__bar"
          x={groupStart + seriesIndex * barWidth}
          y={y(Number(row[entry.key] ?? 0))}
          width={Math.max(2, barWidth - 2)}
          height={Math.max(0, padding.top + plotHeight - y(Number(row[entry.key] ?? 0)))}
          rx="3"
          fill={color(entry, seriesIndex)}
        >
          <title>{row[xKey]} — {entry.label}: {formatValue(Number(row[entry.key] ?? 0))}</title>
        </rect>
      {/each}
      <text class="sc-chart__axis" x={padding.left + index * groupWidth + groupWidth / 2} y={height - 8} text-anchor="middle">
        {row[xKey]}
      </text>
    {/each}
  </svg>

  {#if series.length > 1}
    <figcaption>
      <ul class="sc-chart__legend">
        {#each series as entry, index (entry.key)}
          <li><span class="sc-chart__swatch" style="background:{color(entry, index)}"></span>{entry.label}</li>
        {/each}
      </ul>
    </figcaption>
  {/if}
</figure>
