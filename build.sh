#!/usr/bin/env bash
set -euo pipefail

# Build+push obrazu (docker/php/Dockerfile) do własnego registry. Domyślnie target prod
# (identyczny obraz co CI na GitHubie); --dev przełącza na target devapp (FrankenPHP +
# WebProfiler, APP_ENV=dev). Tagi jak w CI: <ver>-<arch>, <maj.min>-<arch>, latest-<arch>.
#
#   ./build.sh --registry 192.168.1.1:5000 --insecure --tag latest
#   ./build.sh --registry registry.local:5000 --tag 1.2.3
#   ./build.sh --registry registry.local:5000 --tag latest --arch amd64,arm64
#   ./build.sh --registry 192.168.1.1:5000 --insecure --dev
#
# Logowanie do registry wykonaj wcześniej: docker login <registry>

REGISTRY=""
TAG=""
ARCH=""
INSECURE=0
DEV=0
IMAGE_NAME="messenger-monitoring-api"
BUILDER="mm-api-builder"

usage() {
    cat <<EOF
usage: $0 --registry <host:port> [--tag <ver|latest>] [--arch amd64,arm64] [--insecure] [--dev]
  --tag brak      → wersja z git taga v* (jak w CI)
  --arch brak     → tylko architektura lokalna
  --dev           → target devapp (samowystarczalny dev z WebProfilerem) zamiast prod
EOF
    die ""
}
die() { [ -n "$1" ] && echo "błąd: $1" >&2; exit 1; }

while [ $# -gt 0 ]; do
    case $1 in
        --registry)  REGISTRY=${2:-}; shift 2 ;;
        --tag)       TAG=${2:-}; shift 2 ;;
        --arch)      ARCH=${2:-}; shift 2 ;;
        --insecure)  INSECURE=1; shift ;;
        --dev)       DEV=1; shift ;;
        -h|--help)   usage ;;
        *)           usage "nieznany argument: $1" ;;
    esac
done

[ -n "$REGISTRY" ] || usage "wymagane --registry <host:port>"

command -v docker >/dev/null || die "docker nie znaleziony"
command -v git >/dev/null || die "git nie znaleziony"

LOCAL_ARCH=$(uname -m)
case "$LOCAL_ARCH" in
    x86_64) LOCAL_PLATFORM="linux/amd64" ;;
    aarch64|arm64) LOCAL_PLATFORM="linux/arm64" ;;
    *) die "nieznana architektura hosta: $LOCAL_ARCH" ;;
esac

PLATFORM="$LOCAL_PLATFORM"
SUFFIX="${LOCAL_PLATFORM##*/}"
if [ -n "$ARCH" ]; then
    PLATFORM=$(echo "$ARCH" | tr ',' '\n' | sed 's|^linux/||' | sed 's|^|linux/|' | sort -u | tr '\n' ',' | sed 's|,$||')
    if [ "$PLATFORM" != "$LOCAL_PLATFORM" ] && [ "$(echo "$PLATFORM" | awk -F, '{print NF}')" -gt 1 ]; then
        SUFFIX=""
        echo "info: build multiarch ($PLATFORM) — bez sufiksu -arch w tagach, QEMU dla cudzych arch (wolno)"
    else
        SUFFIX="${PLATFORM##*/}"
    fi
fi

PLATFORMS="$PLATFORM"

# Tagi: z git taga (v1.2.3 → 1.2.3-arch + 1.2-arch + latest-arch, identycznie jak CI),
# --tag latest → tylko latest-arch, --tag 1.2.3 → jak semver z CI.
if [ -n "$TAG" ]; then
    VERSION="$TAG"
else
    VERSION=$(git describe --tags --match 'v*' --abbrev=0 2>/dev/null | sed 's/^v//') || VERSION=""
fi

REPO="$REGISTRY/$IMAGE_NAME"
# --dev → target devapp i wariant tagów z "-dev" (nie zlewają się z produkcją)
if [ "$DEV" -eq 1 ]; then
    TARGET="devapp"
    VARIANT="-dev"
else
    TARGET="prod"
    VARIANT=""
fi

TAGS=()
if [ "$VERSION" = "latest" ] || [ -z "$VERSION" ]; then
    [ -n "$VERSION" ] || echo "info: brak taga v* i --tag — pojedzie tylko latest${VARIANT}${SUFFIX:+-$SUFFIX}"
    TAGS+=("$REPO:latest${VARIANT}${SUFFIX:+-$SUFFIX}")
else
    MAJMIN="${VERSION%.*}"
    TAGS+=("$REPO:${VERSION}${VARIANT}${SUFFIX:+-$SUFFIX}" "$REPO:${MAJMIN}${VARIANT}${SUFFIX:+-$SUFFIX}" "$REPO:latest${VARIANT}${SUFFIX:+-$SUFFIX}")
fi

# Insecure registry wymaga buildkitda z włączonym HTTP — kontener-builder z configiem.
if [ "$INSECURE" -eq 1 ]; then
    CONF_DIR=$(mktemp -d)
    cat > "$CONF_DIR/buildkitd.toml" <<EOF
[registry."$REGISTRY"]
  http = true
  insecure = true
EOF
    docker buildx rm "$BUILDER" --force >/dev/null 2>&1 || true
    docker buildx create --name "$BUILDER" --driver docker-container \
        --config "$CONF_DIR/buildkitd.toml" --bootstrap >/dev/null
else
    docker buildx inspect "$BUILDER" >/dev/null 2>&1 \
        || docker buildx create --name "$BUILDER" --driver docker-container --bootstrap >/dev/null
fi

echo ">> platform: $PLATFORM"
echo ">> target:   $TARGET"
echo ">> repo:     $REPO"
printf '>> tag:      %s\n' "${TAGS[@]}"

docker buildx build \
    --builder "$BUILDER" \
    --file docker/php/Dockerfile \
    --target "$TARGET" \
    --platform "$PLATFORM" \
    $(for t in "${TAGS[@]}"; do echo "--tag $t"; done) \
    --push \
    .

echo "OK: obraz wypchnięty do $REGISTRY"
