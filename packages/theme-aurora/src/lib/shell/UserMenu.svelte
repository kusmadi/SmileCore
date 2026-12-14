<script lang="ts">
  import Avatar from '../components/Avatar.svelte';
  import Dropdown from '../components/Dropdown.svelte';
  import type { MenuItem } from '../components/Dropdown.svelte';
  import type { ShellUser } from '../nav';

  let {
    user,
    items,
    profileHref = '/profile',
    logoutHref = '/logout',
    onLogout,
  }: {
    user: ShellUser;
    items?: Array<MenuItem | 'separator' | { heading: string }>;
    profileHref?: string;
    logoutHref?: string;
    onLogout?: () => void;
  } = $props();

  const menu = $derived<Array<MenuItem | 'separator' | { heading: string }>>(
    items ?? [
      { heading: user.email ?? user.name },
      { label: 'Profil saya', icon: 'users', href: profileHref },
      { label: 'Pengaturan', icon: 'settings', href: '/settings' },
      'separator',
      { label: 'Keluar', icon: 'log-out', danger: true, onSelect: onLogout, href: onLogout ? undefined : logoutHref },
    ],
  );
</script>

<Dropdown label={`Menu pengguna: ${user.name}`} items={menu}>
  {#snippet trigger()}
    <span style="display:inline-flex;align-items:center;gap:.5rem">
      <Avatar name={user.name} src={user.avatar} size="sm" />
      <span style="display:none" class="sc-user-menu__name">{user.name}</span>
    </span>
  {/snippet}
</Dropdown>
