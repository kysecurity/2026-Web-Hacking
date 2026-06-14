/* PWN-04: ret2libc (PIE 없음, ASLR 비활성화 가정)
 * Compile: gcc -no-pie -fno-stack-protector -o vuln vuln.c
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

void setup() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
}

void leak_libc() {
    /* libc 주소 누출 (puts의 GOT 주소 출력) */
    printf("[*] puts@plt  = %p\n", (void*)puts);
    printf("[*] system@plt= %p\n", (void*)system);
    /* 힌트: /bin/sh 문자열도 libc에 있음 */
}

void vuln() {
    char buf[64];
    puts("=== Library Management System ===");
    puts("Enter book title: ");
    read(STDIN_FILENO, buf, 256);   /* 취약점: 오버플로우 가능 */
    printf("Book added: %s\n", buf);
}

int main() {
    setup();
    leak_libc();
    puts("------------------------------");
    vuln();
    return 0;
}
