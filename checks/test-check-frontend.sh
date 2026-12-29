#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

# 1. 反面样例：每条规则 F01–F06 都必须至少命中一条 FAIL，且整体退出码为 1
set +e
out=$(node checks/check-frontend.mjs checks/fixtures/frontend/bad 2>&1)
bad_code=$?
set -e
if [ "$bad_code" -ne 1 ]; then
  echo "bad fixtures expected exit 1, got $bad_code"
  echo "$out"
  exit 1
fi
for r in F01 F02 F03 F04 F05 F06; do
  echo "$out" | grep -q "FAIL $r " || { echo "missing FAIL for $r"; echo "$out"; exit 1; }
done
echo "$out" | tail -n 1 | grep -Eq '^[0-9]+ pass, [0-9]+ fail$' || { echo "missing summary line: $(echo "$out" | tail -n 1)"; exit 1; }
# F05 必须同时命中大写文件名与下划线文件名
echo "$out" | grep -q "FAIL F05 .*ListPage.vue:" || { echo "missing FAIL for F05 ListPage.vue"; exit 1; }
echo "$out" | grep -q "FAIL F05 .*list_page.vue:" || { echo "missing FAIL for F05 list_page.vue"; exit 1; }

# 2. 正面样例：安全写法（import 行含 /api/ 不算 F02、状态码用常量、框架类名）必须 0 FAIL 且退出 0
good=$(node checks/check-frontend.mjs checks/fixtures/frontend/good)
if echo "$good" | grep -q '^FAIL'; then
  echo "good fixtures must have no FAIL:"
  echo "$good"
  exit 1
fi

# 3. frontend-uniapp 样板必须 0 FAIL 且退出 0
node checks/check-frontend.mjs frontend-uniapp > /tmp/cf.txt
! grep -q '^FAIL' /tmp/cf.txt
node checks/check-frontend.mjs frontend-uniapp > /dev/null

# 4. --changed 在非 git 目录必须退出 2
repo=$(pwd)
tmpdir=$(mktemp -d)
trap 'rm -rf "$tmpdir"' EXIT
set +e
(cd "$tmpdir" && node "$repo/checks/check-frontend.mjs" --changed > /dev/null 2>&1)
code=$?
set -e
if [ "$code" -ne 2 ]; then
  echo "--changed in non-git dir expected exit 2, got $code"
  exit 1
fi

echo "check-frontend self-test OK"
