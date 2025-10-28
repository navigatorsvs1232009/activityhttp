<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$arActivityDescription = [
    "NAME"        => "HTTP GET: Получить посты",
    "DESCRIPTION" => "Выполняет GET-запрос к https://jsonplaceholder.typicode.com/posts",
    "TYPE"        => "activity",
    "CLASS"       => "HttpGetPostsActivity",
    "JSCLASS"     => "BizProcActivity",
    "CATEGORY"    => ["ID" => "other"],
];