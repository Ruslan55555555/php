<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<pre>";
    var_dump($_POST);
    echo "</pre>";
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати завдання</title>
</head>
<body>
    <h1>Додати нове завдання</h1>

    <form action="create.php" method="POST">
        <label>Назва завдання:</label><br>
        <input type="text" name="title"><br><br>

        <label>Опис завдання:</label><br>
        <textarea name="description"></textarea><br><br>

        <label>Пріоритет:</label>
        <select name="priority">
            <option value="Low">Low</option>
            <option value="Medium">Medium</option>
            <option value="High">High</option>
        </select><br><br>

        <button type="submit">Зберегти</button>
    </form>

    <p><a href="index.php">Повернутись до списку</a></p>
</body>
</html>
