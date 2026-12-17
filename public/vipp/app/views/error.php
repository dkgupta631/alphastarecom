<?php defined('VIPP') || exit; ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= (int) $code ?> · <?= e(cfg('brand_name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('vipp.css')) ?>"></head>
<body class="auth"><div class="err-page"><b><?= (int) $code ?></b><p><?= e($message) ?></p><a class="btn primary" href="<?= e(base_url('/dashboard')) ?>">Back to dashboard</a></div></body></html>