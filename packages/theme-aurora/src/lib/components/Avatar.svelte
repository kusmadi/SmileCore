<script lang="ts">
  import { cx } from '../utils';

  let {
    name,
    src,
    size = 'md',
    alt,
  }: {
    name: string;
    src?: string;
    size?: 'sm' | 'md' | 'lg';
    alt?: string;
  } = $props();

  const initials = $derived(
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part.charAt(0).toUpperCase())
      .join(''),
  );
</script>

<span class={cx('sc-avatar', size !== 'md' && `sc-avatar--${size}`)}>
  {#if src}
    <img {src} alt={alt ?? name} />
  {:else}
    <span aria-hidden="true">{initials}</span>
    <span class="sc-visually-hidden">{alt ?? name}</span>
  {/if}
</span>
