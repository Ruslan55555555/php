<?php
$errors = [];
$title = '';
$description = '';
$priority = 'Low';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars(trim($_POST['title'] ?? ''));
    $description = htmlspecialchars(trim($_POST['description'] ?? ''));
    $priority = $_POST['priority'] ?? 'Low';

    if (empty($title)) {
        $errors[] = "Поле Назва є обов'язковим для заповнення!";
    }
    if (empty($description)) {
        $errors[] = "Поле Опис є обов'язковим для заповнення!";
    }

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $maxSize = 2 * 1024 * 1024;
        $allowed = ['jpg', 'jpeg', 'png'];
        $extension = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

        if ($_FILES['avatar']['size'] > $maxSize) {
            $errors[] = "Файл завеликий! Максимальний розмір — 2 МБ.";
        }
        if (!in_array($extension, $allowed)) {
            $errors[] = "Недопустимий формат файлу! Дозволені лише JPG або PNG.";
        }
    } else {
        $errors[] = "Будь ласка, завантажте зображення (JPG або PNG).";
    }

    if (empty($errors)) {
        $targetDir = 'uploads/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $targetFile = $targetDir . basename($_FILES['avatar']['name']);
        move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile);

        echo "<pre>";
        var_dump($_POST);
        var_dump($_FILES);
        echo "</pre>";
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати завдання</title>
    <style>
        .alert-danger { color: red; border: 1px solid red; padding: 10px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <h1>Додати нове завдання</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="create.php" method="POST" enctype="multipart/form-data">
        <label>Назва завдання:</label><br>
        <input type="text" name="title" value="<?= $title ?>"><br><br>

        <label>Опис завдання:</label><br>
        <textarea name="description"><?= $description ?></textarea><br><br>

        <label>Пріоритет:</label>
        <select name="priority">
            <option value="Low" <?= $priority === 'Low' ? 'selected' : '' ?>>Low</option>
            <option value="Medium" <?= $priority === 'Medium' ? 'selected' : '' ?>>Medium</option>
            <option value="High" <?= $priority === 'High' ? 'selected' : '' ?>>High</option>
        </select><br><br>

        <label>Аватар (зображення):</label><br>
        <input type="file" name="avatar" accept="image/png, image/jpeg"><br><br>

        <button type="submit">Зберегти</button>
    </form>

    <p><a href="index.php">Повернутись до списку</a></p>
</body>
</html>
