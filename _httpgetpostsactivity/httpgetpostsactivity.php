<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Web\HttpClient;

class CBPHttpGetPostsActivity extends BaseActivity
{
    public function __construct($name)
    {
        parent::__construct($name);
        $this->arProperties = ['Title' => ''];
    }

    protected static function getFileName(): string
    {
        return __FILE__;
    }

    protected function internalExecute(): ErrorCollection
    {
        $httpClient = new HttpClient([
            'timeout'        => 10,
            'stream_timeout' => 20,
        ]);

        $url = 'https://jsonplaceholder.typicode.com/posts';
        $response = $httpClient->get($url);

        if ($response === false) {
            $this->log("❌ Ошибка соединения: " . $httpClient->getError());
        } else {
            $status = $httpClient->getStatus();
            $this->log("✅ Запрос выполнен. Статус: {$status}, длина ответа: " . strlen($response));
        }

        return parent::internalExecute();
    }
}