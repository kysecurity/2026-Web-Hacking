/* PWN-01: 스택 버퍼 오버플로우 (gets)
 * Compile: gcc -m32 -no-pie -fno-stack-protector -o vuln vuln.c
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

void win() {
    puts("[*] You reached win()!");
    system("/bin/sh");
}

void vuln() {
    char buf[64];
    puts("=== KY-BANK Login System ===");
    puts("Enter username: ");
    gets(buf);      /* 취약점: gets() — 길이 검사 없음 */
    printf("Welcome, %s!\n", buf);
    puts("Access denied.");
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    vuln();
    return 0;
}
