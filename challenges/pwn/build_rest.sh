#!/bin/bash
cd /mnt/d/ctf/challenges/pwn

for d in pwn02 pwn03 pwn04 pwn06 pwn07; do
    gcc -no-pie -fno-stack-protector -w -o $d/vuln $d/vuln.c
    echo "Built $d"
done

# pwn05: 카나리 ON
gcc -no-pie -w -o pwn05/vuln pwn05/vuln.c
echo "Built pwn05 (canary)"

# pwn08: PIE ON
gcc -pie -fpie -w -o pwn08/vuln pwn08/vuln.c
echo "Built pwn08 (PIE)"

ls -la pwn*/vuln
echo "=== 모든 PWN 빌드 완료 ==="
