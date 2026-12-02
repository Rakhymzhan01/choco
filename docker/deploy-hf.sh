#!/bin/sh
# Upload the last commit to a Hugging Face Docker Space.
# Usage: docker/deploy-hf.sh <hf-username>/<space-name>
# Uses SSH if your key is added at huggingface.co/settings/keys; otherwise git asks for your username and a "write" token.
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
# use SSH when this computer's key is linked to a Hugging Face account, otherwise HTTPS (username + write token)
if ssh -o BatchMode=yes -o ConnectTimeout=10 -T git@hf.co 2>&1 | grep -q "^Hi " && ! ssh -o BatchMode=yes -T git@hf.co 2>&1 | grep -q "Hi anonymous"; then
  REMOTE="git@hf.co:spaces/$SPACE"
else
  REMOTE="https://huggingface.co/spaces/$SPACE"
fi
echo "Pushing to $REMOTE"
git push --force "$REMOTE" main
echo "Pushed. Build log: https://huggingface.co/spaces/$SPACE  Site: https://$(echo "$SPACE" | tr '/' '-' | tr '[:upper:]_.' '[:lower:]--').hf.space"
