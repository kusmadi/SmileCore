<script lang="ts">
  let {
    data,
    size = 180,
    thickness = 18,
    title,
    formatValue = (value: number) => String(value),
  }: {
    data: Array<{ label: string; value: number; color?: string }>;
    size?: number;
    thickness?: number;
    title?: string;
    formatValue?: (value: number) => string;
  } = $props();

  const palette = ['var(--sc-color-accent)', 'var(--sc-color-violet)', 'var(--sc-color-cyan)', 'var(--sc-color-success)', 'var(--sc-color-warning)'];
  const total = $derived(data.reduce((sum, item) => sum + Math.max(0, item.value), 0));
  const radius = $derived((size - thickness) / 2);
  const circumference = $derived(2 * Math.PI * radius);

  const segments = $derived.by(() => {
    let offset = 0;
    return data.map((item, index) => {
      const fraction = total === 0 ? 0 : Math.max(0, item.value) / total;
      const segment = {
        ...item,
        color: item.color ?? palette[index % palette.length],
        dash: fraction * circumference,
        offset,
      };
      offset += fraction * circumference;
      return segment;
    });
  });

  const summary = $derived(
    `${title ?? 'Diagram donat'}: total ${formatValue(total)}. ${data.map((item) => `${item.label} ${formatValue(item.value)}`).join(', ')}.`,
  );
</script>

<figure style="margin:0;display:flex;flex-wrap:wrap;align-items:center;gap:1.25rem">
  <svg width={size} height={size} viewBox="0 0 {size} {size}" role="img" aria-label={summary}>
    <title>{title ?? 'Diagram donat'}</title>
    <g transform="rotate(-90 {size / 2} {size / 2})">
      <circle cx={size / 2} cy={size / 2} r={radius} fill="none" stroke="var(--sc-color-surface-3)" stroke-width={thickness} />
      {#each segments as segment (segment.label)}
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          fill="none"
          stroke={segment.color}
          stroke-width={thickness}
          stroke-dasharray="{segment.dash} {circumference - segment.dash}"
          stroke-dashoffset={-segment.offset}
          stroke-linecap="butt"
        >
          <title>{segment.label}: {formatValue(segment.value)}</title>
        </circle>
      {/each}
    </g>
    <text x="50%" y="47%" text-anchor="middle" fill="var(--sc-color-text)" font-size="20" font-weight="600" font-family="var(--sc-font-sans)">
      {formatValue(total)}
    </text>
    <text x="50%" y="58%" text-anchor="middle" fill="var(--sc-color-text-muted)" font-size="11" font-family="var(--sc-font-sans)">
      Total
    </text>
  </svg>

  <figcaption>
    <ul class="sc-chart__legend" style="flex-direction:column;align-items:flex-start">
      {#each segments as segment (segment.label)}
        <li>
          <span class="sc-chart__swatch" style="background:{segment.color}"></span>
          {segment.label} · {formatValue(segment.value)} ({total === 0 ? 0 : Math.round((segment.value / total) * 100)}%)
        </li>
      {/each}
    </ul>
  </figcaption>
</figure>
