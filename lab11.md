# Лабораторна робота 11. ООП: інтерфейси, трейти та винятки

## TaskStorageInterface.php

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/Task.php';

interface TaskStorageInterface
{
    public function findAll(): array;
    public function findById(int $id): ?Task;
    /** @throws ValidationException */
    public function add(string $title, ?string $deadline = null): Task;
    /** @throws TaskNotFoundException */
    public function complete(int $id): bool;
    /** @throws TaskNotFoundException */
    public function delete(int $id): bool;
    public function countCompleted(): int;
    public function countOverdue(): int;
}
```

## TimestampableTrait.php

```php
<?php
declare(strict_types=1);

trait TimestampableTrait
{
    private string $createdAt;
    private ?string $updatedAt = null;

    public function initTimestamps(?string $createdAt = null, ?string $updatedAt = null): void
    {
        $this->createdAt = $createdAt ?? date('Y-m-d H:i:s');
        $this->updatedAt = $updatedAt;
    }

    public function touch(): void
    {
        $this->updatedAt = date('Y-m-d H:i:s');
    }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
}
```

## Exceptions.php

```php
<?php
declare(strict_types=1);

class TaskManagerException extends RuntimeException {}

class TaskNotFoundException extends TaskManagerException
{
    public function __construct(int $taskId)
    {
        parent::__construct("Завдання з ідентифікатором #{$taskId} не знайдено.", 404);
    }
}

class ValidationException extends TaskManagerException
{
    private array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct('Помилка валідації даних форми: ' . implode(', ', $errors), 422);
    }

    public function getErrors(): array { return $this->errors; }
}
```

## Task.php (фрагмент — підключення трейта та серіалізація)

```php
class Task
{
    use TimestampableTrait;

    public function __construct(
        public readonly int $id,
        private string $title,
        private bool $isCompleted = false,
        private ?string $deadline = null,
        ?string $createdAt = null,
        ?string $updatedAt = null,
    ) {
        $this->initTimestamps($createdAt, $updatedAt);
    }

    public function complete(): void
    {
        $this->isCompleted = true;
        $this->touch(); // оновлює мітку часу модифікації
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'isCompleted' => $this->isCompleted,
            'deadline'    => $this->deadline,
            'createdAt'   => $this->getCreatedAt(),
            'updatedAt'   => $this->getUpdatedAt(),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id:          (int) $data['id'],
            title:       (string) $data['title'],
            isCompleted: (bool) ($data['isCompleted'] ?? false),
            deadline:    $data['deadline'] ?? null,
            createdAt:   $data['createdAt'] ?? null,
            updatedAt:   $data['updatedAt'] ?? null,
        );
    }
}
```

## TaskRepository.php (фрагмент — валідація та винятки)

```php
class TaskRepository implements TaskStorageInterface
{
    public function add(string $title, ?string $deadline = null): Task
    {
        $errors = [];
        $cleanTitle = trim($title);

        if ($cleanTitle === '') {
            $errors[] = 'Назва завдання є обов\'язковою для заповнення.';
        } elseif (mb_strlen($cleanTitle) < 3) {
            $errors[] = 'Назва завдання повинна містити щонайменше 3 символи.';
        }

        if ($deadline !== null && $deadline !== '') {
            if (strtotime($deadline) === false) {
                $errors[] = 'Вказано некоректну дату дедлайну.';
            }
        } else {
            $deadline = null;
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $task = new Task($this->generateNextId(), $cleanTitle, false, $deadline);
        $this->tasks[] = $task;
        $this->save();
        return $task;
    }

    public function complete(int $id): bool
    {
        $task = $this->findById($id);
        if ($task === null) {
            throw new TaskNotFoundException($id);
        }
        $task->complete();
        $this->save();
        return true;
    }
}
```

## index.php (фрагмент — try/catch/finally)

```php
try {
    if ($action === 'add') {
        $title    = $_POST['title'] ?? '';
        $deadline = trim($_POST['deadline'] ?? '') ?: null;
        $repo->add($title, $deadline);
        $_SESSION['feedback'] = 'Завдання успішно додано!';
        header('Location: index.php');
        exit;
    }
    // ... complete, delete ...
} catch (ValidationException $e) {
    $formErrors = $e->getErrors();
} catch (TaskNotFoundException $e) {
    $formErrors = [$e->getMessage()];
} catch (TaskManagerException $e) {
    $formErrors = ['Помилка програми: ' . $e->getMessage()];
} catch (Throwable $e) {
    $formErrors = ['Критичний збій обробки запиту.'];
} finally {
    // код тут виконується завжди
}
```

## Скриншоти

![Помилки валідації](lab11-errors.png)

![Завдання з міткою часу створення](lab11-created.png)

![Оновлення мітки часу після виконання](lab11-updated.png)

## Фрагмент tasks.json

```json
[
  {
    "id": 1,
    "title": "Тестове завдання",
    "isCompleted": true,
    "deadline": null,
    "createdAt": "2026-12-10 12:00:00",
    "updatedAt": "2026-12-10 12:05:00"
  }
]
```

## Контрольні запитання

1. Інтерфейс (`interface`) описує лише контракт — сигнатури методів без реалізації, тоді як абстрактний клас (`abstract class`) може містити й спільну реалізацію, і стан (властивості). Для сховища обрано саме інтерфейс, тому що різні сховища (JSON, MySQL) не мають спільної реалізації — спільним є лише набір операцій. До того ж клас може реалізувати кілька інтерфейсів, а наслідувати лише один клас.

2. Підключення через `TaskStorageInterface` означає, що контролер (index.php) залежить від абстракції, а не від конкретного `TaskRepository`. Щоб перейти на MySQL, достатньо створити новий клас (наприклад, `MySqlTaskRepository`) із тим самим інтерфейсом, але з реалізацією через PDO, і підставити його — весь інший код не зміниться, бо виклики методів (`findAll`, `add`, `complete` тощо) залишаються тими самими.

3. `TimestampableTrait` розв'язує проблему відсутності множинного наслідування в PHP: не можна успадкувати один клас від кількох батьків, а трейт дозволяє «домішувати» спільну поведінку (властивості `$createdAt`/`$updatedAt` та методи) одразу в кілька незалежних класів, не вибудовуючи ієрархію наслідування.

4. Блоки `catch` перевіряються зверху вниз і спрацьовує перший збіг типу. Оскільки `ValidationException` і `TaskNotFoundException` успадковують від `TaskManagerException`, а той — від `Throwable`, конкретні catch-блоки мусять стояти раніше за загальні. Інакше `catch (TaskManagerException $e)` чи `catch (Throwable $e)` перехопив би виняток першим, і специфічна обробка ніколи б не виконалась.

5. Код у блоці `finally` виконується завжди — і коли виняток виник, і коли ні, і навіть після `return` у секції `try`. Туди виносять звільнення ресурсів, яке має відбутися за будь-яких умов: закриття файлових дескрипторів, з'єднань із базою даних, зняття блокувань, завершальний аудит.
