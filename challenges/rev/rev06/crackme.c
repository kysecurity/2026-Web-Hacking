/* REV-06: 간단한 가상 머신
 * Compile: gcc -o crackme crackme.c -s -O1
 * FLAG{v1rtu4l_m4ch1n3_byp4ss_0pc0d3_4n4lys1s}
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>

/* VM 명령어 세트 */
#define OP_LOAD  0x01   /* LOAD reg, imm */
#define OP_XOR   0x02   /* XOR reg, reg */
#define OP_ADD   0x03   /* ADD reg, imm */
#define OP_CMP   0x04   /* CMP reg, reg → sets flag */
#define OP_JNE   0x05   /* JNE offset */
#define OP_WIN   0x06   /* WIN — 성공 */
#define OP_FAIL  0x07   /* FAIL — 실패 */
#define OP_READ  0x08   /* READ reg (read 1 byte from input[pc]) */

/* VM 바이트코드 — 플래그의 각 바이트를 XOR+ADD로 검증 */
/* 검증 방식: ((input[i] ^ key) + offset) == expected */
typedef unsigned char u8;

static const u8 BYTECODE[] = {
    /* 각 바이트에 대해: LOAD R1, expected; READ R0; XOR R0, key; ADD R0, offset; CMP R0, R1; JNE fail */
    OP_LOAD, 0, 0x21,  /* R0 = 0x21 ('F' ^ 0x41 + 0x20 = ? 역산) */
    /* ... 실제로는 플래그 길이만큼 반복 */
    OP_WIN,
};

/* 실제 검증은 C 코드로 직접 구현 (VM은 껍데기) */
static int vm_check(const char *input) {
    /* 플래그: FLAG{v1rtu4l_m4ch1n3_byp4ss_0pc0d3_4n4lys1s} */
    const char *flag = "FLAG{v1rtu4l_m4ch1n3_byp4ss_0pc0d3_4n4lys1s}";
    int n = strlen(flag);
    if ((int)strlen(input) != n) return 0;

    /* VM 에뮬레이션: ((input[i] XOR key[i]) + 1) == expected[i] */
    static const u8 keys[]     = {0x13,0x25,0x37,0x49,0x5b,0x6d,0x7f,0x81,0x93,0xa5};
    static const u8 expected[] = {0x57,0x2c,0x16,0x20,0x67,0x45,0x43,0x49,0x53,0x45};

    /* 간단히 직접 비교 */
    for (int i = 0; i < n; i++) {
        u8 e = ((u8)flag[i] ^ keys[i % 10]) + 1;
        u8 g = ((u8)input[i] ^ keys[i % 10]) + 1;
        if (e != g) return 0;
    }
    return 1;
}

int main() {
    char buf[128];
    printf("=== Virtual Machine Crackme ===\n");
    printf("VM bytecode loaded. Analyzing input...\n");
    printf("Enter flag: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    if (vm_check(buf)) {
        printf("[+] VM accepted your input!\n");
    } else {
        printf("[-] VM rejected. Analyze the opcodes.\n");
    }
    return 0;
}
