PHP_VERSION ?= 8.4
IMAGE_NAME = karolak/psr-container:php$(PHP_VERSION)

.PHONY: build test all composer-update php-version phpstan psalm phpunit

all: build composer-update php-version test
test: build phpstan psalm phpunit

build:
	docker build --build-arg PHP_VERSION=$(PHP_VERSION) -t $(IMAGE_NAME) .

composer-update:
	docker run --rm -v .:/app $(IMAGE_NAME) sh -c "composer update && composer validate"

php-version:
	docker run --rm -v .:/app $(IMAGE_NAME) sh -c "php -v"

phpstan:
	docker run --rm -v .:/app $(IMAGE_NAME) sh -c "composer phpstan"

psalm:
	docker run --rm -v .:/app $(IMAGE_NAME) sh -c "composer psalm"

phpunit:
	docker run --rm -v .:/app $(IMAGE_NAME) sh -c "composer phpunit"