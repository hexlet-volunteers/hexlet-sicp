
include make-compose.mk

PORT ?= 8000

console:
	php artisan tinker

deploy:
	git push heroku main

setup: env-prepare install key db-prepare ide-helper generate-types
	pnpm run build

install-app:
	composer install

install-frontend:
	pnpm install --frozen-lockfile

install: install-app install-frontend

start:
	heroku local -f Procfile.dev

start-app:
	php artisan serve --host 0.0.0.0 --port ${PORT}

start-frontend:
	pnpm run dev

db-prepare:
	php artisan migrate:fresh --force --seed

lint: lint-js lint-ts lint-frontend-rules types-check lint-php lint-blade

lint-fix:
	composer exec phpcbf -v
	pnpm exec prettier --write resources/**/*.blade.php

test:
	php artisan test

test-solutions:
	composer exec phpunit -- --testsuite "Exercises"

test-sandbox:
	composer exec phpunit -- --testsuite "Sandbox"

test-coverage:
	XDEBUG_MODE=coverage php artisan test --coverage-clover build/logs/clover.xml

# Мутационное тестирование, запускать вручную: ищет код, поломку которого тесты не замечают.
# Нужен Xdebug или pcov. Выжившие мутанты — в build/infection.log.
# Другие файлы: make test-mutation MUTATION_FILTER=app/Models/User.php
MUTATION_FILTER ?= app/Services,app/Policies

test-mutation:
	XDEBUG_MODE=coverage vendor/bin/infection --filter=$(MUTATION_FILTER)

# Старые ошибки заморожены в phpstan-baseline.neon; починил — `make analyse-baseline`.
analyse:
	composer exec phpstan -- analyse --memory-limit=512M --no-progress

analyse-baseline:
	composer exec phpstan -- analyse --memory-limit=512M --no-progress --generate-baseline

check: test lint analyse

config-clear:
	php artisan config:clear

cache-clear:
	php artisan config:clear
	php artisan cache:clear
	php artisan view:clear

storage-link:
	php artisan storage:link

db-migrate:
	php artisan migrate --force

db-migrate-seed:
	php artisan migrate --force --seed

db-seed:
	php artisan db:seed --force

env-prepare:
	cp -n .env.example .env || true

key:
	php artisan key:generate

ide-helper:
	php artisan ide-helper:eloquent
	php artisan ide-helper:gen
	php artisan ide-helper:meta
	php artisan ide-helper:mod -n

lint-js:
	pnpm run lint-js

# Правила hybrid-периода (docs/agents/frontend.md), только для нового TS-кода: sgconfig.yml и .ast-grep/.
# `test` проверяет сами правила на примерах, `scan` — код.
lint-frontend-rules:
	pnpm exec ast-grep test --skip-snapshot-tests
	pnpm exec ast-grep scan

lint-ts:
	pnpm run types

generate-types:
	php artisan typescript:transform

types-check: generate-types
	git diff --exit-code -- resources/js/types/generated.d.ts

lint-php:
	composer exec phpcs -v

lint-blade:
	pnpm exec prettier --check 'resources/**/*.blade.php'

lint-js-fix:
	pnpm run lint-js-fix

setup-git-hooks:
	pnpm exec simple-git-hooks

.PHONY: test

pre-push-hook: lint analyse

docker-build-render:
	DOCKER_BUILDKIT=1 COMPOSE_DOCKER_CLI_BUILD=1 docker build . -t hexlet-sicp:cached

stage-init: key db-seed storage-link

stage-update: cache-clear
