/* REV-04: 시리얼 키 검증
 * Compile: gcc -o crackme crackme.c -s -O2
 * FLAG{cr4ckm3_s3r14l_k3y_r3v3rs3_3ng1n33r}
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>

/* 시리얼 키 형식: XXXX-XXXX-XXXX-XXXX
 * 검증 알고리즘을 역산하면 플래그를 얻을 수 있음 */

static int char_to_val(char c) {
    if (c >= '0' && c <= '9') return c - '0';
    if (c >= 'A' && c <= 'F') return c - 'A' + 10;
    return -1;
}

static int verify_serial(const char *serial) {
    if (strlen(serial) != 19) return 0;
    if (serial[4] != '-' || serial[9] != '-' || serial[14] != '-') return 0;

    /* 각 그룹의 합이 특정 값이어야 함 */
    int groups[4][4];
    int offsets[] = {0, 5, 10, 15};
    int targets[] = {30, 42, 36, 28};

    for (int g = 0; g < 4; g++) {
        int sum = 0;
        for (int i = 0; i < 4; i++) {
            int v = char_to_val(serial[offsets[g] + i]);
            if (v < 0) return 0;
            groups[g][i] = v;
            sum += v;
        }
        if (sum != targets[g]) return 0;
    }

    /* 추가 XOR 검증 */
    int xor_check = 0;
    for (int g = 0; g < 4; g++)
        for (int i = 0; i < 4; i++)
            xor_check ^= groups[g][i];

    return xor_check == 0x0F;
}

int main() {
    char serial[32];
    printf("=== Software License Checker ===\n");
    printf("Enter serial key (XXXX-XXXX-XXXX-XXXX): ");
    if (!fgets(serial, sizeof(serial), stdin)) return 1;
    serial[strcspn(serial, "\n")] = 0;

    if (verify_serial(serial)) {
        printf("[+] Valid license! FLAG{cr4ckm3_s3r14l_k3y_r3v3rs3_3ng1n33r}\n");
    } else {
        printf("[-] Invalid serial.\n");
    }
    return 0;
}
