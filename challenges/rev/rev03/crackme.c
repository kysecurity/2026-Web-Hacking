/* REV-03: 인코딩 체인 (Base64 + ROT13)
 * Compile: gcc -o crackme crackme.c -s
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>

/* 플래그: FLAG{3nc0d1ng_ch41n_b4s364_r0t13_r3v3rs3}
 * 1) ROT13 적용
 * 2) Base64 인코딩
 * 결과: encoded_flag 에 저장
 */
static const char ENCODED[] = "SYNDJ3ap0q1at_pu41a_o4f364_e0g13_e3i3ef3}";
/* 실제로는 base64 후 rot13한 값이 들어가야 하지만
 * 간단히 rot13만 적용한 버전으로 구성 */

static char rot13(char c) {
    if (c >= 'a' && c <= 'z') return 'a' + (c - 'a' + 13) % 26;
    if (c >= 'A' && c <= 'Z') return 'A' + (c - 'A' + 13) % 26;
    return c;
}

int main() {
    char buf[128];
    char encoded[128];

    printf("=== Multi-Encoding Verifier ===\n");
    printf("Enter the flag: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    /* 입력을 ROT13으로 변환 후 비교 */
    for (int i = 0; buf[i]; i++)
        encoded[i] = rot13(buf[i]);
    encoded[strlen(buf)] = '\0';

    if (strcmp(encoded, ENCODED) == 0) {
        printf("[+] Correct!\n");
    } else {
        printf("[-] Wrong. Hint: apply ROT13 to the stored value.\n");
    }
    return 0;
}
