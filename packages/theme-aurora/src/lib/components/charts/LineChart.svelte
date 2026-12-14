<script lang="ts">
  export interface LineSeries {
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
    area = true,
  }: {
    data: Array<Record<string, string | number>>;
    series: LineSeries[];
    xKey?: string;
    height?: number;
    title?: string;
    formatValue?: (value: number) => string;
    area?: boolean;
  } = $props();

  const width = 640;
  const padding = { top: 16, right: 16, bottom: 28, left: 44 };
  const palette = ['var(--sc-color-accent)', 'var(--sc-color-violet)', 'var(--sc-color-cyan)', 'var(--sc-color-success)'];

  const values = $derived(data.flatMap((row) => series.map((entry) => Number(row[entry.key] ?? 0))));
  const maxValue = $derived(Math.max(1, ...values));
  const minValue = $derived(Math.min(0, ...values));
  const plotWidth = $derived(width - padding.left - padding.right);
  const plotHeight = $derived(height - padding.top - padding.bottom);

  const x = (index: number): number =>
    padding.left + (data.length <= 1 ? plotWidth / 2 : (index / (data.length - 1)) * plotWidth);

  const y = (value: number): number =>
    padding.top + plotHeight - ((value - minValue) / (maxValue - minValue || 1)) * plotHeight;

  const color = (entry: LineSeries, index: number): string => entry.color ?? palette[index % palette.length];

  function linePath(key: string): string {
    return data
      .map((row, index) => `${index === 0 ? 'M' : 'L'}${x(index).toFixed(1)},${y(Number(row[key] ?? 0)).toFixed(1)}`)
      .join(' ');
  }

  function areaPath(key: string): string {
    const line = linePath(key);
    if (line === '') {
      return '';
    }

    return `${line} L${x(data.length - 1).toFixed(1)},${y(minValue).toFixed(1)} L${x(0).toFixed(1)},${y(minValue).toFixed(1)} Z`;
  }

  const ticks = $derived([0, 0.25, 0.5, 0.75, 1].map((ratio) => minValue + (maxValue - minValue) * ratio));
  const summary = $derived(
    `${title ?? 'Grafik garis'}: ${data.length} titik, ${series.map((entry) => entry.label).join(', ')}. Nilai tertinggi ${formatValue(maxValue)}.`,
  );
</script>

<figure style="margin:0;display:flex;flex-direction:column;gap:.75rem">
  <svg class="sc-chart" viewBox="0 0 {width} {height}" role="img" aria-label={summary} preserveAspectRatio="xMidYMid meet">
    <title>{title ?? 'Grafik garis'}</title>

    <g class="sc-chart__grid">
      {#each ticks as tick (tick)}
        <line x1={padding.left} x2={width - padding.right} y1={y(tick)} y2={y(tick)} />
        <text class="sc-chart__axis" x={padding.left - 8} y={y(tick) + 4} text-anchor="end">{formatValue(Math.round(tick))}</text>
      {/each}
    </g>

    {#each series as entry, index (entry.key)}
      {#if area && series.length === 1}
        <path class="sc-chart__area" d={areaPath(entry.key)} fill={color(entry, index)} />
      {/if}
      <path class="sc-chart__line" d={linePath(entry.key)} stroke={color(entry, index)} />
      {#each data as row, pointIndex (pointIndex)}
        <circle cx={x(pointIndex)} cy={y(Number(row[entry.key] ?? 0))} r="3" fill={color(entry, index)}>
          <title>{row[xKey]}: {formatValue(Number(row[entry.key] ?? 0))}</title>
        </circle>
      {/each}
    {/each}

    <g class="sc-chart__axis">
      {#each data as row, index (index)}
        {#if data.length <= 8 || index % Math.ceil(data.length / 6) === 0}
          <text x={x(index)} y={height - 8} text-anchor="middle">{row[xKey]}</text>
        {/if}
      {/each}
    </g>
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
