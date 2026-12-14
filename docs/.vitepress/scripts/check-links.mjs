import { promises as fs } from 'node:fs'
import path from 'node:path'
import process from 'node:process'
import { fileURLToPath } from 'node:url'

const docsRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..')

const rControl = /[\u0000-\u001f]/g
const rSpecial = /[\s~`!@#$%^&*()\-_+=[\]{}|\\;:"'“”‘’<>,.?/]+/g
const rCombining = /[\u0300-\u036f]/g

// Fungsi yang sama dengan slugify internal VitePress/markdown-it-anchor.
const slugify = (value) =>
  value
    .normalize('NFKD')
    .replace(rCombining, '')
    .replace(rControl, '')
    .replace(rSpecial, '-')
    .replace(/-{2,}/g, '-')
    .replace(/^-+|-+$/g, '')
    .replace(/^(\d)/, '_$1')
    .toLowerCase()

const isSkippedTarget = (target) =>
  /^(https?:|mailto:|tel:|#)/i.test(target) || target === ''

const isInsideDocs = (file) => {
  const relative = path.relative(docsRoot, file)
  return relative !== '' && !relative.startsWith('..') && !path.isAbsolute(relative)
}

const normalizeHeading = (heading) =>
  heading
    .replace(/`([^`]*)`/g, '$1')
    .replace(/!\[[^\]]*\]\([^)]*\)/g, '')
    .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
    .replace(/<[^>]+>/g, '')
    .replace(/\*\*([^*]+)\*\*/g, '$1')
    .replace(/__([^_]+)__/g, '$1')
    .replace(/\*([^*]+)\*/g, '$1')
    .replace(/_([^_]+)_/g, '$1')
    .trim()

const headingsByFile = new Map()

const readHeadings = async (file) => {
  if (headingsByFile.has(file)) {
    return headingsByFile.get(file)
  }

  const source = await fs.readFile(file, 'utf8')
  const anchors = new Set()
  const seen = new Map()
  let inFence = false

  for (const line of source.split(/\r?\n/)) {
    if (/^\s*(```|~~~)/.test(line)) {
      inFence = !inFence
      continue
    }

    if (inFence) {
      continue
    }

    const match = /^(#{1,6})\s+(.+?)\s*#*\s*$/.exec(line)

    if (match === null) {
      continue
    }

    const base = slugify(normalizeHeading(match[2].trim()))
    const count = seen.get(base) ?? 0
    seen.set(base, count + 1)
    anchors.add(count === 0 ? base : `${base}-${count}`)
  }

  headingsByFile.set(file, anchors)

  return anchors
}

const routeCandidates = (route) => {
  const clean = decodeURI(route.split('?')[0].split('#')[0])

  if (clean === '') {
    return null
  }

  let relative

  if (clean.startsWith('/')) {
    relative = clean.slice(1)
  } else {
    return null
  }

  if (relative === '' || relative.endsWith('/')) {
    return [
      path.join(docsRoot, relative, 'index.md'),
      path.join(docsRoot, relative, 'README.md')
    ]
  }

  if (relative.endsWith('.html')) {
    return [path.join(docsRoot, relative.slice(0, -5) + '.md')]
  }

  if (relative.endsWith('.md')) {
    return [path.join(docsRoot, relative)]
  }

  return [path.join(docsRoot, relative + '.md')]
}

const fileCandidates = (sourceFile, target) => {
  const clean = decodeURI(target.split('?')[0].split('#')[0])

  if (clean === '') {
    return [sourceFile]
  }

  const absolute = routeCandidates(clean)

  if (absolute !== null) {
    return absolute
  }

  const resolved = path.resolve(path.dirname(sourceFile), clean)

  if (resolved.endsWith('/') || path.extname(resolved) === '') {
    return [path.join(resolved, 'index.md'), path.join(resolved, 'README.md'), resolved + '.md']
  }

  if (resolved.endsWith('.html')) {
    return [resolved.slice(0, -5) + '.md']
  }

  return [resolved]
}

const firstExisting = async (candidates) => {
  for (const candidate of candidates) {
    if (!isInsideDocs(candidate)) {
      continue
    }

    try {
      const stat = await fs.stat(candidate)

      if (stat.isFile()) {
        return candidate
      }
    } catch {
      // Coba kandidat berikutnya.
    }
  }

  return null
}

const walkMarkdown = async (directory) => {
  const files = []
  const entries = await fs.readdir(directory, { withFileTypes: true })

  for (const entry of entries) {
    if (entry.name === 'node_modules' || entry.name === 'dist' || entry.name === '.vitepress') {
      continue
    }

    const full = path.join(directory, entry.name)

    if (entry.isDirectory()) {
      files.push(...(await walkMarkdown(full)))
    } else if (entry.name.endsWith('.md')) {
      files.push(full)
    }
  }

  return files
}

const files = await walkMarkdown(docsRoot)
const failures = []
let checked = 0
let anchors = 0
const linkPattern = /\[[^\]]*\]\(([^)\s]+)(?:\s+["'][^"']*["'])?\)/g

for (const file of files) {
  const source = await fs.readFile(file, 'utf8')
  const lines = source.split(/\r?\n/)

  let inFence = false

  for (const [index, line] of lines.entries()) {
    if (/^\s*(```|~~~)/.test(line)) {
      inFence = !inFence
      continue
    }

    if (inFence) {
      continue
    }

    // Abaikan contoh tautan di dalam inline code `...`.
    const text = line.replace(/`[^`]*`/g, (code) => ' '.repeat(code.length))
    linkPattern.lastIndex = 0
    let match

    while ((match = linkPattern.exec(text)) !== null) {
      if (text[match.index - 1] === '!') {
        continue
      }

      const target = match[1]

      if (isSkippedTarget(target)) {
        continue
      }

      checked++
      const candidates = fileCandidates(file, target)
      const resolved = await firstExisting(candidates)
      const location = `${path.relative(docsRoot, file)}:${index + 1} -> ${target}`

      if (resolved === null) {
        failures.push(`tautan tidak ditemukan: ${location}`)
        continue
      }

      const hash = target.split('#')[1]

      if (hash === undefined || hash === '') {
        continue
      }

      anchors++
      const available = await readHeadings(resolved)
      const anchor = decodeURIComponent(hash)

      if (!available.has(anchor)) {
        failures.push(`anchor tidak ditemukan: ${location}#${anchor}`)
      }
    }
  }
}

if (failures.length > 0) {
  console.error(`Ditemukan ${failures.length} tautan/anchor bermasalah:`)

  for (const failure of failures) {
    console.error(`  - ${failure}`)
  }

  process.exit(1)
}

console.log(`OK: ${checked} tautan dan ${anchors} anchor diperiksa di ${files.length} file Markdown.`)
