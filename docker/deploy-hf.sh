#!/bin/sh
# Upload the last commit to a Hugging Face Docker Space.
# Usage: docker/deploy-hf.sh <hf-username>/<space-name>
# Git asks for your Hugging Face username and an access token with "write" permission as the password.
# Only committed files are sent (git archive), so git-ignored files such as images/brand/ never leave this computer.
# Images go through Git LFS because the Hub refuses plain binary files.
set -e
SPACE="$1"
[ -n "$SPACE" ] || { echo "usage: $0 <hf-username>/<space-name>"; exit 1; }
SRC=$(git rev-parse --show-toplevel)
REV=$(git -C "$SRC" rev-parse --short HEAD)
TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

git -C "$SRC" archive HEAD | tar -x -C "$TMP"
cd "$TMP"
git init -q -b main
git lfs install --local >/dev/null
git lfs track "*.jpg" "*.jpeg" "*.png" "*.gif" "*.webp" >/dev/null
git add -A
git -c user.name="deploy" -c user.email="deploy@localhost" commit -q -m "Deploy $REV"
echo "Snapshot of $REV ready: $(git ls-files | wc -l | tr -d ' ') files, $(git lfs ls-files | wc -l | tr -d ' ') via LFS"
[ -n "$DRY_RUN" ] && { echo "DRY_RUN set, not pushing"; exit 0; }
git push --force "https://huggingface.co/spaces/$SPACE" main
echo "Pushed. Build log: https://huggingface.co/spaces/$SPACE  Site: https://$(echo "$SPACE" | tr '/' '-' | tr '[:upper:]_.' '[:lower:]--').hf.space"
