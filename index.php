<?php
// Holiday Mood Journal - first draft with a little css
// Sophia Ysabel M. Juan | WEBPROG
// TODO: validation, saving to journal.json, navigation

include 'header.php';
?>

<style>
  body {
    font-family: monospace;
    color: #7a3b52;
    background-color: #fde4ec;
    padding: 24px;
  }

  h1 {
    text-align: center;
  }

  form {
    background: #ffffff;
    border: 3px solid #f9c6d6;
    border-radius: 10px;
    padding: 16px;
    max-width: 400px;
    margin: 0 auto;
  }

  input,
  textarea {
    border: 2px solid #f9c6d6;
    border-radius: 6px;
    padding: 4px;
    margin-bottom: 8px;
  }

  button {
    background: #f6aac2;
    color: #ffffff;
    border: 2px solid #e0508a;
    border-radius: 6px;
    padding: 4px 12px;
    cursor: pointer;
  }
</style>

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