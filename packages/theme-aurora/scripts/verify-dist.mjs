#!/usr/bin/env node
/**
 * Verifies the prebuilt assets that ship to shared hosting (ADR-0007):
 * checksums, gzip budgets, self-hosted-only URLs, and token freshness.
 *
 *   node scripts/verify-dist.mjs --write   # refresh dist/manifest.json
 *   node scripts/verify-dist.mjs --check   # CI / PHPUnit: fail when stale
 */
import { createHash } from 'node:crypto';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const root = new URL('../', import.meta.url);
const dist = new URL('dist/', root);
const manifestPath = new URL('manifest.json', dist);
const budget = { cssGzip: 30 * 1024, jsGzip: 80 * 1024 };

const files = ['aurora.css', 'aurora.js', 'tokens.css', 'aurora.tokens.json'];
const write = process.argv.includes('--write');
const check = process.argv.includes('--check') || !write;

const sha256 = (buffer) => createHash('sha256').update(buffer).digest('hex');
const problems = [];
const entries = [];

for (const file of files) {
  const path = new URL(file, dist);
  if (!existsSync(path)) {
    problems.push(`dist/${file} tidak ada — jalankan "npm run build".`);
    continue;
  }

  const buffer = readFileSync(path);
  const gzipped = gzipSync(buffer, { level: 9 });
  entries.push({
    path: file,
    bytes: buffer.length,
    gzipBytes: gzipped.length,
    sha256: sha256(buffer),
  });
}

const byPath = Object.fromEntries(entries.map((entry) => [entry.path, entry]));
const cssGzip = (byPath['aurora.css']?.gzipBytes ?? 0) + (byPath['tokens.css']?.gzipBytes ?? 0);
const jsGzip = byPath['aurora.js']?.gzipBytes ?? 0;

if (cssGzip > budget.cssGzip) {
  problems.push(`CSS gzip ${Math.round(cssGzip / 1024)} kB melebihi anggaran ${Math.round(budget.cssGzip / 1024)} kB.`);
}

if (jsGzip > budget.jsGzip) {
  problems.push(`JS gzip ${Math.round(jsGzip / 1024)} kB melebihi anggaran ${Math.round(budget.jsGzip / 1024)} kB.`);
}

for (const file of ['aurora.css', 'aurora.js']) {
  const path = new URL(file, dist);
  if (!existsSync(path)) {
    continue;
  }

  const text = readFileSync(path, 'utf8');
  // Only asset/network references matter; runtime error message URLs are inert.
  const external = text.match(/(?:src|href)\s*=\s*["']?https?:\/\/|url\(\s*["']?https?:\/\/|fetch\(\s*["']https?:\/\//gi) ?? [];
  if (external.length > 0) {
    problems.push(`dist/${file} memuat referensi jaringan eksternal (CSP default-src 'self'): ${[...new Set(external)].join(', ')}`);
  }
}

const manifest = {
  name: '@smilecore/aurora',
  version: JSON.parse(readFileSync(new URL('package.json', root), 'utf8')).version,
  generatedBy: 'scripts/verify-dist.mjs',
  budget,
  totals: { cssGzipBytes: cssGzip, jsGzipBytes: jsGzip },
  files: entries,
};

if (problems.length > 0) {
  console.error(problems.join('\n'));
  process.exit(1);
}

if (write) {
  writeFileSync(manifestPath, JSON.stringify(manifest, null, 2) + '\n');
  console.log(
    `dist/manifest.json: ${entries.length} berkas, CSS ${(cssGzip / 1024).toFixed(1)} kB gzip, JS ${(jsGzip / 1024).toFixed(1)} kB gzip.`,
  );
} else {
  if (!existsSync(manifestPath)) {
    console.error('dist/manifest.json belum ada — jalankan "npm run build".');
    process.exit(1);
  }

  const saved = JSON.parse(readFileSync(manifestPath, 'utf8'));
  const drift = entries.filter((entry) => saved.files?.find((item) => item.path === entry.path)?.sha256 !== entry.sha256);

  if (drift.length > 0) {
    console.error(`Artefak dist tidak cocok dengan manifest: ${drift.map((entry) => entry.path).join(', ')}`);
    process.exit(1);
  }

  console.log(
    `Artefak Aurora terverifikasi: ${entries.length} berkas, CSS ${(cssGzip / 1024).toFixed(1)} kB gzip, JS ${(jsGzip / 1024).toFixed(1)} kB gzip.`,
  );
}
