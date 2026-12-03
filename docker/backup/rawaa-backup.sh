#!/bin/sh
# Database backups for the production stack. Connection settings come from the standard PG* variables.
set -eu
# Dumps hold password hashes.
umask 077

DIR=/backups
INTERVAL_HOURS=${BACKUP_INTERVAL_HOURS:-24}
RETENTION_DAYS=${BACKUP_RETENTION_DAYS:-14}

log() {
    echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) rawaa-backup: $*"
}

fail() {
    log "ERROR: $*" >&2
    exit 1
}

require_positive_integer() {
    case $2 in
        '' | *[!0-9]* | 0*) fail "$1 must be a positive whole number, got '$2'" ;;
    esac
}

backup() {
    file="$DIR/rawaa-$(date -u +%Y%m%d-%H%M%S).dump"
    # Written under another name first, so a broken dump never looks like a backup.
    pg_dump --format=custom --file="$file.partial"
    mv "$file.partial" "$file"
    log "saved $file ($(wc -c <"$file") bytes)"
}

prune() {
    find "$DIR" -name 'rawaa-*.dump' -mtime +"$RETENTION_DAYS" -print -delete
    find "$DIR" -name 'rawaa-*.partial' -mtime +0 -print -delete
}

# Restores into a new database and swaps the names, so the current data is kept.
restore() {
    file=$1
    [ -f "$file" ] || fail "no such file: $file"

    stamp=$(date -u +%Y%m%d_%H%M%S)
    incoming="${PGDATABASE}_incoming_$stamp"
    previous="${PGDATABASE}_before_restore_$stamp"

    createdb "$incoming"

    if ! pg_restore --no-owner --no-privileges --exit-on-error --dbname="$incoming" "$file"; then
        dropdb "$incoming"
        fail "could not restore $file; the current database was not touched"
    fi

    # One command string is one transaction: both renames happen, or neither does.
    if ! psql --dbname=postgres --quiet --set=ON_ERROR_STOP=1 --command="
        ALTER DATABASE \"$PGDATABASE\" RENAME TO \"$previous\";
        ALTER DATABASE \"$incoming\" RENAME TO \"$PGDATABASE\";"; then
        dropdb "$incoming"
        fail "could not swap the databases (are app and scheduler stopped?); the current database was not touched"
    fi

    log "restored $file into $PGDATABASE; the previous data is in $previous"
}

case ${1:-} in
    loop)
        require_positive_integer BACKUP_INTERVAL_HOURS "$INTERVAL_HOURS"
        require_positive_integer BACKUP_RETENTION_DAYS "$RETENTION_DAYS"
        # A failure ends the script: the error is logged and Docker restarts the container, which retries.
        # Old backups are only pruned after a new one has been saved.
        while true; do
            backup
            prune
            sleep $((INTERVAL_HOURS * 3600))
        done
        ;;
    now)
        backup
        ;;
    list)
        ls -lh "$DIR"
        ;;
    check)
        # Healthy while the newest backup is no more than an hour overdue.
        find "$DIR" -name 'rawaa-*.dump' -mmin -$((INTERVAL_HOURS * 60 + 60)) | grep -q .
        ;;
    restore)
        [ -n "${2:-}" ] || fail "usage: rawaa-backup restore /backups/<file>.dump"
        restore "$2"
        ;;
    *)
        fail "usage: rawaa-backup loop|now|list|check|restore <file>"
        ;;
esac
