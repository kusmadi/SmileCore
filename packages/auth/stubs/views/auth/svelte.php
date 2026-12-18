<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — SmileCore</title>
    <link rel="stylesheet" href="/themes/aurora/assets/aurora.css">
    <link rel="stylesheet" href="/assets/auth/auth.css">
</head>
<body>
<div id="smile-auth"></div>
<script>
    window.__SMILE_AUTH__ = <?= json_encode(['csrf' => $csrfToken], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script type="module" src="/assets/auth/auth.js"></script>
</body>
</html>
