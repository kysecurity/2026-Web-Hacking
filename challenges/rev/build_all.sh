#!/bin/bash
# REV 바이너리 전체 빌드 스크립트 (WSL에서 실행)
set -e

BASE="$(cd "$(dirname "$0")" && pwd)"
echo "=== REV 챌린지 빌드 ==="

# REV-01: strings
echo "[*] REV-01: strings"
gcc -o "$BASE/rev01/crackme" "$BASE/rev01/crackme.c" -s 2>/dev/null || \
gcc -o "$BASE/rev01/crackme" "$BASE/rev01/crackme.c"

# REV-02: XOR
echo "[*] REV-02: XOR"
gcc -o "$BASE/rev02/crackme" "$BASE/rev02/crackme.c" -s

# REV-03: ROT13
echo "[*] REV-03: Encoding chain"
gcc -o "$BASE/rev03/crackme" "$BASE/rev03/crackme.c" -s

# REV-04: Serial key
echo "[*] REV-04: Serial key"
gcc -o "$BASE/rev04/crackme" "$BASE/rev04/crackme.c" -s -O2

# REV-05: Anti-debug
echo "[*] REV-05: Anti-debug"
gcc -o "$BASE/rev05/crackme" "$BASE/rev05/crackme.c" -s

# REV-06: VM
echo "[*] REV-06: Virtual Machine"
gcc -o "$BASE/rev06/crackme" "$BASE/rev06/crackme.c" -s -O1

# REV-07: Self-modifying
echo "[*] REV-07: Self-modifying"
gcc -o "$BASE/rev07/crackme" "$BASE/rev07/crackme.c" -s -no-pie

# REV-08: Obfuscation
echo "[*] REV-08: Multi-layer obfuscation"
gcc -o "$BASE/rev08/crackme" "$BASE/rev08/crackme.c" -s -O2

echo ""
echo "=== 빌드 완료 ==="
ls -la "$BASE"/rev*/crackme 2>/dev/null
