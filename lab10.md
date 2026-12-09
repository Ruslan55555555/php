# Лабораторна робота 10. ООП: класи Task та TaskRepository

## Клас Task

```php
<?php
declare(strict_types=1);

class Task
{
    public function __construct(
        public readonly int    $id,
        private string         $title,
        private bool           $isCompleted = false,
        private ?string        $deadline    = null,
    ) {
        if (empty(trim($title))) {
            throw new InvalidArgumentException('Назва завдання не може бути порожньою.');
        }
    }

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function isCompleted(): bool { return $this->isCompleted; }
    public function getDeadline(): ?string { return $this->deadline; }

    public function isOverdue(): bool
    {
        if ($this->isCompleted || $this->deadline === null) {
            return false;
        }
        return strtotime($this->deadline) < time();
    }

    public function complete(): void { $this->isCompleted = true; }

    public function getStatusLabel(): string
    {
        if ($this->isCompleted) return 'Виконано';
        if ($this->isOverdue())  return 'Прострочено';
        return 'В процесі';
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'isCompleted' => $this->isCompleted,
            'deadline'    => $this->deadline,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id:          $data['id'],
            title:       $data['title'],
            isCompleted: $data['isCompleted'] ?? false,
            deadline:    $data['deadline']    ?? null,
        );
    }
}
```

**Пояснення методів:**

- `__construct(...)` — конструктор створює об'єкт, приймає всі значення та перевіряє, що `$title` не порожній.
- `getId()`, `getTitle()`, `getDeadline()` — геттери, що повертають відповідні приватні значення.
- `isCompleted()` — повертає `true`, якщо завдання виконане.
- `isOverdue()` — повертає `true`, якщо дедлайн уже минув і завдання ще не виконане.
- `complete()` — позначає завдання виконаним (`$isCompleted = true`).
- `getStatusLabel()` — повертає зрозумілий текст статусу: «Виконано», «Прострочено» або «В процесі».
- `toArray()` — перетворює об'єкт на звичайний масив для збереження в JSON.
- `fromArray($data)` — статичний метод, що створює об'єкт `Task` з масиву, прочитаного з JSON.

## Клас TaskRepository

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/Task.php';

class TaskRepository
{
    /** @var Task[] */
    private array $tasks = [];

    public function __construct(private string $storageFile)
    {
        $this->load();
    }

    public function findAll(): array  { return $this->tasks; }

    public function findById(int $id): ?Task
    {
        foreach ($this->tasks as $task) {
            if ($task->getId() === $id) return $task;
        }
        return null;
    }

    public function add(string $title, ?string $deadline = null): Task
    {
        $task = new Task($this->generateNextId(), $title, false, $deadline);
        $this->tasks[] = $task;
        $this->save();
        return $task;
    }

    public function complete(int $id): bool
    {
        $task = $this->findById($id);
        if (!$task) return false;
        $task->complete();
        $this->save();
        return true;
    }

    public function delete(int $id): bool
    {
        foreach ($this->tasks as $key => $task) {
            if ($task->getId() === $id) {
                unset($this->tasks[$key]);
                $this->tasks = array_values($this->tasks);
                $this->save();
                return true;
            }
        }
        return false;
    }

    public function countCompleted(): int
    {
        return count(array_filter($this->tasks, fn(Task $t) => $t->isCompleted()));
    }

    public function countOverdue(): int
    {
        return count(array_filter($this->tasks, fn(Task $t) => $t->isOverdue()));
    }

    private function generateNextId(): int
    {
        if (empty($this->tasks)) return 1;
        return max(array_map(fn(Task $t) => $t->getId(), $this->tasks)) + 1;
    }

    private function load(): void
    {
        if (!file_exists($this->storageFile)) { $this->tasks = []; return; }
        $data = json_decode(file_get_contents($this->storageFile), true) ?? [];
        $this->tasks = array_map(fn(array $item) => Task::fromArray($item), $data);
    }

    private function save(): void
    {
        $data = array_map(fn(Task $t) => $t->toArray(), $this->tasks);
        file_put_contents(
            $this->storageFile,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
```

**Пояснення методів:**

- `__construct($storageFile)` — зберігає шлях до JSON-файлу і одразу завантажує дані через `load()`.
- `findAll()` — повертає всі завдання.
- `findById($id)` — шукає завдання за ID і повертає його або `null`.
- `add($title, $deadline)` — створює нове завдання з новим ID і зберігає у файл.
- `complete($id)` — позначає завдання виконаним і зберігає зміни.
- `delete($id)` — видаляє завдання за ID і зберігає зміни.
- `countCompleted()` / `countOverdue()` — підраховують кількість виконаних / прострочених завдань.
- `generateNextId()` — повертає наступний вільний ID (максимальний + 1).
- `load()` — читає JSON з файлу та відновлює об'єкти `Task` через `fromArray()`.
- `save()` — перетворює об'єкти в масиви та записує у файл через `json_encode()`.

## Скриншоти

![Вміст tasks.json](lab10-json.png)

![Сторінка зі статусами](lab10-page.png)

## Контрольні запитання

1. Клас — це шаблон, який об'єднує дані (властивості) та поведінку (методи) в одну сутність, тоді як масив — це лише структура «ключ → значення» без методів і типізації. Завдання зручніше представляти об'єктом `Task`, тому що всі операції (`complete()`, `isOverdue()`, `getStatusLabel()`) живуть разом із даними, є інкапсуляція через приватні властивості та перевірка коректності в конструкторі.

2. `private`-властивість доступна лише всередині самого класу. `$title` зроблено `private`, щоб захистити його від прямого змінення зовнішнім кодом (інкапсуляція). Прочитати значення можна лише через геттер `getTitle()`.

3. Рядок `public readonly int $id` — це «constructor property promotion»: він одразу оголошує публічну властивість `$id` типу `int`, яку після створення об'єкта не можна змінити. `$id` є `readonly`, тому що ідентифікатор не повинен змінюватися; `$isCompleted` не є `readonly`, бо він змінюється під час виконання (метод `complete()`).

4. Статичний метод `Task::fromArray($data)` створює об'єкт `Task` зі звичайного масиву (десеріалізація). Він оголошений `static`, тому що викликається на самому класі (`Task::fromArray(...)`) і не потребує вже існуючого об'єкта — це фабричний метод.

5. Під час виклику `$repo->add('Нове завдання')` метод `add()` генерує наступний ID через `generateNextId()`, створює об'єкт `new Task(...)`, додає його в масив `$this->tasks[]` і викликає `save()`. Метод `save()` перетворює кожен об'єкт на масив через `toArray()`, кодує колекцію в JSON за допомогою `json_encode()` і записує результат у файл `tasks.json` через `file_put_contents()`.
