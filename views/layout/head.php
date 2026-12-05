<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover" />
    <meta name="theme-color" content="#b3262c" />
    <link
      href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Great+Vibes&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="<?= App\Core\View::asset('assets/css/lanay.css') ?>" />
    <?= $extraHead ?? '' ?>
    <title><?= htmlspecialchars($title ?? 'Lanay Restaurant', ENT_QUOTES, 'UTF-8') ?></title>
  </head>
  <body>
    <div id="app"></div>
