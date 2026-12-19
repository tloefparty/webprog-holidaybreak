<?php
// Holiday Mood Journal - first draft
// Sophia Ysabel M. Juan | WEBPROG
// TODO: add css, validation, saving to journal.json, navigation

include 'header.php';
?>

<h1>Holiday Journal</h1>

<form method="post">
  Title: <input name="title"><br>
  Date: <input name="date"><br>
  Story: <textarea name="story"></textarea><br>
  <button>save</button>
</form>

<?php if (!empty($_POST)): ?>
  <p>You wrote: <?= htmlspecialchars($_POST['title'] ?? '') ?></p>
<?php endif; ?>

<?php include 'footer.php'; ?>
