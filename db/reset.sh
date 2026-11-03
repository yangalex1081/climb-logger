#!/usr/bin/env bash
# =============================================================================
# Climb Logger  --  db/reset.sh
# =============================================================================
# Rebuilds your LOCAL database from the files in this repo:
#   1. drops and recreates $DB_NAME       (mysqladmin drop / mysqladmin create)
#   2. imports db/schema/*.sql   (sorted)
#   3. imports db/seed/*.sql     (sorted)
#   4. imports db/advanced/*.sql (sorted)
# It stops at the first file that fails and tells you which one.
#
# Usage, from anywhere in the repo:   ./db/reset.sh
#
# Your local DB is disposable -- run this as often as you like. Never change the
# structure by hand in phpMyAdmin: edit the file in db/, push, and everyone
# re-runs this script.
#
# db/queries/*.sql is deliberately NOT run here -- those are report/app queries
# that people run by hand.
#
# This script contains no SQL of its own. It pipes our .sql files into the mysql
# client and uses mysqladmin for drop/create.
#
# Note: `mysqladmin create` uses the server's default charset, so every table
# must declare ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 explicitly (see README).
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
  if have_exe "$MYSQL_BIN/mysql"; then
    BIN_DIR="$MYSQL_BIN"; BIN_SOURCE="\$MYSQL_BIN"
  else
    echo "ERROR: MYSQL_BIN is set to '$MYSQL_BIN' but there is no mysql client there." >&2
    exit 1
  fi
else
  for d in /Applications/XAMPP/xamppfiles/bin /c/xampp/mysql/bin; do
    if have_exe "$d/mysql"; then
      BIN_DIR="$d"; BIN_SOURCE="XAMPP default location"
      break
    fi
  done
fi

if [ -n "$BIN_DIR" ]; then
  MYSQL="$BIN_DIR/mysql"
  MYSQLADMIN="$BIN_DIR/mysqladmin"
else
  MYSQL="$(command -v mysql || true)"
  MYSQLADMIN="$(command -v mysqladmin || true)"
  BIN_SOURCE="PATH"
fi

if [ -z "$MYSQL" ] || [ -z "$MYSQLADMIN" ]; then
  echo "ERROR: could not find the mysql / mysqladmin client." >&2
  echo "       Looked at: \$MYSQL_BIN, /Applications/XAMPP/xamppfiles/bin," >&2
  echo "                  /c/xampp/mysql/bin, then PATH." >&2
  echo "       Install XAMPP, or set MYSQL_BIN in .env to the directory holding them." >&2
  exit 1
fi

echo "Climb Logger -- local database reset"
echo "  mysql       : $MYSQL"
echo "  mysqladmin  : $MYSQLADMIN"
echo "  found via   : $BIN_SOURCE"
echo "  database    : $DB_NAME on $DB_HOST:$DB_PORT as $DB_USER"
echo ""

# ------------------------------------------------------------ connect args ----
# MYSQL_PWD keeps the password off the command line (no insecure-password
# warning, and no quoting problems with odd characters).
MYSQL_ARGS=( -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" )
if [ -n "$DB_PASSWORD" ]; then
  export MYSQL_PWD="$DB_PASSWORD"
fi

if ! "$MYSQLADMIN" "${MYSQL_ARGS[@]}" ping >/dev/null 2>&1; then
  echo "ERROR: cannot reach the MySQL server at $DB_HOST:$DB_PORT as '$DB_USER'." >&2
  echo "       - Is MySQL started in the XAMPP control panel?" >&2
  echo "       - Does DB_PASSWORD in .env match the root password you set?" >&2
  exit 1
fi

# ------------------------------------------------------- drop and recreate ----
echo "==> Dropping database '$DB_NAME' (if it exists)"
if "$MYSQLADMIN" "${MYSQL_ARGS[@]}" -f drop "$DB_NAME" >/dev/null 2>&1; then
  echo "    dropped"
else
  echo "    nothing to drop -- it did not exist"
fi

echo "==> Creating database '$DB_NAME'"
if ! "$MYSQLADMIN" "${MYSQL_ARGS[@]}" create "$DB_NAME"; then
  echo "ERROR: could not create database '$DB_NAME'." >&2
  exit 1
fi
echo "    created"
echo ""

# -------------------------------------------------------------- importing -----
import_dir() {
  label="$1"
  dir="$REPO_DIR/$label"

  if [ ! -d "$dir" ]; then
    echo "ERROR: missing directory $label" >&2
    exit 1
  fi

  echo "==> Importing $label/"
  found=0
  for f in "$dir"/*.sql; do
    [ -e "$f" ] || continue
    found=1
    rel="$label/$(basename "$f")"
    printf '    %-42s' "$rel"
    err_file="$(mktemp)"
    if "$MYSQL" "${MYSQL_ARGS[@]}" "$DB_NAME" < "$f" 2>"$err_file"; then
      if [ -s "$err_file" ]; then
        echo "ok (with warnings)"
        sed 's/^/        /' "$err_file"
      else
        echo "ok"
      fi
      rm -f "$err_file"
    else
      echo "FAILED"
      echo "" >&2
      echo "=============================================================" >&2
      echo " IMPORT FAILED at: $rel" >&2
      echo "=============================================================" >&2
      sed 's/^/ /' "$err_file" >&2
      rm -f "$err_file"
      echo "" >&2
      echo " The error above came from that file. Its owner is named in" >&2
      echo " its comment header -- tell them, or fix it if it is yours," >&2
      echo " then re-run ./db/reset.sh." >&2
      echo " A foreign-key error here (errno 150 / error 1452) usually" >&2
      echo " means a file runs too early for what it depends on." >&2
      exit 1
    fi
  done
  if [ "$found" -eq 0 ]; then
    echo "    (no .sql files yet)"
  fi
}

import_dir "db/schema"
import_dir "db/seed"
import_dir "db/advanced"

echo ""
echo "============================================================"
echo " SUCCESS"
echo "============================================================"
echo " '$DB_NAME' was rebuilt from db/schema/, db/seed/ and db/advanced/."
echo ""
echo " db/queries/*.sql was NOT run -- that is intentional. Run yours by hand:"
echo "   \"$MYSQL\" -h $DB_HOST -P $DB_PORT -u $DB_USER -p $DB_NAME < db/queries/<you>.sql"
echo " or paste it into phpMyAdmin's SQL tab (http://localhost/phpmyadmin)."
echo ""
