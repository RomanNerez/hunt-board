DC_LOCAL = docker compose -f docker-compose.yml -f docker-compose.local.yml
DC_PROD  = docker compose -f docker-compose.yml
DC_TEST  = docker compose -p prosteril-testing -f docker-compose.testing.yml
EXEC     = docker compose exec -T app
BRANCH  ?= main
ARGS    ?=

.DEFAULT_GOAL := help
.PHONY: help local local-down prod prod-down test optimize optimize-clear deploy shell logs

help:
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

local:
	$(DC_LOCAL) up -d --build

local-down:
	$(DC_LOCAL) down

prod:
	$(DC_PROD) up -d --build --remove-orphans

prod-down:
	$(DC_PROD) down

test:
	@test -f .env.testing || { echo "Немає .env.testing (DB_HOST=db.testing, DB_DATABASE=project_os_test, DB_USERNAME=user, DB_PASSWORD=password)"; exit 1; }
	$(DC_TEST) build app.testing
	$(DC_TEST) run --rm -e XDEBUG_MODE=off app.testing sh -c "composer install --no-interaction --no-progress && php artisan config:clear && php artisan test $(ARGS)"; \
	status=$$?; $(DC_TEST) down; exit $$status

optimize:
	$(EXEC) composer dump-autoload -o
	$(EXEC) php artisan optimize

optimize-clear:
	$(EXEC) php artisan optimize:clear

deploy:
	git pull origin $(BRANCH)
	$(DC_PROD) up -d --build --remove-orphans
	$(EXEC) composer install --no-dev --optimize-autoloader --no-interaction
	$(EXEC) php artisan migrate --force
	$(EXEC) npm ci
	$(EXEC) npm run build
	$(MAKE) optimize
	$(EXEC) php artisan queue:restart
	docker compose restart supervisor

shell:
	docker compose exec app bash

logs:
	docker compose logs -f
