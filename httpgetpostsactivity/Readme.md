Вот **чёткая и проверенная инструкция** по именованию кастомных действий (активити) в Bitrix, основанная на официальной документации, поведении ядра и практическом опыте.

---

## ✅ Правила именования кастомного действия в Bitrix

### 1. **Имя папки**
- Должно быть **в нижнем регистре**, без пробелов и спецсимволов.
- Рекомендуется использовать **английские слова**, например: `httpgetpostsactivity`, `sendtelegrammessage`, `helloworldactivity`.
- Это **идентификатор действия** в системе.

> Пример:  
> `/local/activities/custom/httpgetpostsactivity/`

---

### 2. **Имя PHP-файла с классом**
- **Обязательно совпадает с именем папки** + `.php`.
- Всегда в **нижнем регистре**.

> Пример:  
> `/local/activities/custom/httpgetpostsactivity/httpgetpostsactivity.php`

---

### 3. **Имя класса в PHP-файле**
- **Обязательно начинается с префикса `CBP`**.
- Заканчивается на `Activity`.
- Используется **CamelCase**.

> Пример:
> ```php
> class CBPHttpGetPostsActivity extends BaseActivity
> ```

> ❗ Это **обязательное соглашение Bitrix**. Все действия в ядре так устроены:
> - `CBPSetVariableActivity`
> - `CBPDocumentActivity`
> - `CBPSendEmailActivity`

---

### 4. **Поле `"CLASS"` в `.description.php`**
- Указывается **без префикса `CBP`** и **без суффикса `Activity`**.
- Это **логическое имя действия**, по которому Bitrix найдёт класс.

> Пример:
> ```php
> "CLASS" => "HttpGetPosts"
> ```
> или (если вы включили `Activity` в логическое имя):
> ```php
> "CLASS" => "HttpGetPostsActivity"
> ```

> ⚠️ Bitrix **автоматически добавит `CBP` в начало** при загрузке:
> - `"CLASS" => "HttpGetPosts"` → ищет `CBPHttpGetPosts`
> - `"CLASS" => "HttpGetPostsActivity"` → ищет `CBPHttpGetPostsActivity`

> ✅ **Рекомендуется**: включать `Activity` в логическое имя для ясности:
> ```php
> "CLASS" => "HttpGetPostsActivity"
> ```

---

### 5. **Файл `.description.php`**
- Лежит в той же папке, что и PHP-файл.
- Содержит массив `$arActivityDescription`.

> Пример:
> ```php
> <?php
> if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
> 
> $arActivityDescription = [
>     "NAME"        => "HTTP GET: Получить посты",
>     "DESCRIPTION" => "Запрашивает посты из JSONPlaceholder",
>     "TYPE"        => "activity",
>     "CLASS"       => "HttpGetPostsActivity", // ← без CBP!
>     "JSCLASS"     => "BizProcActivity",
>     "CATEGORY"    => ["ID" => "other"],
> ];
> ```

---

### 6. **Итоговое соответствие**

| Элемент | Значение |
|--------|--------|
| Папка | `httpgetpostsactivity` |
| Файл с классом | `httpgetpostsactivity.php` |
| Имя класса в файле | `CBPHttpGetPostsActivity` |
| `"CLASS"` в `.description.php` | `"HttpGetPostsActivity"` |

> ✅ Bitrix:
> - Найдёт папку → загрузит `httpgetpostsactivity.php` →
> - Увидит `"CLASS" => "HttpGetPostsActivity"` →
> - Попытается создать объект `CBPHttpGetPostsActivity` →
> - Найдёт ваш класс → действие работает.

---

## 🚫 Частые ошибки

| Ошибка | Последствие |
|-------|-------------|
| Класс без `CBP` | Bitrix не найдёт класс → «Действие не найдено» |
| Имя файла ≠ имени папки | Bitrix не подключит файл → класс не загрузится |
| `"CLASS"` с `CBP` | Bitrix попытается найти `CBCBP...` → ошибка |
| Имя папки с заглавной буквы (на Linux) | Файл не найден → действие не работает |

---

## 💡 Совет

Если сомневаетесь — посмотрите, как сделаны стандартные действия:

```bash
/bitrix/activities/bitrix/setvariable/
├── .description.php        # "CLASS" => "SetVariableActivity"
└── setvariable.php         # class CBPSetVariableActivity
```

Следуйте той же схеме.

---

Теперь вы можете создавать любые кастомные действия — и они будут работать стабильно.