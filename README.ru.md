# AI Client

[English version](README.md)

Простой PHP-клиент для OpenAI Responses API, совместимый с PHP 7.4+.

Пакет предоставляет:

- транспортный слой на базе `guzzlehttp/guzzle`;
- retry-логику для повторяемых HTTP-ошибок;
- высокоуровневый `AiClient`;
- объекты промтов через `PromptInterface`;
- объекты ответов через `ResponseInterface`.

## Быстрый старт

```php
<?php

use AlexTikhomirova\Ai\AiClient;
use AlexTikhomirova\Ai\Transport\GuzzleTransport;

$client = new AiClient(new GuzzleTransport('sk-...'));

$text = $client->textFromPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Напиши короткое описание товара.',
]);
```

## Требования

- PHP 7.4+
- `guzzlehttp/guzzle`

## Установка

### Как локальный пакет в текущем проекте

Если пакет лежит в `external/packages/ai-client`, его можно подключить в корневой Composer-проект как path repository.

```bash
composer require alex-tikhomirova/ai-client
```

> В текущем проекте пакет уже подключён через Composer path repository и symlink.

## Основные классы

- `AlexTikhomirova\Ai\Transport\GuzzleTransport` — низкоуровневый HTTP-транспорт
- `AlexTikhomirova\Ai\AiClient` — высокоуровневый клиент
- `AlexTikhomirova\Ai\Prompt\PromptInterface` — контракт промта
- `AlexTikhomirova\Ai\Prompt\UniversalPrompt` — универсальная реализация промта
- `AlexTikhomirova\Ai\Response\AiResponse` — стандартный объект ответа

## Быстрый старт

### 1. Создание транспорта и клиента

```php
<?php

use AlexTikhomirova\Ai\AiClient;
use AlexTikhomirova\Ai\Transport\GuzzleTransport;

$transport = new GuzzleTransport('sk-...');
$client = new AiClient($transport);
```

### 2. Отправка raw payload и получение текста

```php
<?php

$text = $client->textFromPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Напиши короткое описание товара.',
]);
```

### 3. Отправка raw payload и получение JSON

```php
<?php

$data = $client->jsonFromPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Верни JSON с полями title и description.',
    'text' => [
        'format' => [
            'type' => 'json_object',
        ],
    ],
]);
```

## Использование `UniversalPrompt`

`UniversalPrompt` удобен, когда сборку запроса хочется вынести из клиента.

```php
<?php

use AlexTikhomirova\Ai\Prompt\UniversalPrompt;

$prompt = new UniversalPrompt(
    'gpt-4o-mini',
    'Ты нормализуешь товарные данные и возвращаешь строгий JSON.',
    [
        'raw_description' => 'Небольшой чайник, черный, 1.2kg',
        'raw_attributes' => [
            'Вес: 1.2 кг',
            'Цвет: черный',
            'Есть подсветка: да',
        ],
    ],
    'json',
    0.2
);

$result = $client->jsonFromPrompt($prompt);
```

## Методы `AiClient`

### `respondPayload(array $payload): AiResponse`

Возвращает стандартный объект ответа.

```php
<?php

$response = $client->respondPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Привет',
]);

$raw = $response->toArray();
```

### `textFromPayload(array $payload): string`

Сразу возвращает текст.

```php
<?php

$text = $client->textFromPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Верни одно короткое предложение.',
]);
```

### `jsonFromPayload(array $payload): array`

Сразу возвращает декодированный JSON.

```php
<?php

$data = $client->jsonFromPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Верни JSON с ключами name и price.',
    'text' => [
        'format' => [
            'type' => 'json_object',
        ],
    ],
]);
```

### `respondPrompt(PromptInterface $prompt): ResponseInterface`

Использует объект промта и возвращает либо класс ответа, указанный промтом, либо стандартный `AiResponse`.

```php
<?php

$response = $client->respondPrompt($prompt);
```

## `AiResponse`

Стандартная обёртка ответа поддерживает:

- `toArray()`
- `getText()`
- `getJson()`
- `getId()`
- `getModel()`
- `getUsage()`

Пример:

```php
<?php

$response = $client->respondPayload([
    'model' => 'gpt-4o-mini',
    'input' => 'Верни JSON с title.',
    'text' => [
        'format' => [
            'type' => 'json_object',
        ],
    ],
]);

$id = $response->getId();
$model = $response->getModel();
$data = $response->getJson();
$usage = $response->getUsage();
```

## Retry и ошибки

### Повторяемые ошибки

`GuzzleTransport` выбрасывает `RetryableRequestException` для:

- сетевых ошибок;
- HTTP `429`;
- HTTP `5xx`.

Если API возвращает `Retry-After`, исключение хранит рекомендованную задержку в миллисекундах.

### Неповторяемые ошибки

`AiRequestException` используется для:

- некорректного payload;
- невалидного JSON в ответе API;
- неподдерживаемого HTTP-метода;
- ошибок маппинга response-классов.

## Кастомные промты

Чтобы создать свой промт, нужно реализовать `PromptInterface`:

```php
<?php

use AlexTikhomirova\Ai\Prompt\PromptInterface;

final class MyPrompt implements PromptInterface
{
    public function toPayload(): array
    {
        return [
            'model' => 'gpt-4o-mini',
            'input' => 'Привет',
        ];
    }

    public function outputType(): string
    {
        return 'text';
    }

    public function responseClass(): ?string
    {
        return null;
    }
}
```

## Кастомные response-классы

Если промту нужен собственный объект ответа, надо вернуть его имя класса из `responseClass()`.

Класс обязан:

- реализовывать `AlexTikhomirova\Ai\Response\ResponseInterface`;
- принимать `array $data` в конструкторе.

## Запуск тестов

В текущем проекте тесты пакета запускаются из корневого окружения `external`.

Пример команды из Docker:

```bash
php /app/external/vendor/phpunit/phpunit/phpunit --bootstrap tests/bootstrap.php --no-configuration /app/external/packages/ai-client/tests
```

Текущее состояние пакета:

- есть unit-тесты для response, prompt, retry, exception, client и transport;
- все тесты зелёные в текущем Docker-окружении.

## Лицензия

MIT

