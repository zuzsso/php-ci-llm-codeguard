#!/bin/bash

# As seen in https://stackoverflow.com/questions/192292/how-best-to-include-other-scripts
DIR="${BASH_SOURCE%/*}"
if [[ ! -d "$DIR" ]]; then DIR="$PWD"; fi
. "$DIR/../common/constants.sh"

docker compose exec -T app $PHP_UNIT_BIN_PATH_CONTAINER -c phpunit.xml.dist --display-phpunit-deprecations --display-deprecations