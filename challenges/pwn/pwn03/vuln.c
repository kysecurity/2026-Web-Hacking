/* PWN-03: 셸코드 주입 (NX 비활성화)
 * Compile: gcc -no-pie -fno-stack-protector -z execstack -o vuln vuln.c
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>
#include <sys/mman.h>

void vuln() {
    /* 실행 가능한 힙 영역 할당 */
    char *shellcode_buf = mmap(NULL, 4096,
        PROT_READ | PROT_WRITE | PROT_EXEC,
        MAP_ANONYMOUS | MAP_PRIVATE, -1, 0);

    if (shellcode_buf == MAP_FAILED) {
        perror("mmap");
        exit(1);
    }

    puts("=== Remote Code Execution Playground ===");
    printf("[*] Buffer address: %p\n", shellcode_buf);
    puts("[*] Send your shellcode (max 256 bytes): ");

    int n = read(STDIN_FILENO, shellcode_buf, 256);
    printf("[*] Received %d bytes. Executing...\n", n);

    /* 취약점: 사용자 입력을 그대로 실행 */
    ((void (*)())shellcode_buf)();
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    vuln();
    return 0;
}
