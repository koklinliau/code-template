#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

# 1. 反面样例：每条规则 B01–B10 都必须至少命中一条 FAIL
out=$(php checks/check-backend.php checks/fixtures/backend/bad || true)
for r in B01 B02 B03 B04 B05 B06 B07 B08 B09 B10; do
  echo "$out" | grep -q "FAIL $r " || { echo "missing FAIL for $r"; exit 1; }
done

# 2. webman 样板必须 0 FAIL 且退出 0
php checks/check-backend.php backend-webman > /tmp/cb.txt
! grep -q '^FAIL' /tmp/cb.txt
php checks/check-backend.php backend-webman > /dev/null

# 3. --changed 在非 git 目录必须退出 2
repo=$(pwd)
tmpdir=$(mktemp -d)
trap 'rm -rf "$tmpdir"' EXIT
set +e
(cd "$tmpdir" && php "$repo/checks/check-backend.php" --changed > /dev/null 2>&1)
code=$?
set -e
if [ "$code" -ne 2 ]; then
  echo "--changed in non-git dir expected exit 2, got $code"
  exit 1
fi

echo "check-backend self-test OK"
