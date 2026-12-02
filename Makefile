ENV_PROJECT := $(shell sed -n 's/^COMPOSE_PROJECT_NAME=//p' .env 2>/dev/null | tr -d '"' | tail -n 1)
PROJECT     ?= $(or $(ENV_PROJECT),$(notdir $(CURDIR)))
export COMPOSE_PROJECT_NAME := $(PROJECT)

ENV_COMPOSE_FILE := $(shell sed -n 's/^COMPOSE_FILE=//p' .env 2>/dev/null | tr -d '"' | tail -n 1)
EXTRA_FILES      := $(filter-out docker-compose.yml docker-compose.local.yml,$(subst :, ,$(ENV_COMPOSE_FILE)))

DC_LOCAL = docker compose $(addprefix -f ,docker-compose.yml docker-compose.local.yml $(EXTRA_FILES))
DC_PROD  = docker compose $(addprefix -f ,docker-compose.yml $(EXTRA_FILES))
DC_TEST  = docker compose -p $(PROJECT)-testing -f docker-compose.testing.yml
EXEC     = docker compose exec -T app
BRANCH  ?= main
ARGS    ?=

.DEFAULT_GOAL := help
.PHONY: help project ps local local-down prod prod-down test optimize optimize-clear deploy shell logs

project: ## Показати ім'я compose-проєкту
	@echo $(PROJECT)

ps: ## Контейнери цього проєкту
	docker compose ps

help: ## Список команд
	@echo "Проєкт: $(PROJECT)"
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

local: ## Підняти локально (з mailhog)
	$(DC_LOCAL) up -d --build

local-down: ## Зупинити локальне оточення
	$(DC_LOCAL) down

prod: ## Підняти prod
	$(DC_PROD) up -d --build --remove-orphans

prod-down: ## Зупинити prod
	$(DC_PROD) down

test: ## Тести в ізольованому стеку (ARGS=...)
	@test -f .env.testing || { echo "Немає .env.testing (DB_HOST=db.testing, DB_DATABASE=hunt-board_test, DB_USERNAME=user, DB_PASSWORD=password)"; exit 1; }
	$(DC_TEST) build app.testing
	$(DC_TEST) run --rm -e XDEBUG_MODE=off app.testing sh -c "composer install --no-interaction --no-progress && php artisan config:clear && php artisan test $(ARGS)"; \
	status=$$?; $(DC_TEST) down; exit $$status

optimize: ## Кеш autoload і artisan optimize
	$(EXEC) composer dump-autoload -o
	$(EXEC) php artisan optimize

optimize-clear: ## Скинути кеш artisan
	$(EXEC) php artisan optimize:clear

deploy: ## git pull + build + migrate + assets (BRANCH=...)
	git pull origin $(BRANCH)
	$(DC_PROD) up -d --build --remove-orphans
	$(EXEC) composer install --no-dev --optimize-autoloader --no-interaction
	$(EXEC) php artisan migrate --force
	$(EXEC) npm ci
	$(EXEC) npm run build
	$(MAKE) optimize
	$(EXEC) php artisan queue:restart
	docker compose restart supervisor

shell: ## Bash у контейнері app
	docker compose exec app bash

logs: ## Логи всіх сервісів
	docker compose logs -f
