<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($this->section('title', 'SmileCore')) ?> — SmileCore</title>
    <style>
        :root {
            --bg: #0b1020;
            --surface: #131a2e;
            --border: #26304a;
            --text: #e8ecf7;
            --muted: #9aa6c4;
            --accent: #5b8cff;
            --danger: #ff6b6b;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            line-height: 1.6;
        }
        header, main, footer { max-width: 46rem; margin: 0 auto; padding: 0 1.25rem; }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding-top: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }
        header a { color: var(--text); text-decoration: none; }
        nav a { color: var(--muted); margin-left: 1rem; }
        nav a:hover, nav a:focus-visible { color: var(--text); }
        main { padding-top: 2rem; padding-bottom: 3rem; }
        footer { padding-bottom: 2rem; color: var(--muted); font-size: .875rem; }
        h1 { font-size: 1.75rem; margin-top: 0; }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: .75rem;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
        }
        label { display: block; margin-bottom: .75rem; font-size: .9rem; color: var(--muted); }
        input, textarea {
            width: 100%;
            margin-top: .3rem;
            padding: .55rem .7rem;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: .5rem;
            color: var(--text);
            font: inherit;
        }
        textarea { min-height: 6rem; resize: vertical; }
        button {
            padding: .55rem .9rem;
            border: 0;
            border-radius: .5rem;
            background: var(--accent);
            color: #06122c;
            font-weight: 600;
            cursor: pointer;
        }
        button:focus-visible, a:focus-visible, input:focus-visible, textarea:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .errors { color: var(--danger); padding-left: 1.1rem; }
        .entries { list-style: none; padding: 0; margin: 0; }
        .entries li { border-bottom: 1px solid var(--border); padding: .9rem 0; }
        .entries li:last-child { border-bottom: 0; }
        .meta { color: var(--muted); font-size: .8rem; }
        .inline { display: inline; }
        .link-button {
            background: none;
            border: 0;
            padding: 0;
            color: var(--danger);
            font-weight: 400;
            cursor: pointer;
            text-decoration: underline;
        }
    </style>
</head>
<body>
<header>
    <a href="<?= $this->e($this->route('home')) ?>"><strong>SmileCore</strong></a>
    <nav>
        <a href="<?= $this->e($this->route('home')) ?>">Beranda</a>
        <a href="<?= $this->e($this->route('guestbook.index')) ?>">Buku Tamu</a>
    </nav>
</header>
<main>
    <?= $this->raw($content) ?>
</main>
<footer>
    SmileCore <?= $this->e($version ?? '') ?> · PHP <?= $this->e($php ?? PHP_VERSION) ?> · server-rendered PHP, tanpa build step
</footer>
</body>
</html>
