.DEFAULT_GOAL := help
.PHONY: help up down restart ps logs arch test typecheck seed-reset sh db clean

APP_PORT ?= 8090
TEMPORAL_UI_PORT ?= 8091
export APP_PORT TEMPORAL_UI_PORT

help: ## Список команд
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  make %-12s %s\n", $$1, $$2}'

up: ## Собрать и запустить всё
	docker compose up -d --build --wait
	@echo "Приложение:  http://localhost:$(APP_PORT)"
	@echo "Temporal UI: http://localhost:$(TEMPORAL_UI_PORT)"

down: ## Остановить, данные сохранятся
	docker compose down

restart: down up ## Перезапустить

ps: ## Состояние контейнеров
	docker compose ps

logs: ## Журнал приложения и воркера
	docker compose logs -f --tail 100 app worker

arch: ## Проверка границ модулей и слоёв
	docker compose build app
	docker compose run --rm --no-deps app vendor/bin/deptrac analyse --no-progress --fail-on-uncovered --report-uncovered

test: ## Автотесты на отдельной базе
	docker compose build app
	docker compose run --rm test

typecheck: ## Проверка типов интерфейса
	docker build --target frontend -t expim-frontend -f docker/Dockerfile .
	docker run --rm expim-frontend npx nuxt typecheck

seed-reset: ## Удалить все операции и вернуть данные задания
	docker compose exec app php app.php demo:seed --reset

sh: ## Консоль в контейнере приложения
	docker compose exec app sh

db: ## Консоль PostgreSQL
	docker compose exec postgres psql -U expim expim

clean: ## Остановить и удалить все данные
	docker compose down -v
