#!/bin/sh
# Start PostgreSQL (unix socket only, no network port), load the schema and demo data, then serve the site
# on $PORT (set by SnapDeploy and similar hosts; 7860 when not set).
set -e
SOCK=/tmp
initdb -D "$PGDATA" -U postgres --auth=trust >/dev/null
pg_ctl -D "$PGDATA" -o "-c listen_addresses='' -k $SOCK -c shared_buffers=32MB -c max_connections=20" -l /tmp/postgres.log -w start
createdb -h "$SOCK" -U postgres choco
psql -q -h "$SOCK" -U postgres -d choco -v ON_ERROR_STOP=1 -f /app/sql/schema.sql >/dev/null
psql -q -h "$SOCK" -U postgres -d choco -v ON_ERROR_STOP=1 -f /app/sql/seed.sql >/dev/null
echo "database ready"

export CHOCO_DSN="pgsql:host=$SOCK;dbname=choco" CHOCO_DB_USER=postgres
exec php -d display_errors=0 -d log_errors=1 -d expose_php=0 -S "0.0.0.0:${PORT:-7860}" -t /app /app/docker/router.php
