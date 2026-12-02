#!/bin/bash
# Stoots website - Git commit + tag script
# Commits whatever's staged/unstaged and tags it with the version currently in VERSION.md, read dynamically so this
# script never goes stale the way a hardcoded version number does.
#
# Versioning has two stages:
#   - Before the first stable release (now): Semantic Versioning (https://semver.org) on 0.x.y, tagged v0.x.y. A new
#     0.x.y must be higher than the latest one.
#   - From the first stable release on: Date Versioning (https://datevers.ing), the UTC release date as YY.MM.DD, plus
#     -1, -2... for later releases the same UTC day, tagged vYY.MM.DD. It's never a future date. There is no 1.0.0:
#     the first stable release is the first Date Version, and once a Date Version is tagged, SemVer is refused.
#
#   ./commit.sh          check VERSION.md, then commit and tag it
#   ./commit.sh --next   print the version to use next
#
# Releases are made on test (or a branch off it): staging and main only change through pull requests,
# test -> staging -> main, so this refuses to run on either of them. It never pushes: it prints the commands.
set -e

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$DIR"

SEMVER='^0\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$'
DATEVER='^[0-9]{2}\.(0[1-9]|1[0-2])\.(0[1-9]|[12][0-9]|3[01])(-[1-9][0-9]*)?$'
TODAY="$(date -u +%y.%m.%d)"

latest_semver() { git tag -l 'v*' 2>/dev/null | sed 's/^v//' | grep -E "$SEMVER" | sort -V | tail -n1; }
latest_datever() { git tag -l 'v*' 2>/dev/null | sed 's/^v//' | grep -E "$DATEVER" | sort -V | tail -n1; }

# Today's Date Version: YY.MM.DD, or the next -N if today's is already tagged.
next_datever() {
    if ! git rev-parse -q --verify "refs/tags/v$TODAY" >/dev/null; then echo "$TODAY"; return; fi
    local n=1
    while git rev-parse -q --verify "refs/tags/v$TODAY-$n" >/dev/null; do n=$((n + 1)); done
    echo "$TODAY-$n"
}
next_version() {
    if [ -n "$(latest_datever)" ]; then echo "$(next_datever)"; return; fi
    local latest; latest="$(latest_semver)"
    if [ -z "$latest" ]; then echo "0.1.0, or $(next_datever) for the first stable release"; return; fi
    IFS=. read -r _ minor patch <<< "$latest"
    echo "0.$minor.$((patch + 1)) for fixes, 0.$((minor + 1)).0 for new features, or $(next_datever) for the first stable release"
}

if [ "${1:-}" = "--next" ]; then next_version; exit 0; fi

# Works on a brand-new repository too (no commits yet), where HEAD doesn't name a commit.
BRANCH="$(git symbolic-ref --short -q HEAD || true)"
if [ "$BRANCH" = "main" ] || [ "$BRANCH" = "staging" ]; then
    echo "You're on $BRANCH. Releases are made on test, then go test -> staging -> main through pull requests: git switch test" >&2
    exit 1
fi

VERSION="$(tr -d '[:space:]' < "$DIR/VERSION.md")"

if [[ "$VERSION" =~ $DATEVER ]]; then
    DATE="${VERSION%%-*}"
    if ! date -u -d "20${DATE//./-}" >/dev/null 2>&1 || [ "$(date -u -d "20${DATE//./-}" +%y.%m.%d)" != "$DATE" ]; then
        echo "VERSION.md holds '$VERSION', which isn't a real date (YY.MM.DD, see https://datevers.ing)." >&2
        exit 1
    fi
    if [[ "$DATE" > "$TODAY" ]]; then
        echo "VERSION.md is dated $DATE, after today ($TODAY UTC). Date Versions can't be in the future. Next: $(next_version)" >&2
        exit 1
    elif [[ "$DATE" < "$TODAY" ]]; then
        echo "Warning: VERSION.md is dated $DATE, but today is $TODAY (UTC). Releasing today? Use $(next_datever)." >&2
    fi
    LATEST="$(latest_datever)"
    if [ -n "$LATEST" ] && [ "$VERSION" != "$LATEST" ] && ! git rev-parse -q --verify "refs/tags/v$VERSION" >/dev/null \
        && [ "$(printf '%s\n%s\n' "$LATEST" "$VERSION" | sort -V | tail -n1)" != "$VERSION" ]; then
        echo "VERSION.md holds $VERSION, which is before the latest release, v$LATEST. Next: $(next_version)" >&2
        exit 1
    fi
elif [[ "$VERSION" =~ $SEMVER ]]; then
    if [ -n "$(latest_datever)" ]; then
        echo "VERSION.md holds $VERSION, but this project has moved to Date Versioning (v$(latest_datever)) and never goes back. Next: $(next_version)" >&2
        exit 1
    fi
    LATEST="$(latest_semver)"
    if [ -n "$LATEST" ] && [ "$VERSION" != "$LATEST" ] && ! git rev-parse -q --verify "refs/tags/v$VERSION" >/dev/null \
        && [ "$(printf '%s\n%s\n' "$LATEST" "$VERSION" | sort -V | tail -n1)" != "$VERSION" ]; then
        echo "VERSION.md holds $VERSION, which is lower than the latest release, v$LATEST. Next: $(next_version)" >&2
        exit 1
    fi
else
    echo "VERSION.md holds '$VERSION', which is neither a pre-stable SemVer version (0.x.y) nor a Date Version (YY.MM.DD or YY.MM.DD-N, with no 'v', see https://datevers.ing). There is no 1.0.0: the first stable release is a Date Version." >&2
    echo "Next: $(next_version)" >&2
    exit 1
fi

git add -A
# config.php holds the server's own settings and is never committed (it's gitignored; this is the backstop).
if git diff --cached --name-only | grep -qx 'config.php' || git ls-files --error-unmatch config.php >/dev/null 2>&1; then
    git reset -q -- config.php 2>/dev/null || git rm -q --cached config.php 2>/dev/null || true
    echo "config.php is never committed, so nothing was. Check it is in .gitignore (and run git rm --cached config.php if git already tracks it), then try again." >&2
    exit 1
fi
if ! git diff --cached --quiet 2>/dev/null || ! git rev-parse -q --verify HEAD >/dev/null; then
    git commit -m "$(cat <<MSG
Release v${VERSION}

See CHANGELOG.md for details.
MSG
)"
else
    echo "Nothing to commit - tagging the current HEAD as v${VERSION}."
fi

if git rev-parse -q --verify "refs/tags/v${VERSION}" >/dev/null; then
    echo "Tag v${VERSION} already exists - skipping."
else
    git tag -a "v${VERSION}" -m "Stoots website v${VERSION}"
    echo "Tagged v${VERSION}."
fi

echo "Push with: git push origin $BRANCH --tags"
echo "Then open a pull request into staging: gh pr create --base staging --head $BRANCH"
echo "Once staging is checked, open one from staging into main: gh pr create --base main --head staging"
