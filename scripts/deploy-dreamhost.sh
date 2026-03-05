#!/usr/bin/env bash
set -euo pipefail

if [[ -z "${DREAMHOST_SSH_USER:-}" || -z "${DREAMHOST_SSH_HOST:-}" || -z "${DREAMHOST_APP_DIR:-}" ]]; then
  cat <<'USAGE'
Usage:
  DREAMHOST_SSH_USER=<user> \
  DREAMHOST_SSH_HOST=<host> \
  DREAMHOST_APP_DIR=<remote-app-path> \
  ./scripts/deploy-dreamhost.sh

Optional environment variables:
  DREAMHOST_PORT=<ssh-port>              (default: 22)
  DREAMHOST_REMOTE=<git-remote>          (default: origin)
  DREAMHOST_BRANCH=<git-branch>          (default: main)
  DREAMHOST_RUN_APP_DEPLOY=0|1           (default: 1)
USAGE
  exit 1
fi

DREAMHOST_PORT="${DREAMHOST_PORT:-22}"
DREAMHOST_REMOTE="${DREAMHOST_REMOTE:-origin}"
DREAMHOST_BRANCH="${DREAMHOST_BRANCH:-main}"
DREAMHOST_RUN_APP_DEPLOY="${DREAMHOST_RUN_APP_DEPLOY:-1}"

SSH_TARGET="${DREAMHOST_SSH_USER}@${DREAMHOST_SSH_HOST}"

echo "Deploy target: ${SSH_TARGET}:${DREAMHOST_APP_DIR}"
echo "Git sync: ${DREAMHOST_REMOTE}/${DREAMHOST_BRANCH}"

ssh -p "${DREAMHOST_PORT}" "${SSH_TARGET}" /bin/bash -s -- \
  "${DREAMHOST_APP_DIR}" \
  "${DREAMHOST_REMOTE}" \
  "${DREAMHOST_BRANCH}" \
  "${DREAMHOST_RUN_APP_DEPLOY}" <<'REMOTE_SCRIPT'
set -euo pipefail

APP_DIR="$1"
REMOTE_NAME="$2"
BRANCH_NAME="$3"
RUN_APP_DEPLOY="$4"

cd "${APP_DIR}"

echo "[remote] Pulling latest code..."
git fetch "${REMOTE_NAME}" "${BRANCH_NAME}"
git checkout "${BRANCH_NAME}"
git pull --ff-only "${REMOTE_NAME}" "${BRANCH_NAME}"

if [[ "${RUN_APP_DEPLOY}" == "1" ]]; then
  echo "[remote] Running app deploy script..."
  if [[ -x "./deploy/dreamhost/scripts/deploy.sh" ]]; then
    ./deploy/dreamhost/scripts/deploy.sh
  elif [[ -x "./deploy.sh" ]]; then
    ./deploy.sh
  else
    echo "[remote] Warning: no executable deploy script found; git pull complete."
  fi
fi

echo "[remote] Deployment complete."
REMOTE_SCRIPT
