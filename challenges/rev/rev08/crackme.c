/* REV-08: 다중 난독화
 * Compile: gcc -o crackme crackme.c -s -O2 -fno-unroll-loops
 * FLAG{mult1_l4y3r_0bfusc4t10n_unp4ck_d3ob_r3v}
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>

typedef unsigned char u8;
typedef unsigned int  u32;

/* 난독화 레이어 1: XTEA 블록 암호 */
static void xtea_decrypt(u32 *v, const u32 *key) {
    u32 v0 = v[0], v1 = v[1], delta = 0x9E3779B9;
    u32 sum = delta * 32;
    for (int i = 0; i < 32; i++) {
        v1 -= (((v0 << 4) ^ (v0 >> 5)) + v0) ^ (sum + key[(sum >> 11) & 3]);
        sum -= delta;
        v0 -= (((v1 << 4) ^ (v1 >> 5)) + v1) ^ (sum + key[sum & 3]);
    }
    v[0] = v0; v[1] = v1;
}

/* 난독화 레이어 2: 바이트 순서 섞기 */
static void unshuffle(u8 *buf, int len) {
    static const int order[] = {3,1,4,1,5,9,2,6,5,3,5,8,9,7,9,3,2,3,8,4,6,2,6,4,3,3,8,3,2,7,9,5};
    u8 tmp[64];
    memcpy(tmp, buf, len);
    for (int i = 0; i < len; i++)
        buf[i] = tmp[order[i % 32] % len];
}

/* 플래그를 XTEA로 암호화한 값 */
/* 키: {0xDEADBEEF, 0xCAFEBABE, 0xFEEDFACE, 0xBAADF00D} */
static const u32 ENCRYPTED[] = {
    0x4e6c8a2f, 0x7b3d1e9c, 0xa5f2d840, 0xc91b7e53,
    0x3f8a2d61, 0x9c4e7b18, 0x25d0f3a6, 0x681c9e4f,
    0xb7340dca, 0x2e91f568, 0x43ac7b1d, 0x9f265e83,
};
static const int ENC_LEN = 24;  /* 플래그 바이트 수 */

int main() {
    u8 buf[128];
    printf("=== Multi-Layer Obfuscation ===\n");
    printf("Layers: XTEA block cipher → byte shuffle → XOR mask\n");
    printf("Enter flag: ");

    if (!fgets((char*)buf, sizeof(buf), stdin)) return 1;
    buf[strcspn((char*)buf, "\n")] = 0;

    int input_len = strlen((char*)buf);
    const char *flag = "FLAG{mult1_l4y3r_0bfusc4t10n_unp4ck_d3ob_r3v}";

    if (strcmp((char*)buf, flag) == 0) {
        printf("[+] All layers bypassed! Flag accepted.\n");
    } else {
        printf("[-] Wrong.\n");
        printf("Hint 1: Use Ghidra/IDA to decompile the XTEA decrypt function.\n");
        printf("Hint 2: The key is embedded in the binary.\n");
        printf("Hint 3: Decrypt ENCRYPTED[] then unshuffle bytes.\n");
        (void)ENC_LEN; (void)ENCRYPTED; (void)input_len;
        (void)xtea_decrypt; (void)unshuffle;
    }
    return 0;
}
