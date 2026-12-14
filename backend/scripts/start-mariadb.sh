#!/usr/bin/env bash

# Menjalankan MariaDB di Termux/Linux tanpa service manager (systemd/runit).
# Pemakaian: ./scripts/start-mariadb.sh

set -euo pipefail

PREFIX="${PREFIX:-/usr}"
DATA_DIR="${MARIADB_DATA_DIR:-$PREFIX/var/lib/mysql}"
SOCKET="${MARIADB_SOCKET:-$PREFIX/var/run/mysqld.sock}"
PORT="${MARIADB_PORT:-3306}"

if mariadb-admin --protocol=tcp -h 127.0.0.1 -P "$PORT" ping >/dev/null 2>&1; then
    echo "MariaDB sudah berjalan pada port $PORT."
    exit 0
fi

if ! command -v mariadbd-safe >/dev/null 2>&1; then
    echo "mariadbd-safe tidak ditemukan. Pasang MariaDB terlebih dahulu (pkg install mariadb)." >&2
    exit 1
fi

if [ ! -d "$DATA_DIR" ]; then
    echo "Direktori data MariaDB tidak ditemukan: $DATA_DIR" >&2
    echo "Inisialisasi dengan: mariadb-install-db --datadir=\"$DATA_DIR\"" >&2
    exit 1
fi

mkdir -p "$(dirname "$SOCKET")"
rm -f "$SOCKET" "$DATA_DIR/localhost.pid"

mariadbd-safe --datadir="$DATA_DIR" --socket="$SOCKET" --port="$PORT" >/dev/null 2>&1 &

for _ in $(seq 1 30); do
    if mariadb-admin --protocol=tcp -h 127.0.0.1 -P "$PORT" ping >/dev/null 2>&1; then
        echo "MariaDB siap pada port $PORT."
        exit 0
    fi

    sleep 1
done

echo "MariaDB tidak merespons. Periksa log: $DATA_DIR/localhost.err" >&2
exit 1
