/* PWN-06: ROP 체인
 * Compile: gcc -no-pie -fno-stack-protector -o vuln vuln.c
 * NX is ON — shellcode won't work, use ROP gadgets
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

/* 가젯 힌트를 위한 더미 함수들 */
void gadget_hint() {
    __asm__(
        "pop %rdi; ret;"    /* 가젯 1: pop rdi */
        "pop %rsi; ret;"    /* 가젯 2: pop rsi */
        "pop %rdx; ret;"    /* 가젯 3: pop rdx */
        "syscall;"          /* 가젯 4: syscall */
    );
}

/* /bin/sh 문자열이 바이너리에 존재 */
const char binsh[] = "/bin/sh";

void vuln() {
    char buf[64];
    puts("=== ROP Puzzle Terminal ===");
    puts("Enter your ROP chain: ");
    read(STDIN_FILENO, buf, 512);   /* 취약점: 큰 오버플로우 */
    puts("Processing...");
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    printf("[*] system  = %p\n", (void*)system);
    printf("[*] /bin/sh = %p\n", binsh);
    printf("[*] gadgets = %p\n", gadget_hint);
    vuln();
    return 0;
}
