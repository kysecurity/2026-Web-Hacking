/* REV-05: 안티디버깅 우회 (ptrace 감지)
 * Compile: gcc -o crackme crackme.c -s
 * FLAG{4nt1_d3bug_ptr4c3_ld_pr3l04d_byp4ss}
 */
#include <stdio.h>
#include <string.h>
#include <stdlib.h>
#include <sys/ptrace.h>
#include <unistd.h>
#include <time.h>

/* 안티디버그 기법 1: ptrace 자기 자신 */
static int is_debugged_ptrace() {
    return ptrace(PTRACE_TRACEME, 0, 0, 0) == -1;
}

/* 안티디버그 기법 2: 타이밍 (디버거 느려짐) */
static int is_debugged_timing() {
    struct timespec t1, t2;
    clock_gettime(CLOCK_MONOTONIC, &t1);
    /* 짧은 루프 */
    volatile int sum = 0;
    for (int i = 0; i < 100000; i++) sum += i;
    clock_gettime(CLOCK_MONOTONIC, &t2);
    long diff_ns = (t2.tv_sec - t1.tv_sec) * 1000000000L + (t2.tv_nsec - t1.tv_nsec);
    return diff_ns > 500000000L; /* 500ms 초과 = 디버깅 중 */
}

/* 실제 플래그 체크 */
static int check_flag(const char *input) {
    const char correct[] = "FLAG{4nt1_d3bug_ptr4c3_ld_pr3l04d_byp4ss}";
    return strcmp(input, correct) == 0;
}

int main() {
    /* 안티디버그 체크 */
    if (is_debugged_ptrace()) {
        printf("[-] Debugger detected (ptrace)! Exiting.\n");
        exit(1);
    }
    if (is_debugged_timing()) {
        printf("[-] Suspicious timing! Exiting.\n");
        exit(1);
    }

    char buf[128];
    printf("=== Anti-Debug Protected Binary ===\n");
    printf("Enter flag: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    if (check_flag(buf)) {
        printf("[+] Correct!\n");
    } else {
        printf("[-] Wrong.\n");
        printf("Hint: LD_PRELOAD or ptrace bypass needed.\n");
    }
    return 0;
}
