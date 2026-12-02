#!/usr/bin/env bash
# Checks VERSION.md and the newest CHANGELOG.md heading agree, then checks commit.sh's rules without committing.
# Versioning has two stages: SemVer on 0.x.y before the first stable release, then Date Versioning (YY.MM.DD, plus -1,
# -2... the same UTC day) from it on. There's no 1.0.0, no future dates, and no going back once a Date Version is tagged.
# Run with: bash tests/version.sh
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PASS=0
FAIL=0
check() {
    local name="$1"; shift
    if "$@"; then PASS=$((PASS + 1)); echo "ok   - $name"; else FAIL=$((FAIL + 1)); echo "FAIL - $name"; fi
}

SEMVER='^0\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$'
DATEVER='^[0-9]{2}\.(0[1-9]|1[0-2])\.(0[1-9]|[12][0-9]|3[01])(-[1-9][0-9]*)?$'
VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION.md")"
TODAY="$(date -u +%y.%m.%d)"
TOMORROW="$(date -u -d tomorrow +%y.%m.%d)"
YESTERDAY="$(date -u -d yesterday +%y.%m.%d)"

valid_version() { [[ "$VERSION" =~ $SEMVER ]] || [[ "$VERSION" =~ $DATEVER ]]; }
# Once released on Date Versioning, every later release is one too.
stays_on_dates() {
    git -C "$ROOT" tag -l 'v*' | sed 's/^v//' | grep -qE "$DATEVER" || return 0
    [[ "$VERSION" =~ $DATEVER ]]
}
changelog_leads() {
    [ "$(grep -m1 -oE '^## v[^[:space:]]+' "$ROOT/CHANGELOG.md" | sed 's/^## v//')" = "$VERSION" ]
}
docs_say_date_versioning() { grep -q 'datevers.ing' "$ROOT/README.md" && grep -q 'datevers.ing' "$ROOT/CHANGELOG.md"; }

# commit.sh in a throwaway repo on test, optionally with a tag already there: it must refuse these versions before
# committing anything...
commit_script_rejects() {
    local version="$1" tag="${2:-}" tmp; tmp="$(mktemp -d)"
    cp "$ROOT/commit.sh" "$tmp/"
    ( cd "$tmp" && git init -q -b test && git -c user.name=t -c user.email=t@t commit -q --allow-empty -m init \
        && { [ -z "$tag" ] || git tag "$tag"; } && echo "$version" > VERSION.md && ! bash commit.sh >/dev/null 2>&1 \
        && [ "$(git log --oneline | wc -l)" -eq 1 ] )
    local r=$?; rm -rf "$tmp"; return $r
}
# ...and accept and tag these.
commit_script_accepts() {
    local version="$1" tag="${2:-}" tmp; tmp="$(mktemp -d)"
    cp "$ROOT/commit.sh" "$tmp/"
    ( cd "$tmp" && git init -q -b test && git config user.name t && git config user.email t@t && git commit -q --allow-empty -m init \
        && { [ -z "$tag" ] || git tag "$tag"; } && echo "$version" > VERSION.md \
        && bash commit.sh >/dev/null 2>&1 && git rev-parse -q --verify "refs/tags/v$version" >/dev/null )
    local r=$?; rm -rf "$tmp"; return $r
}
# ...and refuse to release on staging or main (they only change through pull requests).
commit_script_rejects_branch() {
    local tmp; tmp="$(mktemp -d)"
    cp "$ROOT/commit.sh" "$tmp/"
    ( cd "$tmp" && git init -q -b "$1" && echo "$TODAY" > VERSION.md && ! bash commit.sh >/dev/null 2>&1 \
        && [ -z "$(git log --oneline 2>/dev/null)" ] && [ -z "$(git tag)" ] )
    local r=$?; rm -rf "$tmp"; return $r
}

check "VERSION.md ($VERSION) is a 0.x.y or Date Version" valid_version
check "VERSION.md stays on Date Versioning once a Date Version is tagged" stays_on_dates
check "the newest '## v...' heading in CHANGELOG.md is VERSION.md" changelog_leads
check "the README and changelog say which versioning stage it's in (datevers.ing)" docs_say_date_versioning

for bad in 0.1 1.0.0 2.10.3 v0.1.0 0.2.0-beta 01.2.3 abc "v$TODAY" 26.13.01 26.02.30 "$TODAY-0" "$TOMORROW"; do
    check "commit.sh refuses '$bad'" commit_script_rejects "$bad"
done
check "commit.sh refuses a 0.x.y lower than the latest" commit_script_rejects 0.1.9 v0.2.0
check "commit.sh refuses SemVer once a Date Version is tagged" commit_script_rejects 0.9.0 "v$YESTERDAY"
check "commit.sh refuses a Date Version before the latest" commit_script_rejects "$YESTERDAY" "v$TODAY"
check "commit.sh accepts 0.2.0 before the first stable release" commit_script_accepts 0.2.0 v0.1.9
check "commit.sh accepts today ($TODAY) as the first stable release" commit_script_accepts "$TODAY" v0.6.0
check "commit.sh accepts today's second release ($TODAY-1)" commit_script_accepts "$TODAY-1" "v$TODAY"
for b in main staging; do
    check "commit.sh refuses to run on $b" commit_script_rejects_branch "$b"
done

echo "$PASS passed, $FAIL failed"
[ "$FAIL" -eq 0 ]
