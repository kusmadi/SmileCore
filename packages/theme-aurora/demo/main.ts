import { mount } from 'svelte';
import '../src/styles/aurora.css';
import './demo.css';
import App from './App.svelte';
import { theme } from '../src/lib/theme.svelte';

theme.start();

const target = document.getElementById('app');

if (target === null) {
  throw new Error('Elemen #app tidak ditemukan.');
}

mount(App, { target });
