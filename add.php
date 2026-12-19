<?php
require __DIR__ . '/connect.php';

$errors = [];
$title = '';
$description = '';
$courseId = '';

$stmt = $pdo->query('SELECT CourseId, Course_name FROM Courses ORDER BY CourseId');
$courses = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $courseId = filter_var($_POST['courseId'] ?? '', FILTER_VALIDATE_INT);

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required and must fit the title column.';
    }
    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if ($courseId === false || $courseId < 1) {
        $errors[] = 'Please select a course.';
    } else {
        $check = $pdo->prepare('SELECT CourseId FROM Courses WHERE CourseId = :id');
        $check->execute(['id' => $courseId]);
        if (!$check->fetch()) {
            $errors[] = 'Selected course does not exist.';
        }
    }

    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Resource (Title, Description, Images, CourseId)
                 VALUES (:title, :description, :image, :courseId)'
            );
            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'image' => $imageFile,
                'courseId' => $courseId,
            ]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
  <title>Add Resource - LearnJS</title>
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
      <h1>Add Resource</h1>
      <?php if ($errors): ?>
          <ul class="errors">
          <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
          </ul>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data">
          <label for="title">Title</label>
          <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">
          <label for="description">Description</label>
          <textarea id="description" name="description"><?= htmlspecialchars($description) ?></textarea>
          <label for="courseId">Course</label>
          <select id="courseId" name="courseId">
              <option value="">Select course</option>
              <?php foreach ($courses as $course): ?>
                  <option value="<?= (int) $course['CourseId'] ?>" <?= ((string) $courseId === (string) $course['CourseId']) ? 'selected' : '' ?>><?= htmlspecialchars($course['Course_name']) ?></option>
              <?php endforeach; ?>
          </select>
          <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
          <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">
          <button type="submit">Add</button>
      </form>
      <p><a href="index.php">Back to home</a></p>
    </section>
  </main>
</body>
</html>