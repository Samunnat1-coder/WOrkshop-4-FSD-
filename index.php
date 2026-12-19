<?php
require __DIR__ . '/connect.php';

$stmt = $pdo->query('SELECT CourseId, Course_name, Duration FROM Courses ORDER BY CourseId');
$courses = $stmt->fetchAll();

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'r.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'r.CourseId = :filter';
    $params['filter'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Resource r JOIN Courses c ON r.CourseId = c.CourseId';
$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = 'SELECT r.ResourceId, r.Title, r.Description, r.Images, r.CourseId, c.Course_name'
     . $fromSql . $whereSql
     . ' ORDER BY r.ResourceId DESC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$totalWeeks = 0;
foreach ($courses as $course) {
    $totalWeeks += (int) $course['Duration'];
}

function formatDuration($weeks) {
    return $weeks . " weeks";
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <title>LearnJS</title>
</head>
<body>
  <header>
      <a href="#" class="logo">LearnJS</a>
      <ul>
        <li><a href="#home">Home</a></li>
        <li><a href="#lessons">Lessons</a></li>
        <li><a href="#resources">Resources</a></li>
        <li><a href="add.php">Add Resource</a></li>
        <li><a href="#footer">About us</a></li>
      </ul>
  </header>

  <main>
    <section id="home">
            <h1>Welcome to LearnJS Learning Platform</h1>

            <p>
                LearnJS is a student learning platform that provides
                simple JavaScript lessons, tutorials, multimedia content, and
                useful study materials for beginner students.
            </p>
            <figure>
                <img src="images/study.jpg" alt="Students studying together" width="600">

                <figcaption>Students learning and practicing JavaScript together.</figcaption>
            </figure>
        </section>

     <section id="lessons">
            <h2>Featured Lessons</h2>

            <?php foreach (array_slice($courses, 0, 4) as $course): ?>
            <article>
                <h3><?= htmlspecialchars($course['Course_name']) ?></h3>
                <p>Duration: <?= htmlspecialchars($course['Duration']) ?></p>
            </article>
            <?php endforeach; ?>

            <h2>Beginner Courses</h2>

            <?php foreach (array_slice($courses, 0, 2) as $course): ?>
            <article>
                <h3><?= htmlspecialchars($course['Course_name']) ?></h3>
                <p>Duration: <?= htmlspecialchars($course['Duration']) ?></p>
            </article>
            <?php endforeach; ?>

            <h2>Course at a glance</h2>

            <article>
                <ul>
                    <?php foreach ($courses as $course): ?>
                    <li><?= htmlspecialchars($course['Course_name']) ?> (<?= htmlspecialchars($course['Duration']) ?>)</li>
                    <?php endforeach; ?>
                </ul>
                <p>Total study time: <?= formatDuration($totalWeeks) ?></p>
            </article>
        </section>

        <section id="tutorials">

            <h2>Tutorials</h2>

            <p>
                Short video explaining JavaScript.
            </p>

            <video controls>
                <source src="media/js-video.mp4" type="video/mp4">
            </video>

            <p>
                Audio explaining JavaScript.
            </p>

            <audio controls>
                <source src="media/js-audio.mp3" type="audio/mpeg">
            </audio>

        </section>

        <section id="resources">

            <h2>Learning Resources</h2>

            <p>Students can access the following study materials:</p>

            <ul>
                <li>Lesson Notes</li>
                <li>Practice Exercises</li>
                <li>Example Code Files</li>
                <li>Revision Audio</li>
            </ul>

            <form method="get" action="index.php">
                <input type="search" name="q" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                <select name="filter">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int) $course['CourseId'] ?>" <?= ((string) $filter === (string) $course['CourseId']) ? 'selected' : '' ?>><?= htmlspecialchars($course['Course_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Search</button>
                <a href="index.php">Reset</a>
            </form>

            <section class="resource-grid">
            <?php if (!$rows): ?>
                <p>No records found.</p>
            <?php endif; ?>

            <?php foreach ($rows as $row): ?>
                <article class="card">
                    <?php if (!empty($row['Images'])): ?>
                        <img src="uploads/<?= rawurlencode($row['Images']) ?>" alt="">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($row['Title']) ?></h3>
                    <p><?= htmlspecialchars($row['Description'] ?? '') ?></p>
                    <p>Course: <?= htmlspecialchars($row['Course_name']) ?></p>
                    <a href="edit.php?id=<?= (int) $row['ResourceId'] ?>">Edit</a>
                    <a href="delete.php?id=<?= (int) $row['ResourceId'] ?>">Delete</a>
                </article>
            <?php endforeach; ?>
            </section>

            <p>
            <?php
            for ($i = 1; $i <= $totalPages; $i++) {
                $linkParams = ['page' => $i];
                if ($search !== '') {
                    $linkParams['q'] = $search;
                }
                if ($filter !== '') {
                    $linkParams['filter'] = $filter;
                }
                $url = 'index.php?' . http_build_query($linkParams);
                echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
            }
            ?>
            </p>

        </section>


  </main>

  <footer id="footer">

        <h2>Contact Information</h2>

        <p>Email: herald@college.com</p>
        <p>Phone: 9815252325</p>

        <p>&copy; Thank You For Visiting.</p>
    </footer>
</body>
</html>