```php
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
```

![](lab4.png)
\
1. DRY принцип, за яким однакову логіку не дублюють, а виносять в одне місце
2. Аргумент це значення, яке передають у функцію під час виклику. Параметр це параметр, якому в оголошенні вже задане значення
3. Якщо у функції немає `return`, вона повертає `null`. Тому після виклику `$x = myFunc();` змінна `$x` отримає значення `null`.
4. Область видимості визначає, де змінна доступна
5.  Функція `substr()` повертає частину рядка. Вона приймає три аргументи: `substr($string, $start, $length)` сам рядок, позицію, з якої почати, і необов'язкову довжину фрагмента.