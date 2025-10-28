<?php
// 🔒 Защита от прямого запуска файла в браузере.
// Этот код гарантирует, что файл может работать ТОЛЬКО внутри системы Bitrix.
// Если кто-то попытается открыть его напрямую — ничего не произойдёт (и это правильно!).
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

// 📦 Подключаем нужные классы из ядра Bitrix
use Bitrix\Bizproc\Activity\BaseActivity;      // Базовый класс для простых действий БП
use Bitrix\Bizproc\FieldType;                  // Типы данных: строка, число, логическое и т.д.
use Bitrix\Main\ErrorCollection;               // Специальный объект для сбора ошибок
use Bitrix\Main\Web\HttpClient;                // Готовый инструмент для HTTP-запросов
use Bitrix\Bizproc\Activity\PropertiesDialog;  // Класс для работы с настройками действия

// 🧩 Название класса ОБЯЗАТЕЛЬНО начинается с "CBP" и заканчивается на "Activity"
// Это правило Bitrix — так система понимает, что это действие бизнес-процесса.
class CBPHttpGetPostsActivity extends BaseActivity
{
    // 🛠 Конструктор — вызывается один раз при создании действия
    public function __construct($name)
    {
        // Всегда вызываем конструктор родительского класса (обязательно!)
        parent::__construct($name);

        // 💡 $this->arProperties — список ВСЕХ свойств действия:
        // - входные (которые можно настроить в редакторе),
        // - выходные (которые возвращаются в БП).
        $this->arProperties = [
            'Title'       => '',        // Стандартное поле: заголовок блока в редакторе БП
            'Url'         => '',        // ← Входной параметр: URL, который укажет пользователь
            'Result'      => null,      // ← Выходной параметр: результат запроса (JSON)
            'HttpStatus'  => null,      // ← Выходной: HTTP-статус (200, 404 и т.д.)
            'HasError'    => null,      // ← Выходной: была ли ошибка?
            'ErrorMessage' => null,     // ← Выходной: текст ошибки
        ];

        // 🏷 Указываем тип данных для КАЖДОГО свойства.
        // Это нужно, чтобы Bitrix знал, как обрабатывать эти значения.
        $this->SetPropertiesTypes([
            'Url'         => ['Type' => FieldType::STRING], // URL — это текст
            'Result'      => ['Type' => FieldType::STRING], // Результат — тоже текст (JSON)
            'HttpStatus'  => ['Type' => FieldType::INT],    // Статус — целое число
            'HasError'    => ['Type' => FieldType::BOOL],   // Флаг ошибки — да/нет (true/false)
            'ErrorMessage' => ['Type' => FieldType::STRING],// Ошибка — текст
        ]);
    }

    // 📍 Этот метод помогает Bitrix найти текущий файл.
    // Нужен для внутренней работы (например, для загрузки переводов).
    protected static function getFileName(): string
    {
        return __FILE__;
    }

    // 🎛 Этот метод ОПИСЫВАЕТ поля, которые появятся при настройке действия в редакторе БП.
    // Он вызывается ТОЛЬКО при открытии окна настроек — не при выполнении!
    public static function getPropertiesDialogMap(?PropertiesDialog $dialog = null): array
    {
        return [
            // Ключ 'Url' должен совпадать с именем свойства в $this->arProperties
            'Url' => [
                'Name'        => 'URL для GET-запроса',        // Как поле будет называться в интерфейсе
                'FieldName'   => 'url',                        // Техническое имя (для HTML-формы)
                'Type'        => FieldType::STRING,            // Тип поля: текстовое
                'Required'    => true,                         // Обязательное для заполнения
                'Default'     => 'https://jsonplaceholder.typicode.com/posts', // Значение по умолчанию
                'Description' => 'Укажите полный URL (начинается с http:// или https://)',
            ],
        ];
    }

    // ⚙️ Основной метод — выполняется КАЖДЫЙ РАЗ, когда действие запускается в БП.
    // Он НЕ принимает параметров, но ДОЛЖЕН вернуть объект ErrorCollection.
    protected function internalExecute(): ErrorCollection
    {
        // Получаем "пустую коробку" для ошибок от родителя.
        $errors = parent::internalExecute();

        // 🔹 Получаем URL, который пользователь ввёл в настройках действия.
        // trim() убирает пробелы в начале и конце (на случай, если пользователь ошибся).
        $url = trim($this->Url);

        // 🔍 Проверка 1: URL не пустой?
        if (empty($url)) {
            // Заполняем выходные параметры — чтобы другие шаги БП знали, что произошла ошибка.
            $this->preparedProperties['HasError'] = true;
            $this->preparedProperties['ErrorMessage'] = 'URL не указан';
            $this->preparedProperties['HttpStatus'] = 0;
            $this->preparedProperties['Result'] = '';

            // Пишем сообщение в журнал выполнения БП (видно в интерфейсе Bitrix).
            $this->log("❌ URL не указан");

            // Прекращаем выполнение и возвращаем ошибки (хотя в этом случае их нет — просто информируем).
            return $errors;
        }

        // 🔍 Проверка 2: URL начинается с http:// или https://?
        // preg_match — функция для проверки текста по шаблону (регулярное выражение).
        if (!preg_match('~^https?://~i', $url)) {
            $this->preparedProperties['HasError'] = true;
            $this->preparedProperties['ErrorMessage'] = 'URL должен начинаться с http:// или https://';
            $this->preparedProperties['HttpStatus'] = 0;
            $this->preparedProperties['Result'] = '';
            $this->log("❌ Некорректный URL: {$url}");
            return $errors;
        }

        // 🌐 Создаём объект для выполнения HTTP-запроса.
        $httpClient = new HttpClient([
            'timeout'        => 10,  // Макс. время на подключение (сек)
            'stream_timeout' => 20,  // Макс. время на получение данных (сек)
        ]);

        // 📡 Отправляем GET-запрос по указанному URL.
        $response = $httpClient->get($url);
        $httpStatus = $httpClient->getStatus(); // Получаем код ответа (200, 404 и т.д.)

        // ❌ Сценарий 1: Сетевая ошибка (нет интернета, сервер не отвечает и т.п.)
        if ($response === false) {
            $this->preparedProperties['HasError'] = true;
            $this->preparedProperties['ErrorMessage'] = 'Ошибка соединения: ' . $httpClient->getError();
            $this->preparedProperties['HttpStatus'] = 0;
            $this->preparedProperties['Result'] = '';
            $this->log("❌ " . $this->preparedProperties['ErrorMessage']);
        }
        // ❌ Сценарий 2: Сервер ответил, но с ошибкой (404, 500 и т.д.)
        elseif ($httpStatus < 200 || $httpStatus >= 300) {
            $this->preparedProperties['HasError'] = true;
            $this->preparedProperties['ErrorMessage'] = "HTTP ошибка: {$httpStatus}";
            $this->preparedProperties['HttpStatus'] = $httpStatus;
            $this->preparedProperties['Result'] = '';
            $this->log("❌ " . $this->preparedProperties['ErrorMessage']);
        }
        // ✅ Сценарий 3: Всё хорошо! Сервер вернул данные.
        else {
            // 🔄 Преобразуем JSON-ответ в PHP-массив (чтобы можно было с ним работать).
            $resultArray = json_decode($response, true);

            // 🔍 Проверяем: успешно ли прошёл разбор JSON?
            if (json_last_error() !== JSON_ERROR_NONE) {
                // ❌ Ошибка при разборе JSON
                $this->preparedProperties['HasError'] = true;
                $this->preparedProperties['ErrorMessage'] = 'Ошибка разбора JSON: ' . json_last_error_msg();
                $this->preparedProperties['HttpStatus'] = $httpStatus;
                $this->preparedProperties['Result'] = '';
                $this->log("❌ " . $this->preparedProperties['ErrorMessage']);
            } else {
                // ✅ Всё отлично! Подготавливаем результат для возврата в БП.
                $this->preparedProperties['HasError'] = false;
                $this->preparedProperties['ErrorMessage'] = '';
                $this->preparedProperties['HttpStatus'] = $httpStatus;

                // Преобразуем массив обратно в JSON-строку.
                // JSON_UNESCAPED_UNICODE — чтобы кириллица отображалась нормально (не как \u0442\u0435\u0441\u0442).
                $this->preparedProperties['Result'] = json_encode($resultArray, JSON_UNESCAPED_UNICODE);

                // Логируем успешное выполнение (в журнале БП будет видно, сколько записей получено).
                $this->log("✅ Запрос к {$url} успешен. Статус: {$httpStatus}, записей: " . count($resultArray));
            }
        }

        // 📤 Возвращаем коллекцию ошибок (даже если она пустая).
        // Если вы добавите ошибку через $errors->setError(...), БП может остановиться.
        return $errors;
    }
}