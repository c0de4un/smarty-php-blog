#!/usr/bin/env sh
set -e

docker compose exec php php bin/seed.php
