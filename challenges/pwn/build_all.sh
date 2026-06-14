#!/bin/bash
# PWN 바이너리 전체 빌드 스크립트 (WSL에서 실행)
set -e

BASE="$(cd "$(dirname "$0")" && pwd)"
echo "=== PWN 챌린지 빌드 ==="

# flag.txt 생성 함수
make_flag() {
    local dir="$1"
    local flag="$2"
    echo -n "$flag" > "$dir/flag.txt"
    chmod 444 "$dir/flag.txt"
}

# PWN-01: 스택 BOF (32비트, 보호 없음)
echo "[*] PWN-01: Stack BOF"
gcc -m32 -no-pie -fno-stack-protector -w \
    -o "$BASE/pwn01/vuln" "$BASE/pwn01/vuln.c"
make_flag "$BASE/pwn01" "FLAG{g3ts_1s_d4ng3r0us_buff3r_0v3rfl0w_101}"

# PWN-02: 포맷 스트링 (64비트, 보호 없음)
echo "[*] PWN-02: Format String"
gcc -no-pie -fno-stack-protector -w \
    -o "$BASE/pwn02/vuln" "$BASE/pwn02/vuln.c"
make_flag "$BASE/pwn02" "FLAG{printf_f0rm4t_str1ng_l34k5_3v3ryth1ng}"

# PWN-03: 셸코드 (NX 비활성화)
echo "[*] PWN-03: Shellcode"
gcc -no-pie -fno-stack-protector -z execstack -w \
    -o "$BASE/pwn03/vuln" "$BASE/pwn03/vuln.c"
make_flag "$BASE/pwn03" "FLAG{sh3llc0d3_1nj3ct10n_nx_d1s4bl3d_pwn3d}"

# PWN-04: ret2libc
echo "[*] PWN-04: ret2libc"
gcc -no-pie -fno-stack-protector -w \
    -o "$BASE/pwn04/vuln" "$BASE/pwn04/vuln.c"
make_flag "$BASE/pwn04" "FLAG{r3t2l1bc_g0t_l34k_4nd_syst3m_sh3ll}"

# PWN-05: 카나리 우회
echo "[*] PWN-05: Canary Bypass"
gcc -no-pie -w \
    -o "$BASE/pwn05/vuln" "$BASE/pwn05/vuln.c"
make_flag "$BASE/pwn05" "FLAG{c4n4ry_l34k_v14_f0rm4t_str1ng_byp4ss}"

# PWN-06: ROP 체인
echo "[*] PWN-06: ROP Chain"
gcc -no-pie -fno-stack-protector -w \
    -o "$BASE/pwn06/vuln" "$BASE/pwn06/vuln.c"
make_flag "$BASE/pwn06" "FLAG{r0p_ch41n_g4dg3t_m4st3r_3xplo1t3d}"

# PWN-07: Heap UAF
echo "[*] PWN-07: Heap UAF"
gcc -no-pie -fno-stack-protector -w \
    -o "$BASE/pwn07/vuln" "$BASE/pwn07/vuln.c"
make_flag "$BASE/pwn07" "FLAG{h34p_u4f_tc4ch3_p01s0n1ng_g0t_sh3ll}"

# PWN-08: Off-by-One + PIE
echo "[*] PWN-08: Off-by-One"
gcc -pie -fpie -w \
    -o "$BASE/pwn08/vuln" "$BASE/pwn08/vuln.c"
make_flag "$BASE/pwn08" "FLAG{0ff_by_0n3_p13_byp4ss_full_r3lr0_pwn3d}"

echo ""
echo "=== 빌드 완료 ==="
ls -la "$BASE"/pwn*/vuln 2>/dev/null
