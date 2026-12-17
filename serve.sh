#!/usr/bin/env bash
# Local dev servers for alphastarecom.
#   ./serve.sh start    start the app (port 8000) and Adminer (port 8080)
#   ./serve.sh stop     stop both
#   ./serve.sh restart  stop, then start
#   ./serve.sh status   show what is running

set -u

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ADMINER_DIR="$HOME/adminer"
RUN_DIR="$PROJECT_DIR/storage/dev-server"
APP_PORT=8000
ADMINER_PORT=8080
DB_SERVICE="mariadb@11.4"

mkdir -p "$RUN_DIR"

pid_on_port() {
    lsof -tiTCP:"$1" -sTCP:LISTEN 2>/dev/null | head -1
}

ensure_db() {
    if ! brew services list 2>/dev/null | grep -q "^$DB_SERVICE *started"; then
        echo "Starting MariaDB ($DB_SERVICE)..."
        brew services start "$DB_SERVICE" >/dev/null
        sleep 2
    fi
}

start_one() { # name port docroot router
    local name="$1" port="$2" docroot="$3" router="${4:-}"
    if [ -n "$(pid_on_port "$port")" ]; then
        echo "$name already running on http://127.0.0.1:$port"
        return
    fi
    (
        cd "$docroot" || exit 1
        # Several workers, so one slow or stuck request does not block the rest.
        PHP_CLI_SERVER_WORKERS=4 nohup php -S "127.0.0.1:$port" $router \
            >"$RUN_DIR/$name.log" 2>&1 &
        echo $! >"$RUN_DIR/$name.pid"
    )
    sleep 1
    if [ -n "$(pid_on_port "$port")" ]; then
        echo "$name started:  http://127.0.0.1:$port"
    else
        echo "$name FAILED to start, see $RUN_DIR/$name.log"
    fi
}

stop_one() { # name port
    local name="$1" port="$2" pid pids i
    pid="$(cat "$RUN_DIR/$name.pid" 2>/dev/null)"
    [ -n "$pid" ] && kill "$pid" 2>/dev/null
    # With several workers, more than one process listens on the port.
    for i in 1 2 3 4 5; do
        pids="$(lsof -tiTCP:"$port" -sTCP:LISTEN 2>/dev/null)"
        [ -z "$pids" ] && break
        kill $pids 2>/dev/null
        sleep 1
    done
    rm -f "$RUN_DIR/$name.pid"
    echo "$name stopped"
}

status_one() { # name port
    if [ -n "$(pid_on_port "$2")" ]; then
        echo "$1: running  http://127.0.0.1:$2"
    else
        echo "$1: stopped"
    fi
}

case "${1:-}" in
    start)
        ensure_db
        start_one app "$APP_PORT" "$PROJECT_DIR/public" \
            "$PROJECT_DIR/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
        start_one adminer "$ADMINER_PORT" "$ADMINER_DIR"
        ;;
    stop)
        stop_one app "$APP_PORT"
        stop_one adminer "$ADMINER_PORT"
        ;;
    restart)
        "$0" stop
        sleep 1
        "$0" start
        ;;
    status)
        status_one app "$APP_PORT"
        status_one adminer "$ADMINER_PORT"
        if brew services list 2>/dev/null | grep -q "^$DB_SERVICE *started"; then
            echo "mariadb: running  127.0.0.1:3307"
        else
            echo "mariadb: stopped"
        fi
        ;;
    *)
        echo "Usage: $0 {start|stop|restart|status}"
        exit 1
        ;;
esac
