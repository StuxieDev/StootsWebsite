#!/bin/bash
# Stoots website - deploy to the web host (Stuxedo) over SSH.
# Run by .github/workflows/deploy.yml; by hand with the same variables set:
#
#   DEPLOY_HOST     the SSH host
#   DEPLOY_USER     the SSH username
#   DEPLOY_PATH     the site's folder on the server (it holds public/ and views/), relative to the SSH login's home
#                   folder or absolute. The domain's document root must be its public/: nothing outside public/
#                   (views/, config.php...) is ever served.
#   DEPLOY_CONFIG   optional: a settings file (e.g. deploy/staging.config.php) uploaded as config.php, only if the
#                   server has no config.php yet. After that the server's config.php is its own.
#   DEPLOY_OLD_PATH optional: the site's previous folder. If DEPLOY_PATH has no config.php (or maintenance.flag) yet,
#                   they're copied from there first, so a site moved to a new folder keeps the server's own settings.
#                   The old folder itself is left as it is.
#   DEPLOY_SITE_URL optional: the copy's address, written into DEPLOY_CONFIG in place of __SITE_URL__ (staging's
#                   address isn't kept in the repository, so deploy.yml passes it from the STAGING_URL secret)
#   DEPLOY_KEY      optional: the SSH private key to use (default: ssh's own choice)
#   DEPLOY_KNOWN_HOSTS_FILE  optional: a known_hosts file holding the host's keys (default: ~/.ssh/known_hosts)
#   DEPLOY_PORT     optional, default 22
#   DEPLOY_DRY_RUN=1  show what would change without changing anything
#
# With DEPLOY_HOST empty, DEPLOY_PATH is a local folder: handy for testing what would be uploaded.
#
#   DEPLOY_HOST=... DEPLOY_USER=... DEPLOY_PATH=stoots.org DEPLOY_CONFIG=deploy/live.config.php \
#     DEPLOY_KEY="$HOME/.ssh/stoots_deploy" bash scripts/deploy.sh
#
# How: the files go up as one tar stream, and a single command on the server unpacks them into a temporary folder
# and rsyncs them into place. Some hosts run SSH commands through a wrapper that runs nothing if a command is
# multi-line or contains "set -e", so the server's part is one line of steps chained with && (each runs only if the
# one before worked).
#
# What's uploaded: public/, views/, VERSION.md, CHANGELOG.md and config.example.php. Earlier versions also put a
# fallback .htaccess in the site's folder (beside public/) that sent every request into public/. The host applies a
# parent folder's .htaccess to requests under public/ too, so that file sent /favicon.svg to public/public/favicon.svg
# and every page 404'd; each deploy now removes it (only that file: it starts with "# Uploaded by scripts/deploy.sh").
# Files the server keeps for itself are never touched: config.php, maintenance.flag, public/.well-known/ (HTTPS
# certificate checks) and anything else outside those folders. Inside public/ and views/, files removed from the
# repo are removed from the server too, so the server matches the repo.
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DIR"

: "${DEPLOY_PATH:?Set DEPLOY_PATH to the site folder on the server (the one that holds public/)}"
PORT="${DEPLOY_PORT:-22}"
DRY="${DEPLOY_DRY_RUN:-0}"
CONFIG="${DEPLOY_CONFIG:-}"
case "$DEPLOY_PATH" in *[!A-Za-z0-9._/~-]*) echo "DEPLOY_PATH may only use letters, digits and . _ / ~ -" >&2; exit 1 ;; esac
OLD="${DEPLOY_OLD_PATH:-}"
case "$OLD" in *[!A-Za-z0-9._/~-]*) echo "DEPLOY_OLD_PATH may only use letters, digits and . _ / ~ -" >&2; exit 1 ;; esac
[ -z "$CONFIG" ] || [ -f "$CONFIG" ] || { echo "DEPLOY_CONFIG: no file $CONFIG" >&2; exit 1; }

DIRS=(public views)
FILES=(VERSION.md CHANGELOG.md config.example.php)
for s in "${DIRS[@]}" "${FILES[@]}"; do [ -e "$s" ] || { echo "Missing $s - run this from the repository." >&2; exit 1; }; done

RSYNC="rsync -a --delete --itemize-changes"
DONE="Deployed v$(tr -d '[:space:]' < VERSION.md)."
if [ "$DRY" = "1" ]; then RSYNC+=" --dry-run"; DONE="${DONE%.} (dry run: nothing changed)."; fi
P="$DEPLOY_PATH"

# The upload: the site, plus deploy/ files renamed into place under _deploy/ for the server's steps to pick up.
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$STAGE/_deploy"
if [ -n "$CONFIG" ]; then
    if grep -q '__SITE_URL__' "$CONFIG"; then
        # A settings file whose address isn't in the repository (staging's): fill it in from DEPLOY_SITE_URL.
        SITE_URL_VALUE="${DEPLOY_SITE_URL:-}"
        SITE_URL_VALUE="${SITE_URL_VALUE%/}"
        case "$SITE_URL_VALUE" in https://?*) ;; *) echo "$CONFIG needs DEPLOY_SITE_URL (https://...) to fill in its address." >&2; exit 1 ;; esac
        case "$SITE_URL_VALUE" in *[!A-Za-z0-9.:/_-]*) echo "DEPLOY_SITE_URL may only use letters, digits and . : / _ -" >&2; exit 1 ;; esac
        sed "s|__SITE_URL__|$SITE_URL_VALUE|" "$CONFIG" > "$STAGE/_deploy/config.php"
    else
        cp "$CONFIG" "$STAGE/_deploy/config.php"
    fi
fi

# The server's part, as one line. $new is the temporary folder the upload is unpacked into.
STEPS=(
    "new=\$(mktemp -d \"\$HOME/.deploy-stoots-website.XXXXXX\")"
    "tar -xf - -C \"\$new\""
    "find \"\$new\" -type f \\( -name '*.php' -o -name '*.html' -o -name '*.css' -o -name '*.js' -o -name '*.svg' -o -name '*.json' -o -name '*.webmanifest' -o -name '*.md' -o -name '*.txt' -o -name '*.htaccess' -o -name '.htaccess' \\) -exec sed -i 's/\\r\$//' {} +"
    "chmod -R u=rwX,go=rX \"\$new\""
    "mkdir -p $P/public $P/views"
    "$RSYNC --filter='P /.well-known/' --exclude='/.well-known/' \"\$new/public/\" $P/public/"
    "$RSYNC \"\$new/views/\" $P/views/"
)
# A site moved to a new folder starts from the old folder's own config.php (and maintenance.flag, if it has one),
# once: only while the new folder has no config.php yet.
if [ -n "$OLD" ]; then
    if [ "$DRY" = "1" ]; then
        STEPS+=("([ -e $P/config.php ] || [ ! -f $OLD/config.php ] || echo 'would copy config.php (and maintenance.flag, if any) from $OLD')")
    else
        STEPS+=("([ -e $P/config.php ] || [ ! -f $OLD/config.php ] || (cp -p $OLD/config.php $P/config.php && ([ ! -f $OLD/maintenance.flag ] || cp -p $OLD/maintenance.flag $P/maintenance.flag) && echo 'config.php copied from $OLD.'))")
    fi
fi
for f in "${FILES[@]}"; do
    if [ "$DRY" = "1" ]; then STEPS+=("(cmp -s \"\$new/$f\" $P/$f || echo \"would update $f\")"); else STEPS+=("cp \"\$new/$f\" $P/$f"); fi
done
if [ "$DRY" = "1" ]; then
    STEPS+=("(! grep -qs '^# Uploaded by scripts/deploy.sh' $P/.htaccess || echo 'would remove the old fallback .htaccess')")
    [ -z "$CONFIG" ] || STEPS+=("([ -f $P/config.php ] && echo 'config.php kept' || echo 'would create config.php from $CONFIG')")
else
    STEPS+=("(! grep -qs '^# Uploaded by scripts/deploy.sh' $P/.htaccess || (rm -f $P/.htaccess && echo 'Removed the old fallback .htaccess.'))")
    [ -z "$CONFIG" ] || STEPS+=("([ -f $P/config.php ] && echo 'config.php kept (the server'\"'\"'s own).' || (cp \"\$new/_deploy/config.php\" $P/config.php && echo 'config.php created from $CONFIG.'))")
    # The move to stoots.org: a config.php still naming the old address is changed to the new one, once.
    STEPS+=("(! grep -q \"'https://stoots.stuxie.dev'\" $P/config.php 2>/dev/null || (sed -i \"s|'https://stoots.stuxie.dev'|'https://stoots.org'|\" $P/config.php && echo 'config.php: SITE_URL moved to https://stoots.org.'))")
fi
STEPS+=("rm -rf \"\$new\"" "echo '$DONE'")
REMOTE="${STEPS[0]}"
for s in "${STEPS[@]:1}"; do REMOTE+=" && $s"; done

upload() {
    tar --exclude='public/.dev-router.php' --exclude='.DS_Store' --exclude='Thumbs.db' -cf - "${DIRS[@]}" "${FILES[@]}" -C "$STAGE" _deploy
}

if [ -n "${DEPLOY_HOST:-}" ]; then
    : "${DEPLOY_USER:?Set DEPLOY_USER to the SSH username}"
    SSH=(ssh -T -p "$PORT" -o BatchMode=yes -o StrictHostKeyChecking=yes)
    [ -z "${DEPLOY_KEY:-}" ] || SSH+=(-i "$DEPLOY_KEY" -o IdentitiesOnly=yes)
    [ -z "${DEPLOY_KNOWN_HOSTS_FILE:-}" ] || SSH+=(-o UserKnownHostsFile="$DEPLOY_KNOWN_HOSTS_FILE")
    echo "Deploying v$(tr -d '[:space:]' < VERSION.md) to $DEPLOY_USER@$DEPLOY_HOST:$DEPLOY_PATH (port $PORT)"
    upload | "${SSH[@]}" "$DEPLOY_USER@$DEPLOY_HOST" "$REMOTE"
else
    mkdir -p "$DEPLOY_PATH"
    echo "Deploying to the local folder $DEPLOY_PATH"
    upload | (cd ~ && bash -c "$REMOTE")
fi
