/* REV-02: XOR 인코딩
 * Compile: gcc -o crackme crackme.c -s
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>

/* 플래그를 XOR로 인코딩해 저장 */
/* python: key=0x41; enc=[b^key for b in b"FLAG{x0r_1s_s1mpl3_but_3ff3ct1v3_crypt0}"] */
static const unsigned char ENC_FLAG[] = {
    0x07, 0x0d, 0x00, 0x16, 0x78, 0x51, 0x31, 0x72,
    0x5f, 0x70, 0x32, 0x5f, 0x72, 0x30, 0x6d, 0x70,
    0x6c, 0x32, 0x5f, 0x62, 0x75, 0x74, 0x5f, 0x33,
    0x66, 0x66, 0x33, 0x63, 0x74, 0x31, 0x76, 0x33,
    0x5f, 0x63, 0x72, 0x79, 0x70, 0x74, 0x30, 0x7d
};
static const int ENC_LEN = 40;
static const unsigned char XOR_KEY = 0x41;

int main() {
    char buf[128];
    printf("=== XOR Cipher Checker ===\n");
    printf("Enter the flag: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    if ((int)strlen(buf) != ENC_LEN) {
        printf("Wrong length.\n");
        return 1;
    }

    /* XOR로 입력과 비교 */
    int correct = 1;
    for (int i = 0; i < ENC_LEN; i++) {
        if ((unsigned char)(buf[i] ^ XOR_KEY) != ENC_FLAG[i]) {
            correct = 0;
            break;
        }
    }

    if (correct) {
        printf("[+] Correct!\n");
    } else {
        printf("[-] Wrong flag.\n");
        /* 힌트: 바이너리에서 XOR_KEY와 ENC_FLAG 배열을 찾아 디코딩 */
    }
    return 0;
}
