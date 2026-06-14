/* PWN-02: 포맷 스트링 공격
 * Compile: gcc -no-pie -fno-stack-protector -o vuln vuln.c
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

int admin_flag = 0;

void check_access() {
    if (admin_flag != 0) {
        puts("[+] Admin access granted!");
        system("/bin/sh");
    } else {
        printf("[-] Access denied. admin_flag = %d\n", admin_flag);
    }
}

void vuln() {
    char buf[256];
    puts("=== Debug Logger v1.0 ===");
    puts("Enter log message: ");
    fgets(buf, sizeof(buf), stdin);
    buf[strcspn(buf, "\n")] = 0;
    printf(buf);        /* 취약점: printf(buf) — 포맷 스트링 미지정 */
    putchar('\n');
    check_access();
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    printf("[*] admin_flag is at: %p\n", &admin_flag);
    vuln();
    return 0;
}
