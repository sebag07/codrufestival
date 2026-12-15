#!/usr/bin/env bash
#
# Pulls new commits from origin/master into the live site. A cPanel cron job runs it every minute.
#
# It only fast-forwards. The server has its own WordPress core and plugin updates, so if a commit touches
# a file that was also changed on the server, git refuses the whole update and the site stays as it was.

set -euo pipefail

PHP_BIN="${PHP_BIN:-/usr/local/bin/php}"
SITE_URL="${SITE_URL:-https://www.codrufestival.ro}"
STATE_DIR="${STATE_DIR:-$HOME/.codru-deploy}"

log() {
  echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"
}

# From the command line LiteSpeed can only queue a purge. The next uncached page view carries it out.
purge_cache() {
  "$PHP_BIN" -r '
    define("LITESPEED_CLI", true);
    $_SERVER["HTTP_HOST"] = parse_url($argv[1], PHP_URL_HOST);
    $_SERVER["REQUEST_URI"] = "/";
    $_SERVER["HTTPS"] = "on";
    require "wp-load.php";
    do_action("litespeed_purge_all", "deploy");
  ' "$SITE_URL" && curl -fsS -m 30 -o /dev/null "$SITE_URL/?deploy=$1"
}

# Everything runs inside a function so bash has read the whole file before git replaces it.
main() {
  cd "$(dirname "${BASH_SOURCE[0]}")/.."
  mkdir -p "$STATE_DIR"

  exec 9>"$STATE_DIR/lock"
  flock -n 9 || return 0

  git fetch --quiet origin master

  if git merge-base --is-ancestor origin/master HEAD; then
    return 0
  fi

  local from to output
  from="$(git rev-parse --short HEAD)"
  to="$(git rev-parse --short origin/master)"

  # Report a commit that cannot be applied once, not every minute.
  if [[ "$(cat "$STATE_DIR/failed" 2>/dev/null || true)" == "$to" ]]; then
    return 0
  fi

  if ! output="$(git merge --ff-only origin/master 2>&1)"; then
    echo "$to" > "$STATE_DIR/failed"
    log "FAILED $from -> $to, the site was not changed:"
    echo "$output"
    return 1
  fi

  rm -f "$STATE_DIR/failed"
  log "Deployed $from -> $to: $(git log -1 --format=%s)"

  purge_cache "$to" || log "The cache could not be cleared. Purge it in wp-admin, under LiteSpeed Cache."
}

main "$@"
exit
