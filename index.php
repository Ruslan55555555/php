<?php
$appName = "Task Manager";

$tasks = [
    [
        'id' => 1,
        'title' => 'Виконати лабораторну роботу №5',
        'priority' => 'High',
        'is_completed' => false
    ],
    [
        'id' => 2,
        'title' => 'Прочитати документацію по PHP',
        'priority' => 'Medium',
        'is_completed' => false
    ],
    [
        'id' => 3,
        'title' => 'Налаштувати локальний вебсервер',
        'priority' => 'High',
        'is_completed' => true
    ],
    [
        'id' => 4,
        'title' => 'Підготувати звіт до лабораторної роботи',
        'priority' => 'Low',
        'is_completed' => false
    ],
];

function formatTitle($text, $maxLength = 20) {
    if (mb_strlen($text) > $maxLength) {
        return mb_substr($text, 0, $maxLength) . "...";
    }
    return $text;
}

function getCurrentGreeting() {
    $hour = date('H');
    if ($hour >= 6 && $hour < 12) {
        return "Доброго ранку";
    } elseif ($hour >= 12 && $hour < 18) {
        return "Добрий день";
    } elseif ($hour >= 18 && $hour < 24) {
        return "Добрий вечір";
    }
    return "Доброї ночі";
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title><?= $appName ?></title>
    <style>
        .task-done { color: green; text-decoration: line-through; }
        .task-pending { color: gray; }
    </style>
</head>
<body>
    <header>
        <h1><?= $appName ?></h1>
        <p><?= getCurrentGreeting() ?></p>
    </header>
    <main>
        <a href="create.php">Додати нове завдання</a>

        <ul>
            <?php foreach ($tasks as $task): ?>
                <li class="<?= $task['is_completed'] ? 'task-done' : 'task-pending' ?>">
                    <?= formatTitle($task['title']) ?>
                    <span>(<?= $task['priority'] ?>)</span>
                    <?php if ($task['is_completed']): ?>
                        <span>✔️ Виконано</span>
                    <?php else: ?>
                        <span>🕒 В процесі</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </main>
</body>
</html>
