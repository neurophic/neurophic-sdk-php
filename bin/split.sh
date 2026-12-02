#!/usr/bin/env bash
#
# Mirror each package into its own read-only repository and tag it, the way Laravel
# publishes the illuminate/* components from laravel/framework. Packagist indexes the
# mirrors, so this is the release step. Run it from main after tagging the monorepo:
#
#   git tag v0.1.0 && git push origin v0.1.0
#   bin/split.sh v0.1.0
#
# It pushes over your own SSH key; no token or secret is involved. Each package's history
# is extracted with `git subtree split`, so the mirrors keep the commits that touched them.
set -euo pipefail

TAG="${1:-}"
if [[ -z "$TAG" ]]; then
    echo "usage: bin/split.sh <tag>   e.g. bin/split.sh v0.1.0" >&2
    exit 1
fi

# Where the mirrors live. Overridable for testing against local bare repositories.
REMOTE_BASE="${SPLIT_REMOTE_BASE:-git@github.com:neurophic/}"
PACKAGES=(
    "neurophic:neurophic-php"
    "laravel:neurophic-laravel"
)

cd "$(git rev-parse --show-toplevel)"

if [[ -z "${ALLOW_DIRTY:-}" ]] && [[ -n "$(git status --porcelain)" ]]; then
    echo "working tree is not clean; commit or stash first" >&2
    exit 1
fi

if ! git rev-parse -q --verify "refs/tags/$TAG" >/dev/null; then
    echo "tag $TAG does not exist; create it on the monorepo first" >&2
    exit 1
fi

if [[ "$(git rev-parse "refs/tags/$TAG^{commit}")" != "$(git rev-parse HEAD)" ]]; then
    echo "tag $TAG does not point at HEAD; check out the tagged commit first" >&2
    exit 1
fi

for entry in "${PACKAGES[@]}"; do
    dir="${entry%%:*}"
    repo="${entry##*:}"
    remote="${REMOTE_BASE}${repo}.git"

    echo "==> packages/$dir -> $remote"
    sha="$(git subtree split --prefix="packages/$dir")"
    echo "    split commit $sha"
    git push --force "$remote" "$sha:refs/heads/main"
    git push --force "$remote" "$sha:refs/tags/$TAG"
    echo "    pushed main and $TAG"
done

echo "done: both mirrors are at $TAG"
