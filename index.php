<?php
// ---------- Setup ----------
$dataFile   = __DIR__ . '/journal.json';
$uploadDir  = __DIR__ . '/uploads/';
$categories = ['Family', 'Food', 'Travel', 'Rest', 'Events', 'Gifts'];
$moods      = [
    '🥰' => 'Loved',
    '😊' => 'Happy',
    '😌' => 'Relaxed',
    '🤩' => 'Excited',
    '🥹' => 'Grateful',
    '😴' => 'Sleepy',
    '🥶' => 'Cozy',
    '😢' => 'Missing someone',
];

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function link_to(array $p): string
{
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return 'index.php' . ($p ? '?' . http_build_query($p) : '');
}

function photo_src(?string $photo, string $uploadDir): ?string
{
    if (!$photo) {
        return null;
    }

    $trimmed = trim($photo);
    if (str_contains($trimmed, '/')) {
        $rel  = ltrim($trimmed, '/');
        $full = __DIR__ . '/' . $rel;
        return file_exists($full) ? $rel : null;
    }

    $base = basename($trimmed);
    return file_exists($uploadDir . $base) ? 'uploads/' . $base : null;
}

function dpad(?string $href, string $label, string $icon, string $cls = ''): string
{
    $base = "w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center text-2xl rounded-md border-2 $cls ";

    if (!$href) {
        return '<span aria-hidden="true" class="' . $base . 'bg-gray-100 border-gray-300 text-gray-300">' . $icon . '</span>';
    }

    return sprintf(
        '<a href="%s" aria-label="%s" data-tip="%s" class="tip %sbg-gray-200 border-gray-400 hover:bg-pink-200 active:translate-y-0.5">%s</a>',
        e($href),
        e($label),
        e($label),
        $base,
        $icon
    );
}

// ---------- Profile avatar (auto-detect Notion face in src/) ----------
$avatarSrc = null;
$srcDir    = __DIR__ . '/src/';
if (is_dir($srcDir)) {
    foreach (scandir($srcDir) as $file) {
        if (preg_match('/notion.*\.(png|jpe?g|webp|gif)$/i', $file)) {
            $avatarSrc = 'src/' . $file;
            break;
        }
    }
}

// ---------- Load entries ----------
$entries = [];
if (file_exists($dataFile)) {
    $decoded = json_decode(file_get_contents($dataFile), true);
    if (is_array($decoded)) {
        $entries = $decoded;
    }
}

// ---------- Part A: POST + validation ----------
$errors = [];
$old    = [
    'title'    => '',
    'date'     => '',
    'category' => '',
    'mood'     => '',
    'story'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    if ($old['title'] === '' || strlen($old['title']) < 3) {
        $errors[] = 'Title must be at least 3 characters.';
    }

    $d = DateTime::createFromFormat('Y-m-d', $old['date']);
    if (!$d || $d->format('Y-m-d') !== $old['date']) {
        $errors[] = 'Pick a valid date.';
    }

    if (!in_array($old['category'], $categories, true)) {
        $errors[] = 'Choose a valid tag.';
    }

    if (!array_key_exists($old['mood'], $moods)) {
        $errors[] = 'Choose a mood emoji.';
    }

    if ($old['story'] === '' || strlen($old['story']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }

    // Optional picture
    $photoName = null;
    $f = $_FILES['photo'] ?? null;

    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allowedMime = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];

        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'Picture is too big for PHP upload limit.';
        } elseif ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Picture upload failed (error code ' . (int) $f['error'] . ').';
        } elseif ($f['size'] > 10 * 1024 * 1024) {
            $errors[] = 'Picture must be 10MB or smaller.';
        } else {
            $ext = null;

            if (class_exists('finfo')) {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $ext  = $allowedMime[$mime] ?? null;
            }

            if (!$ext) {
                $mime = $f['type'] ?? '';
                $ext  = $allowedMime[$mime] ?? null;
            }

            if (!$ext) {
                $fileExt = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION));
                if (in_array($fileExt, $allowedExt, true)) {
                    $ext = $fileExt === 'jpeg' ? 'jpg' : $fileExt;
                }
            }

            if (!$ext) {
                $errors[] = 'Picture must be a JPG, PNG, GIF or WEBP.';
            } else {
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $photoName = bin2hex(random_bytes(8)) . '.' . $ext;
                $dest      = $uploadDir . $photoName;

                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    $errors[]  = 'Could not save the picture to the uploads folder.';
                    $photoName = null;
                }
            }
        }
    }

    if (!$errors) {
        $old['id']    = uniqid('e');
        $old['photo'] = $photoName;
        array_unshift($entries, $old);

        file_put_contents(
            $dataFile,
            json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        header('Location: index.php?view=entry&i=0&saved=1');
        exit;
    }
}

// ---------- Part B: GET search / filter ----------
$q   = trim($_GET['q'] ?? '');
$cat = in_array($_GET['category'] ?? '', $categories, true) ? $_GET['category'] : '';

$list = array_values(array_filter($entries, function ($en) use ($q, $cat, $moods) {
    if ($cat !== '' && ($en['category'] ?? '') !== $cat) {
        return false;
    }
    if ($q === '') {
        return true;
    }
    $hay = ($en['title'] ?? '') . ' ' . ($en['story'] ?? '') . ' ' . ($en['category'] ?? '') . ' ' . ($moods[$en['mood'] ?? ''] ?? '');
    return stripos($hay, $q) !== false;
}));

$count = count($list);
$i     = max(0, min((int) ($_GET['i'] ?? 0), max(0, $count - 1)));

$rawView = $_GET['view'] ?? '';
if ($rawView === 'wrap') {
    $view = 'wrap';
} elseif ($rawView === 'entry' || isset($_GET['i']) || $q !== '' || $cat !== '') {
    $view = 'entry';
} else {
    $view = 'home';
}

// Keep the read/search container open if actively searching or filtering
$showReadPanel = ($q !== '' || $cat !== '' || isset($_GET['read']));

$base     = ['q' => $q, 'category' => $cat];
$cur      = $count ? $list[$i] : null;
$curPhoto = $cur ? photo_src($cur['photo'] ?? null, $uploadDir) : null;
$prev     = ($view === 'entry' && $i > 0) ? link_to($base + ['view' => 'entry', 'i' => $i - 1]) : null;
$next     = $count
    ? ($view === 'home'
        ? link_to($base + ['view' => 'entry', 'i' => 0])
        : ($i < $count - 1 ? link_to($base + ['view' => 'entry', 'i' => $i + 1]) : null))
    : null;

// ---------- Wrap stats (all entries) ----------
$wrap = null;
if ($entries) {
    $mc = array_count_values(array_column($entries, 'mood'));
    arsort($mc);

    $tc = array_count_values(array_column($entries, 'category'));
    arsort($tc);

    $words = array_sum(array_map(fn($x) => str_word_count($x['story'] ?? ''), $entries));

    $wrap = [
        'n'       => count($entries),
        'mc'      => $mc,
        'tc'      => $tc,
        'words'   => $words,
        'topMood' => array_key_first($mc),
        'topTag'  => array_key_first($tc),
        'days'    => count(array_unique(array_column($entries, 'date'))),
    ];
}

$pageTitle = 'Holiday Mood Journal';
include 'header.php';
?>

<?php if (isset($_GET['saved'])): ?>
  <div class="panel p-3 text-center">💌 Saved to your journal!</div>
<?php endif; ?>

<!-- ============ THE CONSOLE ============ -->
<section aria-label="Journal console" class="max-w-xl mx-auto">
  <div class="pink-box p-3 sm:p-4">
    <div class="flex gap-3">
      <!-- Screen -->
      <div class="panel flex-1 p-3 sm:p-4 min-h-[16rem] text-sm sm:text-base leading-relaxed flex flex-col">
        <?php if ($view === 'home'): ?>
          <p class="font-semibold text-lg sm:text-xl">🏠 Welcome to Holiday Mood Journal</p>
          <p class="mt-2">
            A cozy pocket journal for saving tiny memories from your Christmas break—track how each day felt, tag your moments, and attach optional photos.
          </p>
          <div class="mt-3 space-y-1 text-xs sm:text-sm text-pink-600">
            <p>✦ <strong>📖 read</strong> — open memories & search panel</p>
            <p>✦ <strong>🎁 wrap</strong> — see your mood & word stats</p>
            <p>✦ <strong>⭐ new / START</strong> — log a new memory</p>
            <p>✦ <strong>🦋 reset / 🏠 home</strong> — come back here</p>
          </div>
          <p class="mt-3 text-xs text-pink-500">
            You currently have <strong><?= (int) count($entries) ?></strong> saved <?= count($entries) === 1 ? 'memory' : 'memories' ?>.
            Click <strong>📖 read</strong> or use the D-pad to start reading!
          </p>
        <?php elseif ($view === 'wrap' && $wrap): ?>
          <p class="font-semibold">🎁 My Holiday Wrap</p>
          <p class="mt-2">✦ <?= (int) $wrap['n'] ?> memories over <?= (int) $wrap['days'] ?> days</p>
          <p>✦ Top mood: <?= e($wrap['topMood']) ?> <?= e($moods[$wrap['topMood']] ?? '') ?></p>
          <p>✦ Fave tag: #<?= e($wrap['topTag']) ?></p>
          <p>✦ <?= (int) $wrap['words'] ?> words written</p>
          <p class="mt-2">✦ Mood lineup:</p>
          <p class="text-2xl break-words">
            <?php foreach ($wrap['mc'] as $m => $n): ?>
              <span title="<?= e($moods[$m] ?? '') ?>"><?= e($m) ?>×<?= (int) $n ?></span>
            <?php endforeach; ?>
          </p>
          <p class="mt-2 text-pink-500">
            You had a <?= e(strtolower($moods[$wrap['topMood']] ?? 'sweet')) ?> kind of Christmas 🎄
          </p>
        <?php elseif ($cur): ?>
          <p class="text-pink-500 text-xs"><?= e($cur['date']) ?> · memory <?= $i + 1 ?>/<?= $count ?></p>
          <p class="font-semibold text-lg sm:text-xl break-words"><?= e($cur['mood']) ?> <?= e($cur['title']) ?></p>
          <p class="mt-1">✦ <span class="chip px-2 text-xs">#<?= e($cur['category']) ?></span></p>
          <p class="mt-2 break-words whitespace-pre-line max-h-52 overflow-y-auto"><?= e($cur['story']) ?></p>

          <?php if ($curPhoto): ?>
            <div class="mt-3">
              <img
                src="<?= e($curPhoto) ?>"
                alt="Photo for <?= e($cur['title']) ?>"
                class="max-w-full max-h-72 w-auto h-auto rounded-lg border-2 border-pink-200 object-contain mx-auto block"
              >
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p class="font-semibold">🕊️ Nothing here yet</p>
          <p class="mt-2">
            <?= $entries
              ? 'No memories match that search. Try another word or tag.'
              : 'Your journal is empty. Click ⭐ New or START to log your first memory!' ?>
          </p>
          <?php if ($entries): ?>
            <p class="mt-2">
              <a class="underline text-pink-500" href="index.php?view=entry&i=0">show all memories</a>
            </p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Side column -->
      <div class="w-24 sm:w-28 flex flex-col items-center gap-3 shrink-0">
        <div class="panel w-full aspect-square overflow-hidden flex items-center justify-center text-5xl bg-white">
          <?php if ($avatarSrc): ?>
            <img
              src="<?= e($avatarSrc) ?>"
              alt="Notion face avatar"
              class="w-full h-full object-contain p-1"
            >
          <?php else: ?>
            🎄
          <?php endif; ?>
        </div>

        <div class="panel px-3 py-0.5 text-sm">me 💗</div>

        <div class="grid grid-cols-2 gap-2 w-full">
          <button
            type="button"
            data-toggle-read
            aria-expanded="<?= $showReadPanel ? 'true' : 'false' ?>"
            aria-controls="readSection"
            class="tip panel text-center py-1 hover:bg-pink-50 cursor-pointer"
            aria-label="Toggle memories and search panel"
            data-tip="Show/hide memories & search"
          >
            <span class="block text-lg leading-none">📖</span>
            <span class="block text-[10px] text-pink-500 mt-0.5">read</span>
          </button>

          <a
            href="<?= e(link_to($base + ['view' => 'wrap'])) ?>"
            class="tip panel text-center py-1 hover:bg-pink-50"
            aria-label="View Holiday Wrap stats"
            data-tip="View Holiday Wrap stats"
          >
            <span class="block text-lg leading-none">🎁</span>
            <span class="block text-[10px] text-pink-500 mt-0.5">wrap</span>
          </a>

          <button
            type="button"
            data-open-modal
            class="tip panel text-center py-1 hover:bg-pink-50 cursor-pointer"
            aria-label="Log a new memory"
            data-tip="Log a new memory (popup)"
          >
            <span class="block text-lg leading-none">⭐</span>
            <span class="block text-[10px] text-pink-500 mt-0.5">new</span>
          </button>

          <a
            href="index.php"
            class="tip panel text-center py-1 hover:bg-pink-50"
            aria-label="Reset filters and go home"
            data-tip="Reset filters / Home"
          >
            <span class="block text-lg leading-none">🦋</span>
            <span class="block text-[10px] text-pink-500 mt-0.5">reset</span>
          </a>
        </div>
      </div>
    </div>

    <div class="mx-auto mt-3 w-2/3 h-4 rounded-t-lg bg-pink-100 border-2 border-pink-200 border-b-0"></div>

    <!-- Controller -->
    <div class="bg-gray-100 border-4 border-gray-300 rounded-2xl p-4 sm:p-5 flex items-center justify-between">
      <div class="grid grid-cols-3 gap-0.5" role="group" aria-label="Directional pad">
        <span></span>
        <?= dpad($count ? link_to($base + ['view' => 'entry', 'i' => 0]) : null, 'First entry', '▲') ?>
        <span></span>

        <?= dpad($prev, 'Previous entry', '◀') ?>
        <a
          href="index.php"
          aria-label="Home (about this app)"
          data-tip="Home: about this journal"
          class="tip w-14 h-14 sm:w-16 sm:h-16 flex flex-col items-center justify-center rounded-md border-2 bg-pink-200 border-pink-400 hover:bg-pink-300 active:translate-y-0.5"
        >
          <span class="text-xl leading-none">🏠</span>
          <span class="text-[9px] font-semibold uppercase tracking-tight">home</span>
        </a>
        <?= dpad($next, 'Next entry', '▶') ?>

        <span></span>
        <?= dpad($count ? link_to($base + ['view' => 'entry', 'i' => $count - 1]) : null, 'Last entry', '▼') ?>
        <span></span>
      </div>

      <div class="flex flex-col items-center gap-3">
        <a
          href="<?= e(link_to($base + ['view' => 'wrap'])) ?>"
          aria-label="Open my wrap"
          data-tip="Open Holiday Wrap"
          class="tip w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-gray-200 border-4 border-gray-300 flex items-center justify-center hover:bg-gray-100"
        >
          <span class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-pink-300 block"></span>
        </a>

        <div class="text-gray-500 text-sm space-y-1">
          <button
            type="button"
            data-open-modal
            class="flex items-center gap-2 hover:text-pink-500 cursor-pointer"
          >
            <span class="w-3 h-3 rounded-full border-2 border-gray-400 inline-block"></span>
            START
          </button>

          <?php if ($next): ?>
            <a href="<?= e($next) ?>" class="flex items-center gap-2 hover:text-pink-500">
              <span class="w-3 h-3 rounded-full border-2 border-gray-400 inline-block"></span>
              NEXT
            </a>
          <?php else: ?>
            <span class="flex items-center gap-2 opacity-50">
              <span class="w-3 h-3 rounded-full border-2 border-gray-400 inline-block"></span>
              NEXT
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <p class="text-center text-xs text-pink-500 mt-2">
      ◀ ▶ browse · ▲ first · ▼ last · 🏠 middle = home · big button = wrap 🎁 · START/⭐ = new memory · 📖 read = search & list
    </p>
  </div>
</section>

<!-- ============ SEARCH BAR & RESULTS CONTAINER (TOGGLED BY "READ") ============ -->
<section
  id="readSection"
  aria-label="Search and all memories"
  class="max-w-xl mx-auto <?= $showReadPanel ? '' : 'hidden' ?>"
>
  <div class="pink-box p-4 space-y-4">
    <!-- Search / filter bar first -->
    <form method="get" class="panel p-2 flex flex-wrap gap-2 items-center">
      <input type="hidden" name="view" value="entry">
      <input type="hidden" name="read" value="1">
      <label class="sr-only" for="q">Search</label>
      <input
        id="q"
        name="q"
        value="<?= e($q) ?>"
        placeholder="🔍 search memories"
        class="flex-1 min-w-[8rem] px-2 py-1 border-2 border-pink-200 rounded-md"
      >
      <label class="sr-only" for="category">Tag</label>
      <select
        id="category"
        name="category"
        class="px-2 py-1 border-2 border-pink-200 rounded-md bg-white"
      >
        <option value="">all tags</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c) ?>" <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="px-3 py-1 rounded-md bg-pink-400 text-white border-2 border-pink-500 hover:bg-pink-500">
        Go
      </button>
    </form>

    <h2 class="text-xl font-semibold text-center">
      🎀 <?= ($q !== '' || $cat !== '') ? 'Search results' : 'All memories' ?> (<?= $count ?>)
    </h2>

    <?php if (!$count): ?>
      <p class="panel p-4 text-center">
        <?= $entries ? 'No journal entries match your search.' : 'Your journal is still empty.' ?>
      </p>
    <?php else: ?>
      <div class="grid sm:grid-cols-2 gap-4">
        <?php foreach ($list as $n => $en): ?>
          <?php
          $story   = (string) ($en['story'] ?? '');
          $preview = strlen($story) > 110 ? substr($story, 0, 110) . '…' : $story;
          ?>
          <a href="<?= e(link_to($base + ['view' => 'entry', 'i' => $n])) ?>" class="panel p-4 block hover:border-pink-400">
            <p class="text-xs text-pink-500"><?= e($en['date']) ?> · #<?= e($en['category']) ?></p>
            <p class="font-semibold break-words"><?= e($en['mood']) ?> <?= e($en['title']) ?></p>
            <p class="text-sm mt-1 break-words"><?= e($preview) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ NEW ENTRY POPUP MODAL (POST) ============ -->
<div
  id="newModal"
  class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-pink-950/40 backdrop-blur-[2px] <?= $errors ? '' : 'hidden' ?>"
  role="dialog"
  aria-modal="true"
  aria-labelledby="newModalTitle"
>
  <section class="panel p-5 w-full max-w-lg max-h-[90vh] overflow-y-auto relative shadow-xl">
    <button
      type="button"
      id="closeModalBtn"
      aria-label="Close popup"
      class="absolute top-3 right-3 w-8 h-8 rounded-full border-2 border-pink-300 bg-pink-50 hover:bg-pink-200 flex items-center justify-center text-lg leading-none"
    >×</button>

    <h2 id="newModalTitle" class="text-xl font-semibold mb-3 pr-8">⭐ Log a new memory</h2>

    <?php if ($errors): ?>
      <div class="bg-pink-100 border-2 border-pink-400 rounded-md p-3 mb-4" role="alert">
        <p class="font-semibold">Oops, fix these first:</p>
        <ul class="list-disc ml-5">
          <?php foreach ($errors as $er): ?>
            <li><?= e($er) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php $inp = 'w-full px-2 py-1.5 border-2 border-pink-200 rounded-md bg-white'; ?>
    <form method="post" enctype="multipart/form-data" class="space-y-3" novalidate>
      <div>
        <label class="block mb-1" for="title">Title</label>
        <input id="title" name="title" value="<?= e($old['title']) ?>" class="<?= $inp ?>">
      </div>

      <div class="grid sm:grid-cols-2 gap-3">
        <div>
          <label class="block mb-1" for="date">Date</label>
          <input id="date" type="date" name="date" value="<?= e($old['date']) ?>" class="<?= $inp ?>">
        </div>

        <div>
          <label class="block mb-1" for="cat2">Tag</label>
          <select id="cat2" name="category" class="<?= $inp ?>">
            <option value="">choose…</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e($c) ?>" <?= $c === $old['category'] ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block mb-1" for="mood">Mood emoji</label>
        <select id="mood" name="mood" class="<?= $inp ?>">
          <option value="">choose…</option>
          <?php foreach ($moods as $emo => $lbl): ?>
            <option value="<?= e($emo) ?>" <?= $emo === $old['mood'] ? 'selected' : '' ?>><?= e($emo) ?> <?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block mb-1" for="story">Description</label>
        <textarea id="story" name="story" rows="4" class="<?= $inp ?>"><?= e($old['story']) ?></textarea>
      </div>

      <div>
        <label class="block mb-1" for="photo">Picture (optional, max 10MB)</label>
        <input id="photo" type="file" name="photo" accept="image/*" class="<?= $inp ?>">
      </div>

      <button class="w-full py-2 rounded-md bg-pink-400 text-white border-2 border-pink-500 hover:bg-pink-500">
        Save memory 💌
      </button>
    </form>
  </section>
</div>

<?php include 'footer.php'; ?>