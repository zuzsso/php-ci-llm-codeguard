#!/bin/bash

DIR="${BASH_SOURCE%/*}"
if [[ ! -d "$DIR" ]]; then DIR="$PWD"; fi
. "$DIR/../common/constants.sh"

docker compose exec -T "${PHP_APP_CONTAINER_NAME}" php "${CONTAINER_BIN_PATH}"review.php "$@"

--repo-path=/var/www/html --base=0a1d0571 --head=c7776672 --fail-on=critical --format=cli --output-target=stdout