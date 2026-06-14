/* PWN-05: 카나리 우회 (포맷 스트링으로 카나리 누출)
 * Compile: gcc -no-pie -o vuln vuln.c   (카나리 ON, NX ON)
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

void win() {
    puts("[+] Stack protection bypassed!");
    system("/bin/sh");
}

void vuln() {
    char fmt_buf[64];
    char overflow_buf[64];

    /* 1단계: 포맷 스트링으로 카나리 누출 */
    puts("=== Secure Vault ===");
    puts("Enter format string (for logging): ");
    fgets(fmt_buf, sizeof(fmt_buf), stdin);
    fmt_buf[strcspn(fmt_buf, "\n")] = 0;
    printf(fmt_buf);    /* 취약점 1: 포맷 스트링 */
    putchar('\n');

    /* 2단계: 카나리 값을 알았다면 오버플로우로 덮어쓰기 */
    puts("Enter vault access code: ");
    read(STDIN_FILENO, overflow_buf, 256);  /* 취약점 2: 오버플로우 */
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    printf("[*] win() = %p\n", win);
    vuln();
    return 0;
}
