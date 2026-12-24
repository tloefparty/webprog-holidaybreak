<?php /* Shared top layout. Expects $pageTitle (optional). */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Holiday Mood Journal', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="icon" type="image/png" href="src/my-notion-face-transparent.png">  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Pixelify Sans', ui-monospace, monospace;
      color: #7a3b52;
      background-color: #fde4ec;
      background-image:
        radial-gradient(#f9c6d6 18%, transparent 19%),
        radial-gradient(#f9c6d6 18%, transparent 19%);
      background-position: 0 0, 24px 24px;
      background-size: 48px 48px;
    }

    [hidden] {
      display: none !important;
    }

    .panel {
      background: #fff;
      border: 3px solid #f9c6d6;
      border-radius: 10px;
    }

    .pink-box {
      background: #fdd5e1;
      border: 3px solid #f6aac2;
      border-radius: 18px;
    }

    .chip {
      border: 2px solid #f6aac2;
      background: #fff;
      border-radius: 8px;
    }

    .flake {
      position: fixed;
      top: -2rem;
      z-index: 0;
      color: #fff;
      text-shadow: 0 0 4px #f6aac2;
      animation: fall linear infinite;
      pointer-events: none;
    }

    @keyframes fall {
      to {
        transform: translateY(110vh) rotate(360deg);
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .flake {
        display: none;
      }
    }

    a:focus-visible,
    button:focus-visible,
    input:focus-visible,
    select:focus-visible,
    textarea:focus-visible {
      outline: 3px solid #e0508a;
      outline-offset: 2px;
    }

    /* Emoji tooltips */
    .tip {
      position: relative;
    }

    .tip::after {
      content: attr(data-tip);
      position: absolute;
      bottom: calc(100% + 6px);
      left: 50%;
      transform: translateX(-50%);
      background: #7a3b52;
      color: #fff;
      font-size: 11px;
      line-height: 1.2;
      padding: 4px 8px;
      border-radius: 6px;
      white-space: nowrap;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.15s ease;
      z-index: 40;
    }

    .tip:hover::after,
    .tip:focus-visible::after {
      opacity: 1;
    }
  </style>
</head>
<body class="min-h-screen">
  <?php for ($f = 0; $f < 14; $f++): ?>
    <span
      class="flake"
      style="left:<?= $f * 7 + 2 ?>%;font-size:<?= 12 + ($f % 4) * 5 ?>px;animation-duration:<?= 9 + ($f % 5) * 3 ?>s;animation-delay:-<?= $f * 2 ?>s"
    >❄</span>
  <?php endfor; ?>

  <header class="relative z-10 text-center pt-8 px-4">
    <h1 class="text-3xl sm:text-4xl font-semibold">🎄 My Holiday Mood Journal 🎀</h1>
    <p class="text-pink-500 mt-1">tiny memories from the Christmas break ✨</p>
  </header>

  <main class="relative z-10 max-w-3xl mx-auto px-4 py-6 space-y-8">