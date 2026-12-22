<?php
// Holiday Mood Journal - second version (styling + navigation)
// Sophia Ysabel M. Juan | WEBPROG

// ---------- Setup ----------
$dataFile   = __DIR__ . '/journal.json';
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

// ---------- Load entries ----------
$entries = [];
if (file_exists($dataFile)) {
    $decoded = json_decode(file_get_contents($dataFile), true);
    if (is_array($decoded)) {
        $entries = $decoded;
    }
}

// ---------- POST + validation ----------
$errors = [];
$old    = ['title' => '', 'date' => '', 'category' => '', 'mood' => '', 'story' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    if (strlen($old['title']) < 3) {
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

    if (strlen($old['story']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }

    if (!$errors) {
        $old['id'] = uniqid('e');
        array_unshift($entries, $old);

        file_put_contents(
            $dataFile,
            json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        header('Location: index.php?i=0&saved=1');
        exit;
    }
}

// ---------- Search / filter + navigation ----------
$q   = trim($_GET['q'] ?? '');
$cat = in_array($_GET['category'] ?? '', $categories, true) ? $_GET['category'] : '';

$list = array_values(array_filter($entries, function ($en) use ($q, $cat) {
    if ($cat !== '' && ($en['category'] ?? '') !== $cat) {
        return false;
    }
    if ($q === '') {
        return true;
    }
    $hay = ($en['title'] ?? '') . ' ' . ($en['story'] ?? '') . ' ' . ($en['category'] ?? '');
    return stripos($hay, $q) !== false;
}));

$count = count($list);
$i     = max(0, min((int) ($_GET['i'] ?? 0), max(0, $count - 1)));
$cur   = $count ? $list[$i] : null;
$base  = ['q' => $q, 'category' => $cat];
$prev  = $i > 0 ? link_to($base + ['i' => $i - 1]) : null;
$next  = $i < $count - 1 ? link_to($base + ['i' => $i + 1]) : null;

$pageTitle = 'Holiday Mood Journal';
include 'header.php';
?>

<?php if (isset($_GET['saved'])): ?>
  <div class="panel p-3 text-center">💌 Saved to your journal!</div>
<?php endif; ?>

<!-- ============ CONSOLE ============ -->
<section aria-label="Journal console" class="max-w-xl mx-auto">
  <div class="pink-box p-3 sm:p-4">
    <div class="panel p-3 sm:p-4 min-h-[14rem] text-sm sm:text-base leading-relaxed">
      <?php if ($cur): ?>
        <p class="text-pink-500 text-xs"><?= e($cur['date']) ?> · memory <?= $i + 1 ?>/<?= $count ?></p>
        <p class="font-semibold text-lg break-words"><?= e($cur['mood']) ?> <?= e($cur['title']) ?></p>
        <p class="mt-1"><span class="chip px-2 text-xs">#<?= e($cur['category']) ?></span></p>
        <p class="mt-2 break-words whitespace-pre-line"><?= e($cur['story']) ?></p>
      <?php else: ?>
        <p class="font-semibold">🕊️ Nothing here yet</p>
        <p class="mt-2">
          <?= $entries ? 'No memories match that search.' : 'Your journal is empty. Add your first memory below!' ?>
        </p>
      <?php endif; ?>
    </div>

    <!-- Navigation buttons -->
    <div class="flex justify-center gap-3 mt-3">
      <?php
      $btn = 'px-4 py-2 rounded-md border-2 ';
      $on  = 'bg-gray-200 border-gray-400 hover:bg-pink-200';
      $off = 'bg-gray-100 border-gray-300 text-gray-300';
      ?>
      <?php if ($count): ?>
        <a href="<?= e(link_to($base + ['i' => 0])) ?>" class="<?= $btn . $on ?>">▲ first</a>
      <?php endif; ?>

      <?php if ($prev): ?>
        <a href="<?= e($prev) ?>" class="<?= $btn . $on ?>">◀ prev</a>
      <?php else: ?>
        <span class="<?= $btn . $off ?>">◀ prev</span>
      <?php endif; ?>

      <a href="index.php" class="<?= $btn ?> bg-pink-200 border-pink-400 hover:bg-pink-300">🏠 home</a>

      <?php if ($next): ?>
        <a href="<?= e($next) ?>" class="<?= $btn . $on ?>">next ▶</a>
      <?php else: ?>
        <span class="<?= $btn . $off ?>">next ▶</span>
      <?php endif; ?>

      <?php if ($count): ?>
        <a href="<?= e(link_to($base + ['i' => $count - 1])) ?>" class="<?= $btn . $on ?>">▼ last</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ SEARCH ============ -->
<section aria-label="Search memories" class="max-w-xl mx-auto">
  <form method="get" class="panel p-2 flex flex-wrap gap-2 items-center">
    <label class="sr-only" for="q">Search</label>
    <input id="q" name="q" value="<?= e($q) ?>" placeholder="🔍 search memories"
           class="flex-1 min-w-[8rem] px-2 py-1 border-2 border-pink-200 rounded-md">
    <label class="sr-only" for="category">Tag</label>
    <select id="category" name="category" class="px-2 py-1 border-2 border-pink-200 rounded-md bg-white">
      <option value="">all tags</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= e($c) ?>" <?= $c === $cat ? 'selected' : '' ?>><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="px-3 py-1 rounded-md bg-pink-400 text-white border-2 border-pink-500 hover:bg-pink-500">Go</button>
  </form>
</section>

<!-- ============ NEW ENTRY FORM ============ -->
<section aria-label="New memory" class="max-w-xl mx-auto">
  <div class="panel p-5">
    <h2 class="text-xl font-semibold mb-3">⭐ Log a new memory</h2>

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
    <form method="post" class="space-y-3" novalidate>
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

      <button class="w-full py-2 rounded-md bg-pink-400 text-white border-2 border-pink-500 hover:bg-pink-500">
        Save memory 💌
      </button>
    </form>
  </div>
</section>

<?php include 'footer.php'; ?>
