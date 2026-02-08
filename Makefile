app-deps-install:
	docker compose run --rm app-php-cli composer install

lint-check:
	docker compose run --rm app-php-cli vendor/bin/php-cs-fixer fix --dry-run

lint-fix:
	docker compose run --rm app-php-cli vendor/bin/php-cs-fixer fix

stat-analyse:
	docker compose run --rm app-php-cli vendor/bin/phpstan analyse

test:
	docker compose run --rm app-php-cli vendor/bin/pest

test-unit:
	docker compose run --rm app-php-cli vendor/bin/pest tests/Unit

test-feature:
	docker compose run --rm app-php-cli vendor/bin/pest tests/Feature

test-coverage:
	docker compose run --rm app-php-cli vendor/bin/pest --coverage
