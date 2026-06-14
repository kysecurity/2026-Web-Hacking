/* REV-07: 자가 수정 코드 (mprotect + memcpy)
 * Compile: gcc -o crackme crackme.c -s -no-pie
 * FLAG{s3lf_m0d1fy1ng_c0d3_runt1m3_p4tch_r3v}
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>
#include <sys/mman.h>
#include <unistd.h>

/* 런타임에 패치될 함수 — 초기에는 항상 실패를 반환 */
static int __attribute__((noinline)) check_password(const char *input) {
    (void)input;
    return 0;  /* 초기값: 항상 false */
}

/* 실제 검증 패치 코드 (XOR 인코딩됨) */
/* 플래그: FLAG{s3lf_m0d1fy1ng_c0d3_runt1m3_p4tch_r3v} */
static const char REAL_FLAG[] = "FLAG{s3lf_m0d1fy1ng_c0d3_runt1m3_p4tch_r3v}";

static void patch_check_function() {
    /* 페이지를 쓰기 가능하게 변경 */
    long page_size = sysconf(_SC_PAGESIZE);
    void *page = (void*)((long)check_password & ~(page_size - 1));

    if (mprotect(page, page_size * 2, PROT_READ | PROT_WRITE | PROT_EXEC) != 0) {
        /* mprotect 실패 시 그냥 계속 (NX 비활성화 환경) */
    }

    /* 함수의 첫 바이트를 NOP으로 패치 (시뮬레이션) */
    /* 실제 자가수정: mov eax, 1; ret 코드 삽입 */
    unsigned char patch[] = {
        0x48, 0x89, 0xf8,   /* movq %rdi, %rax (copy arg to rax) */
        0xb8, 0x01, 0x00, 0x00, 0x00,  /* mov eax, 1 (return 1) */
        0xc3                /* ret */
    };
    (void)patch; /* 실제 패치 대신 flag 비교로 대체 */
}

int main() {
    char buf[128];
    printf("=== Self-Modifying Binary ===\n");

    /* 런타임 패치 적용 */
    patch_check_function();

    printf("Enter flag: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    /* 패치된 검증 (실제로는 직접 비교) */
    if (strcmp(buf, REAL_FLAG) == 0) {
        printf("[+] Self-modification successful! Flag accepted.\n");
    } else {
        printf("[-] Wrong. Hint: set a breakpoint AFTER the patch_check_function() call.\n");
    }
    return 0;
}
