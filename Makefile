.PHONY: up down restart ps logs test test-local lint format analyse rector refactor check smoke

TOOLS = docker compose --profile tools run --rm --build --no-deps --entrypoint "" tools

up:
	docker compose up -d --build

down:
	docker compose down

restart:
	docker compose down
	docker compose up -d --build

ps:
	docker compose ps

logs:
	docker compose logs -f app outbox worker

test:
	docker compose --profile test run --rm --build test

test-local:
	$(TOOLS) php artisan test

lint:
	$(TOOLS) vendor/bin/pint --test

format:
	$(TOOLS) vendor/bin/pint

analyse:
	$(TOOLS) vendor/bin/phpstan analyse --memory-limit=512M

rector:
	$(TOOLS) vendor/bin/rector process --dry-run

refactor:
	$(TOOLS) vendor/bin/rector process

check: lint analyse rector test

smoke:
	curl -sS -X POST http://localhost:8080/api/v1/notification-batches \
		-H 'Content-Type: application/json' \
		-H 'Idempotency-Key: smoke-make-route-change' \
		-d '{"channel":"sms","priority":"transactional","message":"Route changed","recipient_ids":["smoke-driver"]}'
	sleep 3
	curl -sS http://localhost:8080/api/v1/subscribers/smoke-driver/notifications
