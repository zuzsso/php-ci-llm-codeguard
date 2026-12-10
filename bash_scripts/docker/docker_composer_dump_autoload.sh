#!/bin/bash

DIR="${BASH_SOURCE%/*}"
if [[ ! -d "$DIR" ]]; then DIR="$PWD"; fi
. "$DIR/../common/constants.sh"

cd "$PROJECT_PATH_HOST" || exit

docker exec -it codeguard_app composer dump-autoload

