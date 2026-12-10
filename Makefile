.PHONY: up down install ci stan cs cs-fix test migrate config init feature cache-clear migrate-update symfony-ci symfony-test

up:
	docker-compose up -d

down:
	docker-compose down

install:
	docker exec -it php.projectaanvraag composer install
	docker exec -it -w /var/www/html/symfony php.projectaanvraag composer install

ci:
	docker exec -it php.projectaanvraag composer ci

symfony-ci:
	docker exec -it -e MONGODB_TEST_URI=mongodb://mongodb:27017 -w /var/www/html/symfony php.projectaanvraag composer ci

symfony-test:
	docker exec -it -e MONGODB_TEST_URI=mongodb://mongodb:27017 -w /var/www/html/symfony php.projectaanvraag composer test

stan:
	docker exec -it php.projectaanvraag composer phpstan

cs:
	docker exec -it php.projectaanvraag composer cs

test:
	docker exec -it php.projectaanvraag composer test

migrate:
	docker exec -it php.projectaanvraag ./bin/console orm:schema-tool:create

migrate-update:
	docker exec -it php.projectaanvraag ./bin/console orm:schema-tool:update --force

bash:
	docker exec -it php.projectaanvraag bash

config:
	sh ./docker/config.sh

cache-clear:
	docker exec -it php.projectaanvraag ./bin/console projectaanvraag:cache-clear

init: install migrate
