<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT ResourceId, Title, Images FROM Resource WHERE ResourceId = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Resource WHERE ResourceId = :id');
        $del->execute(['id' => $id]);
        if (!empty($record['Images'])) {
            $path = __DIR__ . '/uploads/' . basename($record['Images']);
            if (is_file($path)) {
                unlink($path);
            }
        }
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
  <title>Delete Resource - LearnJS</title>
</head>
<body>
  <header>
      <a href="index.php" class="logo">LearnJS</a>
      <ul>
        <li><a href="index.php#home">Home</a></li>
        <li><a href="index.php#lessons">Lessons</a></li>
        <li><a href="index.php#resources">Resources</a></li>
        <li><a href="add.php">Add Resource</a></li>
      </ul>
  </header>
  <main>
    <section>
      <h1>Delete Resource</h1>
      <?php if ($error): ?>
          <p class="error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>
      <p>Are you sure you want to delete
         <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>
      <form method="post">
          <button type="submit">Yes, delete</button>
          <a href="index.php">Cancel</a>
      </form>
    </section>
  </main>
</body>
</html>