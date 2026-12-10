
```
task-manager/
├── public/                       ← DocumentRoot веб-сервера
│   ├── .htaccess
│   ├── index.php                 ← Front Controller
│   └── assets/css/style.css
├── src/                          ← бекенд-код
│   ├── Controllers/
│   │   ├── BaseController.php
│   │   ├── TaskController.php
│   │   └── AuthController.php
│   ├── Models/
│   │   ├── Task.php
│   │   ├── TimestampableTrait.php
│   │   └── Database.php
│   ├── Repositories/
│   │   ├── TaskStorageInterface.php
│   │   └── TaskRepository.php
│   ├── Exceptions/
│   │   ├── TaskManagerException.php
│   │   ├── ValidationException.php
│   │   └── TaskNotFoundException.php
│   └── Router.php
└── views/
    ├── layouts/main.php
    ├── tasks/
    │   ├── index.php
    │   └── create.php
    └── auth/login.php
```


```php
public function dispatch(string $method, string $uri): void
{
    $path = parse_url($uri, PHP_URL_PATH) ?? '/';

    if ($path !== '/' && str_ends_with($path, '/')) {
        $path = rtrim($path, '/');
    }

    $method = strtoupper($method);

    if (!isset($this->routes[$method][$path])) {
        $this->handleNotFound($method, $path);
        return;
    }

    [$controllerClass, $actionMethod] = $this->routes[$method][$path];

    if (!class_exists($controllerClass)) {
        throw new RuntimeException("Клас контролера '{$controllerClass}' не знайдено.");
    }

    $controller = new $controllerClass();

    if (!method_exists($controller, $actionMethod)) {
        throw new RuntimeException("Метод '{$actionMethod}' не знайдено в класі '{$controllerClass}'.");
    }

    $controller->$actionMethod();
}
```

```php
protected function render(string $view, array $data = []): void
{
    extract($data);

    $viewFile = __DIR__ . '/../../views/' . $view . '.php';

    if (!file_exists($viewFile)) {
        throw new RuntimeException("Файл представлення не знайдено: {$viewFile}");
    }

    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    $layoutFile = __DIR__ . '/../../views/layouts/main.php';

    if (!file_exists($layoutFile)) {
        throw new RuntimeException("Файл макета не знайдено: {$layoutFile}");
    }

    require $layoutFile;
}
```

![](lab14-structure.png)

![](lab14-index.png)

![](lab14-404.png)


Паттерн MVC розділяє застосунок на три незалежні частини:

- Model — відповідає за дані та бізнес-логіку. У нашому проєкті це класи `Task`, `TaskRepository`, `Database`: вони працюють із базою даних, валідують і зберігають завдання, нічого не знаючи про HTML чи HTTP.

- View — відповідає за відображення. Це шаблони у `views/`, які отримують уже підготовлені дані та генерують HTML, не містять бізнес-логіки.

- Controller — приймає HTTP-запит, викликає модель для отримання/зміни даних і передає результат у представлення. У нас це `TaskController` та `AuthController`.


Front Controller — це єдина точка входу для всіх запитів. У нашому проєкті це `public/index.php`: усі запити надходять саме сюди, маршрутизатор визначає відповідний контролер і метод.

Переваги порівняно зі «сторінка = окремий PHP-файл»:
- Єдине місце для ініціалізації
- Централізована маршрутизація та контроль доступу
- Немає дублювання спільного коду в кожному файлі
- Безпечніше: лише один публічний скрипт, уся логіка за межами DocumentRoot
- Легше підтримувати та масштабувати.
 
Каталог `public/` — це єдине місце, яке веб-сервер «віддає» клієнтам. Якщо DocumentRoot вказувати на корінь проєкту, то будь-хто через браузер зможе відкрити `src/Router.php` або `src/Models/Database.php` і побачити вихідний код, включаючи логіку підключення до бази та логіку бізнес-правил.

Тому `src/`  та `views/`  розміщуються за межами `public/` — вони недосяжні для прямого HTTP-завантаження, але доступні PHP-коду через файлову систему. Це критично важливо для безпеки застосунку.

  
Клас `Router` зберігає таблицю маршрутів `[МЕТОД => [ШЛЯХ => [Контролер, Метод]]]`. Під час `dispatch()` він отримує HTTP-метод і URI, знаходить відповідний запис у таблиці та викликає потрібний метод контролера.

Виклик `parse_url($uri, PHP_URL_PATH)` потрібен, щоб відокремити шлях від GET-параметрів. Наприклад, запит `/tasks?page=2` у `$_SERVER['REQUEST_URI']` приходить як рядок `/tasks?page=2`. Якби ми порівнювали цей рядок безпосередньо з маршрутом `/tasks`, збіг би не відбувся. `parse_url(..., PHP_URL_PATH)` повертає лише `/tasks`, і маршрут коректно знаходиться, а параметр `page` читається окремо через `$_GET`.


`extract($data)` перетворює ключі асоціативного масиву на локальні змінні. Тобто передавши `['tasks' => [...], 'page' => 1]`, у шаблоні стають доступні звичайні змінні `$tasks` та `$page` — це робить шаблони читабельними, без звертань до `$data['tasks']`.

Буферизація виводу працює так:
- `ob_start()` — починає накопичувати весь вивід у буфер замість виведення в браузер;
- `require $viewFile` — шаблон генерує HTML, який потрапляє в буфер;
- `ob_get_clean()` — повертає накопичений HTML у змінну `$content` та очищає буфер.

Далі цей `$content` підставляється в загальний макет `layouts/main.php`. Такий підхід дозволяє тримати шаблони «чистими» — вони містять лише розмітку та виведення змінних, а вся логіка залишається в контролері/базовому контролері.
