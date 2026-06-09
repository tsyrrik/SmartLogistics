# Notification Service

Микросервис массовой отправки SMS/Email уведомлений на PHP 8.4 и Laravel 13.

## Возможности

- API запуска массовой рассылки с каналом `sms|email`, приоритетом `transactional|marketing`, текстом и списком получателей.
- Приоритезация через RabbitMQ: transactional сообщения обрабатываются раньше marketing очереди.
- История уведомлений подписчика со статусами `queued`, `sent`, `delivered`, `discarded`.
- At-least-once доставка через durable queues, manual ack и retry через RabbitMQ TTL/DLX.
- Idempotency: повторный запрос с тем же `Idempotency-Key` возвращает тот же batch, конфликт тела запроса возвращает `409`.
- Transactional outbox между PostgreSQL и RabbitMQ.
- Mock-провайдеры SMS/Email и интеграционные тесты полного pipeline.
- Quality gates: PHPUnit, Laravel Pint, Larastan/PHPStan и Rector.

## Запуск

```bash
make up
```

После запуска:

- API: `http://localhost:8080`
- OpenAPI: `http://localhost:8080/openapi.yaml`
- RabbitMQ UI: `http://localhost:15672`
- RabbitMQ login/password: `notifications` / `notifications`

Проверить контейнеры:

```bash
make ps
```

Остановить:

```bash
make down
```

## Проверка API

OpenAPI-описание доступно после запуска:

- `http://localhost:8080/openapi.yaml`

Проверить полный сценарий создания и доставки уведомления:

```bash
make smoke
```

Поведение mock-провайдеров:

- `recipient_ids: ["user-1"]` -> delivered.
- `recipient_ids: ["invalid-user-1"]` -> discarded.
- `recipient_ids: ["transient-user-1"]` -> первая попытка retry, следующая delivered.

## Тесты

Быстрый прогон без внешних сервисов:

```bash
make test-local
```

В этом режиме RabbitMQ pipeline tests пропускаются.

Полный контейнерный прогон с PostgreSQL, Redis и RabbitMQ:

```bash
make test
```

Для `make test` используется отдельная PostgreSQL-БД `notifications_test`.

Проверка форматирования:

```bash
make lint
```

Статический анализ:

```bash
make analyse
```

Rector dry-run:

```bash
make rector
```

Полная проверка:

```bash
make check
```

## Как устроена доставка

1. `POST /api/v1/notification-batches` валидирует запрос и создает batch.
2. В одной PostgreSQL транзакции создаются уведомления, начальные события статусов и outbox-сообщения.
3. `notifications:publish-outbox` публикует outbox в RabbitMQ и отмечает `published_at`.
4. `notifications:consume` сначала читает high queue, затем normal queue.
5. Worker вызывает mock-провайдера, пишет `provider_calls`, меняет статус и добавляет событие истории.
6. При временной ошибке сообщение уходит в retry queue и возвращается в рабочую очередь после TTL.

## Архитектурные границы

- Абсолютный exactly-once требует поддержки идемпотентности на стороне внешнего провайдера.
- Приоритет означает, что worker сначала проверяет high queue; уже взятое marketing-сообщение не прерывается.
- Outbox publisher не использует RabbitMQ publisher confirms; в production это стоит включить перед отметкой `published_at`.
- В mock-провайдерах статус `delivered` выставляется синхронно; в реальном сервисе он обычно приходит через callback/webhook.
- Для больших batch стоит добавить chunking/bulk insert и отдельный worker pool для transactional-трафика.
