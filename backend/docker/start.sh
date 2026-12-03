#!/bin/sh
set -eu

fitos_attempt=1
fitos_max_attempts=30

until php artisan migrate --force; do
    if [ "$fitos_attempt" -ge "$fitos_max_attempts" ]; then
        echo "PostgreSQL no estuvo disponible tras $fitos_max_attempts intentos." >&2
        exit 1
    fi

    echo "PostgreSQL aún no está disponible; reintento $fitos_attempt/$fitos_max_attempts en 2 segundos." >&2
    fitos_attempt=$((fitos_attempt + 1))
    sleep 2
done

exec php artisan serve --host=0.0.0.0 --port="${PORT:-80}"
