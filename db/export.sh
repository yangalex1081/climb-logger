#!/usr/bin/env bash
# =============================================================================
# Climb Logger  --  db/export.sh
# =============================================================================
# Host-only script. Produces the Milestone 3 deliverables from the production
# database on the host's laptop:
#
#   db/backups/climb_logger_YYYY-MM-DD_HHMM.sql   <- timestamped mysqldump
#   db/backups/COMMANDS.sql                       <- that dump + db/queries/
#
# mysqldump captures the structure, the data, and the routines/triggers, but it
# does NOT capture our SELECT / UPDATE / DELETE queries, so this script appends
# every file in db/queries/ after a comment divider, each one labelled with its
# source path.
#
# Usage, from anywhere in the repo:   ./db/export.sh
# Run ./db/reset.sh first so the dump reflects exactly what is in the repo.
#
# This script contains no SQL of its own: the dump comes from mysqldump and the
# query sections are our own files, copied verbatim.
# =============================================================================
set -euo pipefail
export LC_COLLATE=C   # deterministic glob order on every machine

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
ENV_FILE="$REPO_DIR/.env"

# ---------------------------------------------------------------- read .env ---
if [ ! -f "$ENV_FILE" ]; then
  echo "ERROR: no .env found at $ENV_FILE" >&2
  echo "       Copy the template and fill in your password:" >&2
  echo "           cp .env.example .env" >&2
  exit 1
fi

DB_HOST=""; DB_PORT=""; DB_NAME=""; DB_USER=""; DB_PASSWORD=""
MYSQL_BIN="${MYSQL_BIN:-}"

while IFS= read -r raw || [ -n "$raw" ]; do
  line="${raw%$'\r'}"                              # tolerate CRLF (Windows)
  line="${line#"${line%%[![:space:]]*}"}"          # trim leading whitespace
  case "$line" in ''|'#'*) continue ;; esac
  line="${line#export }"
  case "$line" in *=*) ;; *) continue ;; esac
  key="${line%%=*}"
  val="${line#*=}"
  key="${key%"${key##*[![:space:]]}"}"             # trim trailing space on key
  val="${val#"${val%%[![:space:]]*}"}"             # trim leading space on value
  case "$val" in
    \"*\") val="${val#\"}"; val="${val%\"}" ;;
    \'*\') val="${val#\'}"; val="${val%\'}" ;;
  esac
  case "$key" in
    DB_HOST)     DB_HOST="$val" ;;
    DB_PORT)     DB_PORT="$val" ;;
    DB_NAME)     DB_NAME="$val" ;;
    DB_USER)     DB_USER="$val" ;;
    DB_PASSWORD) DB_PASSWORD="$val" ;;
    MYSQL_BIN)   [ -n "$MYSQL_BIN" ] || MYSQL_BIN="$val" ;;
  esac
done < "$ENV_FILE"

DB_HOST="${DB_HOST:-localhost}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
if [ -z "$DB_NAME" ]; then
  echo "ERROR: DB_NAME is not set in $ENV_FILE" >&2
  exit 1
fi

# --------------------------------------------------- find mysql binaries ------
have_exe() { [ -x "$1" ] || [ -x "$1.exe" ]; }

BIN_DIR=""
BIN_SOURCE=""
if [ -n "$MYSQL_BIN" ]; then
  if have_exe "$MYSQL_BIN/mysqldump"; then
    BIN_DIR="$MYSQL_BIN"; BIN_SOURCE="\$MYSQL_BIN"
  else
    echo "ERROR: MYSQL_BIN is set to '$MYSQL_BIN' but there is no mysqldump there." >&2
    exit 1
  fi
else
  for d in /Applications/XAMPP/xamppfiles/bin /c/xampp/mysql/bin; do
    if have_exe "$d/mysqldump"; then
      BIN_DIR="$d"; BIN_SOURCE="XAMPP default location"
      break
    fi
  done
fi

if [ -n "$BIN_DIR" ]; then
  MYSQLDUMP="$BIN_DIR/mysqldump"
  MYSQLADMIN="$BIN_DIR/mysqladmin"
else
  MYSQLDUMP="$(command -v mysqldump || true)"
  MYSQLADMIN="$(command -v mysqladmin || true)"
  BIN_SOURCE="PATH"
fi

if [ -z "$MYSQLDUMP" ]; then
  echo "ERROR: could not find mysqldump." >&2
  echo "       Looked at: \$MYSQL_BIN, /Applications/XAMPP/xamppfiles/bin," >&2
  echo "                  /c/xampp/mysql/bin, then PATH." >&2
  echo "       Install XAMPP, or set MYSQL_BIN in .env to the directory holding it." >&2
  echo "       Alternative: export from phpMyAdmin (Export -> Quick -> SQL), see README." >&2
  exit 1
fi

echo "Climb Logger -- export for the report"
echo "  mysqldump   : $MYSQLDUMP"
echo "  found via   : $BIN_SOURCE"
echo "  database    : $DB_NAME on $DB_HOST:$DB_PORT as $DB_USER"
echo ""

# ------------------------------------------------------------ connect args ----
MYSQL_ARGS=( -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" )
if [ -n "$DB_PASSWORD" ]; then
  export MYSQL_PWD="$DB_PASSWORD"
fi

if [ -n "$MYSQLADMIN" ] && ! "$MYSQLADMIN" "${MYSQL_ARGS[@]}" ping >/dev/null 2>&1; then
  echo "ERROR: cannot reach the MySQL server at $DB_HOST:$DB_PORT as '$DB_USER'." >&2
  echo "       - Is MySQL started in the XAMPP control panel?" >&2
  echo "       - Does DB_PASSWORD in .env match the root password you set?" >&2
  exit 1
fi

# ------------------------------------------------------------------ dump -------
BACKUP_DIR="$REPO_DIR/db/backups"
mkdir -p "$BACKUP_DIR"

STAMP="$(date +%Y-%m-%d_%H%M)"
DUMP_FILE="$BACKUP_DIR/${DB_NAME}_${STAMP}.sql"
COMMANDS_FILE="$BACKUP_DIR/COMMANDS.sql"

echo "==> Dumping '$DB_NAME' with --routines --triggers --events"
if ! "$MYSQLDUMP" "${MYSQL_ARGS[@]}" --routines --triggers --events "$DB_NAME" > "$DUMP_FILE"; then
  echo "ERROR: mysqldump failed. Partial file left at:" >&2
  echo "       $DUMP_FILE" >&2
  exit 1
fi
echo "    wrote db/backups/$(basename "$DUMP_FILE")  ($(wc -l < "$DUMP_FILE" | tr -d ' ') lines)"

# --------------------------------------------------------- COMMANDS.sql -------
echo "==> Building db/backups/COMMANDS.sql"

{
  echo "-- ============================================================================="
  echo "-- Climb Logger -- COMMANDS.sql"
  echo "-- Milestone 3 deliverable: every SQL command behind our database."
  echo "--"
  echo "-- Team : Alex Yang (way9227), Chenyue Han (ch5085),"
  echo "--        Peijie Ma (pm3688), Kushaal Latupalli (krl6958)"
  echo "-- Host : MySQL (MariaDB) hosted locally via XAMPP, managed in phpMyAdmin"
  echo "-- DB   : $DB_NAME"
  echo "-- Built: $(date '+%Y-%m-%d %H:%M') by db/export.sh"
  echo "--"
  echo "-- Part 1 below is a mysqldump of the live database (structure, data,"
  echo "-- routines, triggers, events). Part 2 is our query files, which a dump"
  echo "-- cannot capture."
  echo "-- ============================================================================="
  echo ""
  cat "$DUMP_FILE"
  echo ""
  echo ""
  echo "-- ============================================================================="
  echo "-- PART 2 -- QUERIES  (from db/queries/, not included in the dump above)"
  echo "-- ============================================================================="
} > "$COMMANDS_FILE"

found=0
for f in "$REPO_DIR"/db/queries/*.sql; do
  [ -e "$f" ] || continue
  found=1
  {
    echo ""
    echo "-- -----------------------------------------------------------------------------"
    echo "-- source: db/queries/$(basename "$f")"
    echo "-- -----------------------------------------------------------------------------"
    cat "$f"
    echo ""
  } >> "$COMMANDS_FILE"
  echo "    appended db/queries/$(basename "$f")"
done

if [ "$found" -eq 0 ]; then
  echo "    WARNING: db/queries/ has no .sql files -- COMMANDS.sql has no query section." >&2
fi

echo ""
echo "============================================================"
echo " SUCCESS"
echo "============================================================"
echo " db/backups/$(basename "$DUMP_FILE")"
echo " db/backups/COMMANDS.sql   ($(wc -l < "$COMMANDS_FILE" | tr -d ' ') lines)"
echo ""
echo " Both are gitignored -- submit COMMANDS.sql with the report."
echo " Check it opens cleanly and that every table and query is in there."
echo ""
