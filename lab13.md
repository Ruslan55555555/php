# Лабораторна робота №13. Репозиторій на базі PDO та пагінація

## Мета

Перевести сховище завдань із JSON-файлу на реляційну базу даних MySQL через PDO. Реалізувати клас-фабрику `Database`, оновити доменну модель `Task` (з прив'язкою до користувача), розширити інтерфейс сховища та написати `TaskRepository`, що виконує CRUD-операції виключно через підготовлені вирази, а також реалізувати посторінкову навігацію.

## Фрагменти класу TaskRepository

### Метод add()

```php
public function add(int $userId, string $title, ?string $deadline = null): Task
{
    $errors = [];
    $trimmedTitle = trim($title);

    if (empty($trimmedTitle)) {
        $errors['title'] = 'Назва завдання є обов\'язковою для заповнення.';
    } elseif (mb_strlen($trimmedTitle) < 3) {
        $errors['title'] = 'Назва завдання має містити щонайменше 3 символи.';
    }

    if (!empty($deadline) && strtotime($deadline) === false) {
        $errors['deadline'] = 'Вказано некоректний формат дати дедлайну.';
    }

    if (!empty($errors)) {
        throw new ValidationException($errors);
    }

    $sql = '
        INSERT INTO tasks (user_id, title, is_completed, deadline, created_at)
        VALUES (:user_id, :title, 0, :deadline, NOW())
    ';

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([
        ':user_id'  => $userId,
        ':title'    => $trimmedTitle,
        ':deadline' => !empty($deadline) ? $deadline : null,
    ]);

    $newId = (int) $this->pdo->lastInsertId();

    $createdTask = $this->findByIdAndUser($newId, $userId);
    if ($createdTask === null) {
        throw new RuntimeException('Не вдалося отримати створене завдання з бази даних.');
    }

    return $createdTask;
}
```

### Метод findAllByUser()

```php
public function findAllByUser(int $userId, int $page = 1, int $perPage = 5): array
{
    $offset = ($page - 1) * $perPage;

    $sql = '
        SELECT id, user_id, title, is_completed, deadline, created_at, updated_at
        FROM tasks
        WHERE user_id = :user_id
        ORDER BY id DESC
        LIMIT :limit OFFSET :offset
    ';

    $stmt = $this->pdo->prepare($sql);

    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $rows = $stmt->fetchAll();
    return array_map(fn(array $row) => Task::fromArray($row), $rows);
}
```

### Метод complete()

```php
public function complete(int $id, int $userId): bool
{
    $stmt = $this->pdo->prepare('
        UPDATE tasks
        SET is_completed = 1, updated_at = NOW()
        WHERE id = :id AND user_id = :user_id
    ');

    $stmt->execute([
        ':id'      => $id,
        ':user_id' => $userId,
    ]);

    if ($stmt->rowCount() === 0) {
        if ($this->findByIdAndUser($id, $userId) === null) {
            throw new TaskNotFoundException("Завдання з ID {$id} не знайдено або воно належить іншому користувачу.");
        }
    }

    return true;
}
```

### Метод delete()

```php
public function delete(int $id, int $userId): bool
{
    $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        ':id'      => $id,
        ':user_id' => $userId,
    ]);

    if ($stmt->rowCount() === 0) {
        throw new TaskNotFoundException("Неможливо видалити: завдання з ID {$id} не знайдено.");
    }

    return true;
}
```

## Скриншоти

### Пагінація в браузері

![Пагінація сторінок](lab13-pagination.png)

### Таблиця tasks у phpMyAdmin

![Огляд таблиці tasks](lab13-browse.png)

## Контрольні запитання

### 1. PDO та його переваги над mysql_* та процедурним mysqli

**PDO (PHP Data Objects)** — це уніфікований об'єктно-орієнтований інтерфейс доступу до баз даних. Його головна перевага — абстракція від конкретної СКБД: той самий код працює з MySQL, PostgreSQL, SQLite тощо, змінюється лише DSN-рядок.

Порівняно із застарілим `mysql_*` (який уже повністю видалено з PHP) та процедурним `mysqli`:
- **Підготовлені вирази** — нативна підтримка захисту від SQL-ін'єкцій;
- **Винятки** — режим `ERRMODE_EXCEPTION` дозволяє обробляти помилки через `try...catch`;
- **Єдиний API** — незалежно від бази даних використовуються одні й ті ж методи (`prepare`, `execute`, `fetch` тощо);
- **Іменовані параметри** — зручніша прив'язка значень (`:name`) замість позиційних `?`.

### 2. Як підготовлені вирази захищають від SQL-ін'єкцій

Підготовлений вираз розділяє SQL-запит на дві частини: спочатку серверу надсилається **шаблон** запиту з плейсхолдерами (`:value`), а потім — **значення** параметрів окремо. Сервер СКБД обробляє значення виключно як дані, а не як частину синтаксису SQL, тому будь-які символи (`'`, `--`, `;` тощо) у значенні сприймаються буквально і не можуть змінити логіку запиту.

Конкатенація змінних безпосередньо в SQL-рядок є критичною вразливістю, бо зловмисник може «зламати» структуру запиту. Наприклад, конкатенація `"SELECT * FROM tasks WHERE title = '" . $title . "'"` при введенні `' OR '1'='1' --` перетвориться на `... WHERE title = '' OR '1'='1' --` і поверне всі рядки незалежно від фільтра.

### 3. Чому для LIMIT/OFFSET використовується bindValue() з PARAM_INT

Параметри `LIMIT` та `OFFSET` у MySQL мають бути **строго цілими числами**, а не рядками. Коли емуляцію підготовлених виразів вимкнено (`ATTR_EMULATE_PREPARES => false`, що безпечніше), сервер отримує реальний підготовлений вираз і не може «вгадати» тип параметра з контексту.

Масив у `execute()` за замовчуванням прив'язує всі значення як рядки (`PDO::PARAM_STR`), тому `LIMIT '5' OFFSET '0'` може викликати SQL-помилку. Тому для цих параметрів використовується `bindValue(':limit', $perPage, PDO::PARAM_INT)`, який явно вказує цілочисельний тип.

### 4. Призначення PDO::lastInsertId()

`PDO::lastInsertId()` повертає значення автоінкрементного ідентифікатора (`AUTO_INCREMENT`), яке було присвоєно **останньому вставленому рядку** на цьому з'єднанні.

Викликати його треба одразу після успішного `INSERT`. Він потрібен, щоб дізнатися `id` щойно створеного запису — без цього довелося б робити окремий `SELECT`. У репозиторії цей `id` використовується, щоб через `findByIdAndUser()` прочитати повний об'єкт `Task` із бази (разом із `created_at`).

### 5. Як реалізується пагінація в реляційних БД

Пагінація реалізується через SQL-конструкції `LIMIT` (кількість рядків на сторінку) та `OFFSET` (скільки рядків пропустити від початку).

Формула розрахунку зміщення:

```
offset = (page - 1) * perPage
```

Наприклад, при `perPage = 5`:
- сторінка 1 → `offset = 0`, вибираються рядки 0–4;
- сторінка 2 → `offset = 5`, вибираються рядки 5–9;
- сторінка 3 → `offset = 10` і т.д.

Крім зміщення, для коректної навігації потрібно знати загальну кількість записів (через `COUNT(*)`), щоб обчислити загальну кількість сторінок `totalPages = ceil(total / perPage)`.
