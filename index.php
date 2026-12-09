<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/Task.php';
require_once __DIR__ . '/TaskRepository.php';

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$repo = new TaskRepository(__DIR__ . '/tasks.json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = trim($_POST['title'] ?? '');
        $deadline = trim($_POST['deadline'] ?? '') ?: null;
        if (!empty($title)) {
            $repo->add($title, $deadline);
        }
    }

    if ($action === 'complete') {
        $repo->complete((int) ($_POST['id'] ?? 0));
    }

    if ($action === 'delete') {
        $repo->delete((int) ($_POST['id'] ?? 0));
    }

    header('Location: index.php');
    exit;
}

$tasks = $repo->findAll();
$appName = "Task Manager";
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title><?= $appName ?></title>
    <style>
        .task-done { color: green; text-decoration: line-through; }
        .task-pending { color: gray; }
        .task-overdue { color: red; }
        .stats { border: 1px solid #ccc; padding: 8px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <header>
        <h1><?= $appName ?></h1>
        <p>Привіт, <?= $_SESSION['user_name'] ?>! <a href="logout.php">Вийти</a></p>
    </header>

    <div class="stats">
        Всього: <?= count($tasks) ?> |
        Виконано: <?= $repo->countCompleted() ?> |
        Прострочено: <?= $repo->countOverdue() ?>
    </div>

    <h2>Додати завдання</h2>
    <form action="index.php" method="POST">
        <input type="hidden" name="action" value="add">
        <input type="text" name="title" placeholder="Назва завдання">
        <input type="date" name="deadline">
        <button type="submit">Додати</button>
    </form>

    <ul>
        <?php foreach ($tasks as $task): ?>
            <li class="<?= $task->isCompleted() ? 'task-done' : ($task->isOverdue() ? 'task-overdue' : 'task-pending') ?>">
                <?= htmlspecialchars($task->getTitle()) ?>
                <span><?= $task->getStatusLabel() ?></span>
                <?php if ($task->getDeadline()): ?>
                    <span>(до: <?= htmlspecialchars($task->getDeadline()) ?>)</span>
                <?php endif; ?>
                <form action="index.php" method="POST" style="display:inline">
                    <input type="hidden" name="action" value="complete">
                    <input type="hidden" name="id" value="<?= $task->getId() ?>">
                    <button type="submit">✓</button>
                </form>
                <form action="index.php" method="POST" style="display:inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $task->getId() ?>">
                    <button type="submit">✕</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
