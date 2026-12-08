#!/usr/bin/env bash
# Builds the plugin into build/ with its vendor dependencies prefixed by PHP-Scoper.
# Usage: ./build.sh [--dev]   (--dev reinstalls dev dependencies afterwards)
# Set PHP_SCOPER to the php-scoper command if it is not on the PATH.

set -e
cd "$(dirname "$0")"

PHP_SCOPER=${PHP_SCOPER:-php-scoper}

echo "Installing dev dependencies"
composer install --no-interaction

echo "Creating the WordPress exclusion list from the stubs"
php build-tools/create_patchers.php

echo "Installing production dependencies"
composer install --no-dev --no-interaction

echo "Running PHP-Scoper"
rm -rf build
$PHP_SCOPER add-prefix --output-dir=build --force --no-interaction --config=build-tools/scoper.inc.php

echo "Rebuilding the autoloader in build"
composer dump-autoload --working-dir=build --classmap-authoritative --no-dev
rm build/composer.json

if [ "${1:-}" = "--dev" ]; then
	echo "Reinstalling dev dependencies"
	composer install --no-interaction
fi

echo "Finished"
