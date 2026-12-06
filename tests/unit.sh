#!/bin/sh
# Runs the unit tests in a throwaway PHP container, for a machine without
# PHP: tests/unit.sh [phpunit args]. With PHP and Composer, `composer install`
# and `vendor/bin/phpunit` do the same.
set -e
cd "$(dirname "$0")/.."
exec podman run --rm -v "$(pwd)":/app:Z -w /app docker.io/library/composer:2.9.2 \
  sh -c 'composer install -q --no-progress && vendor/bin/phpunit "$@"' sh "$@"
