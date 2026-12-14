#!/usr/bin/env node
/**
 * Builds CSS custom properties from tokens/aurora.tokens.json.
 *
 * The JSON file is the single source of truth: dist/tokens.css and
 * dist/aurora.tokens.json are generated, never hand-edited. `--check` exits
 * with 1 when the committed output is stale (used by CI and PHPUnit).
 */
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const tokensPath = new URL('../tokens/aurora.tokens.json', import.meta.url);
const distDir = new URL('../dist/', import.meta.url);
const cssPath = new URL('tokens.css', distDir);
const jsonPath = new URL('aurora.tokens.json', distDir);
// Also written next to the component stylesheet so `@import './tokens.css'`
// resolves for both the Vite dev server and the library build.
const srcCssPath = new URL('../src/styles/tokens.css', import.meta.url);

const tokens = JSON.parse(readFileSync(tokensPath, 'utf8'));
const check = process.argv.includes('--check');

const vars = (entries, path = []) =>
  Object.entries(entries).flatMap(([key, value]) => {
    if (value !== null && typeof value === 'object' && !Array.isArray(value)) {
      return vars(value, [...path, key]);
    }
    return [[[...path, key].join('-'), String(value)]];
  });

const declared = new Map();
const add = (name, value) => {
  const previous = declared.get(name);
  if (previous !== undefined && previous !== value) {
    throw new Error(`Token "${name}" didefinisikan dua kali dengan nilai berbeda.`);
  }
  declared.set(name, value);
};

const semantic = tokens.color.semantic;

add('sc-font-sans', tokens.typography['font-sans']);
add('sc-font-mono', tokens.typography['font-mono']);
for (const [key, value] of Object.entries(tokens.typography['font-size'])) add(`sc-text-${key}`, value);
for (const [key, value] of Object.entries(tokens.typography['line-height'])) add(`sc-leading-${key}`, value);
for (const [key, value] of Object.entries(tokens.typography.weight)) add(`sc-weight-${key}`, value);
for (const [key, value] of Object.entries(tokens.typography.tracking)) add(`sc-tracking-${key}`, value);
for (const [key, value] of Object.entries(tokens.size.space)) add(`sc-space-${key}`, value);
for (const [key, value] of Object.entries(tokens.size.radius)) add(`sc-radius-${key}`, value);
for (const [key, value] of Object.entries(tokens.size.control)) add(`sc-control-${key}`, value);
for (const [key, value] of Object.entries(tokens.size.sidebar)) add(`sc-sidebar-${key}`, value);
for (const [key, value] of Object.entries(tokens.size.content)) add(`sc-content-${key}`, value);
for (const [key, value] of Object.entries(tokens.shadow)) add(`sc-shadow-${key}`, value);
for (const [key, value] of Object.entries(tokens.motion.duration)) add(`sc-duration-${key}`, value);
for (const [key, value] of Object.entries(tokens.motion.easing)) add(`sc-ease-${key}`, value);
for (const [key, value] of Object.entries(tokens.z)) add(`sc-z-${key}`, value);
for (const [key, value] of Object.entries(tokens.color.brand)) add(`sc-palette-${key}`, value);

const themeVars = (mode) => {
  const entries = [...vars({ color: semantic[mode] })].map(([name, value]) => [name.replace(/^color-/, 'sc-color-'), value]);
  return entries.map(([name, value]) => `  --${name}: ${value};`).join('\n');
};

const rootVars = [...declared.entries()].map(([name, value]) => `  --${name}: ${value};`).join('\n');
const lightVars = themeVars('light');
const darkVars = themeVars('dark');

const banner = `/* SmileCore Aurora UI ${tokens.version} — DIBANGKITKAN dari tokens/aurora.tokens.json. Jangan edit manual. */\n`;

const css =
  banner +
  `:root {\n${rootVars}\n}\n\n` +
  `:root,\n[data-theme='light'] {\n${lightVars}\n}\n\n` +
  `[data-theme='dark'] {\n${darkVars}\n}\n\n` +
  `@media (prefers-color-scheme: dark) {\n  :root:not([data-theme='light']) {\n${darkVars.replace(/^ {2}/gm, '    ')}\n  }\n}\n`;

const json = JSON.stringify(
  {
    name: tokens.name,
    version: tokens.version,
    prefix: tokens.prefix,
    themes: ['light', 'dark'],
    variables: Object.fromEntries([...declared.keys()].map((name) => [`--${name}`, true])),
    semantic: semantic,
  },
  null,
  2,
) + '\n';

if (check) {
  let stale = [];
  for (const [path, expected] of [[cssPath, css], [srcCssPath, css], [jsonPath, json]]) {
    let actual = '';
    try {
      actual = readFileSync(path, 'utf8');
    } catch {
      stale.push(`${path.pathname} belum ada`);
      continue;
    }
    if (actual !== expected) stale.push(`${path.pathname} tidak sinkron dengan tokens/aurora.tokens.json`);
  }
  if (stale.length > 0) {
    console.error(stale.join('\n'));
    process.exit(1);
  }
  console.log(`Token Aurora sinkron (${declared.size} variabel dasar, ${Object.keys(semantic.light).length} warna semantik per mode).`);
  process.exit(0);
}

mkdirSync(distDir, { recursive: true });
writeFileSync(cssPath, css);
writeFileSync(srcCssPath, css);
writeFileSync(jsonPath, json);
console.log(`dist/tokens.css: ${declared.size} variabel dasar, ${Object.keys(semantic.light).length} token semantik × 2 mode.`);
