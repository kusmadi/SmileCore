<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->e($this->section('title', 'Masuk')) ?> — <?= $this->e(\SmileCore\Foundation\Version::current()) ?></title>
    <style>
        :root { color-scheme: light dark; --bg:#0b1020; --surface:#131a2e; --border:#26304a; --text:#e8ecf7; --muted:#9aa6c4; --accent:#5b8cff; --danger:#ff6b6b; }
        * { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:var(--bg); color:var(--text); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; line-height:1.6; padding:1.5rem; }
        main { width:100%; max-width:26rem; }
        h1 { font-size:1.5rem; margin:0 0 .25rem; }
        p.meta { color:var(--muted); margin:0 0 1.5rem; font-size:.9rem; }
        .card { background:var(--surface); border:1px solid var(--border); border-radius:.75rem; padding:1.5rem; }
        label { display:block; margin-bottom:1rem; font-size:.9rem; color:var(--muted); }
        input { width:100%; margin-top:.35rem; padding:.65rem .75rem; border-radius:.5rem; border:1px solid var(--border); background:var(--bg); color:var(--text); font:inherit; }
        button { width:100%; padding:.7rem 1rem; border:0; border-radius:.5rem; background:var(--accent); color:#fff; font:inherit; font-weight:600; cursor:pointer; }
        .errors { border:1px solid var(--danger); border-radius:.5rem; padding:.75rem 1rem; margin-bottom:1rem; color:var(--danger); }
        .errors ul { margin:0; padding-left:1.1rem; }
        .notice { border:1px solid var(--border); border-radius:.5rem; padding:.75rem 1rem; margin-bottom:1rem; color:var(--muted); }
        button.secondary { margin-top:.75rem; background:transparent; border:1px solid var(--border); color:var(--text); font-weight:500; }
        .resend { margin-top:1rem; }
        label.checkbox { display:flex; align-items:center; gap:.5rem; color:var(--text); }
        label.checkbox input { width:auto; margin:0; }
        .links { display:flex; justify-content:space-between; gap:1rem; margin-top:1rem; font-size:.9rem; }
        a { color:var(--accent); }
        .ok { color:#3ddc97; }
        .sessions { list-style:none; padding:0; margin:0; }
        .sessions li + li { border-top:1px solid var(--border); margin-top:1rem; padding-top:1rem; }
        .sessions .meta { margin:0; }
        .agent { display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .recovery-codes { display:grid; grid-template-columns:repeat(2,1fr); gap:.35rem; padding-left:1.1rem; }
        code { word-break:break-all; }
        code.secret { display:inline-block; padding:.35rem .5rem; border:1px solid var(--border); border-radius:.4rem; }
    </style>
</head>
<body>
<main>
    <h1><?= $this->e($this->section('title', 'Masuk')) ?></h1>
    <p class="meta"><?= $this->e($this->section('subtitle', '')) ?></p>
    <?= $this->raw($content) ?>
</main>
</body>
</html>
