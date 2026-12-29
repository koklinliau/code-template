#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

# 1. 反面样例：每条规则 B01–B10 都必须至少命中一条 FAIL，且整体退出码为 1
set +e
out=$(php checks/check-backend.php checks/fixtures/backend/bad 2>&1)
bad_code=$?
set -e
if [ "$bad_code" -ne 1 ]; then
  echo "bad fixtures expected exit 1, got $bad_code"
  exit 1
fi
for r in B01 B02 B03 B04 B05 B06 B07 B08 B09 B10; do
  echo "$out" | grep -q "FAIL $r " || { echo "missing FAIL for $r"; exit 1; }
done
echo "$out" | tail -n 1 | grep -Eq '^[0-9]+ pass, [0-9]+ fail$' || { echo "missing summary line: $(echo "$out" | tail -n 1)"; exit 1; }
# B01 必须命中关键字方法名 list
echo "$out" | grep -q "FAIL B01 .*BadNotice.php:[0-9]* .*list" || { echo "missing FAIL for B01 list() method"; exit 1; }
# B10 必须命中全限定 \max('id')
echo "$out" | grep -q "FAIL B10 .*BadService.php:[0-9]* .*max('id')" || { echo "missing FAIL for B10 \\max('id')"; exit 1; }

# 2. 正面样例：安全写法（array_intersect_key(request()->post(), ...)）必须 0 FAIL 且退出 0
good=$(php checks/check-backend.php checks/fixtures/backend/good)
if echo "$good" | grep -q '^FAIL'; then
  echo "good fixtures must have no FAIL:"
  echo "$good"
  exit 1
fi

# 3. webman 样板必须 0 FAIL 且退出 0
php checks/check-backend.php backend-webman > /tmp/cb.txt
! grep -q '^FAIL' /tmp/cb.txt
php checks/check-backend.php backend-webman > /dev/null

# 4. --changed 在非 git 目录必须退出 2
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
