#!/usr/bin/env sh
set -e

# Compile SCSS in a throwaway Node container: no Node required on the host.
docker run --rm -v "$(pwd):/work" -w /work node:20-alpine \
    npx --yes sass scss/app.scss public/css/app.css
