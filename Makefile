# Perintah lokal default lewat PHP 8.4 (baseline, XAMPP php84 statis), plus
# target PHP 8.5 (XAMPP). Ganti binary bila perlu:
#   make PHP84_BIN=/path/php/bin test84
#   make PHP85_BIN=/path/php/bin test85
PHP85_BIN ?= /Applications/XAMPP/xamppfiles/php85/bin
PHP84_BIN ?= /Applications/XAMPP/xamppfiles/php84/bin
PHP := $(PHP84_BIN)/php
PHP85 := $(PHP85_BIN)/php
PHP84 := $(PHP84_BIN)/php
PHP84_INI ?= /Applications/XAMPP/xamppfiles/php84/etc
COMPOSER ?= composer
# Target *84: binary XAMPP php84 + php.ini miliknya; *85 tetap memakai php.ini 8.5.
PHP84_ENV = PHPRC=$(PHP84_INI) PATH=$(PHP84_BIN):$$PATH

export PATH := $(PHP84_BIN):$(PATH)

.PHONY: install test analyse format format-check check e2e docs \
        test84 analyse84 format84 format-check84 check84 e2e84 \
        test85 analyse85 format85 format-check85 check85 e2e85

install:
	$(COMPOSER) install

test:
	$(PHP84_ENV) $(COMPOSER) test

analyse:
	$(PHP84_ENV) $(COMPOSER) analyse

format:
	$(PHP84_ENV) $(COMPOSER) format

format-check:
	$(PHP84_ENV) $(COMPOSER) format:check

check:
	$(PHP84_ENV) $(COMPOSER) check

e2e:
	cd tests/e2e && $(PHP84_ENV) npm test

docs:
	npm --prefix docs run docs:check

# PHP 8.5 (kanonis dev, XAMPP): jalankan gate dengan binary 8.5.
test85:
	PATH=$(PHP85_BIN):$$PATH $(COMPOSER) test

analyse85:
	PATH=$(PHP85_BIN):$$PATH $(COMPOSER) analyse

format85:
	PATH=$(PHP85_BIN):$$PATH $(COMPOSER) format

format-check85:
	PATH=$(PHP85_BIN):$$PATH $(COMPOSER) format:check

check85:
	PATH=$(PHP85_BIN):$$PATH $(COMPOSER) check

e2e85:
	cd tests/e2e && PATH=$(PHP85_BIN):$$PATH npm test

# PHP 8.4 (baseline): semua perintah dijalankan dengan binary 8.4, bukan 8.5.
test84:
	$(PHP84_ENV) $(COMPOSER) test

analyse84:
	$(PHP84_ENV) $(COMPOSER) analyse

format84:
	$(PHP84_ENV) $(COMPOSER) format

format-check84:
	$(PHP84_ENV) $(COMPOSER) format:check

check84:
	$(PHP84_ENV) $(COMPOSER) check

e2e84:
	cd tests/e2e && $(PHP84_ENV) npm test

