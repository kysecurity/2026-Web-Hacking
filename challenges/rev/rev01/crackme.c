/* REV-01: 바이너리 속 비밀 (strings 명령)
 * Compile: gcc -o crackme crackme.c -s
 */
#include <stdio.h>
#include <string.h>

/* 플래그는 바이너리에 평문으로 존재 — strings 명령으로 찾을 수 있음 */
static const char FLAG[] = "FLAG{str1ngs_1s_y0ur_fr13nd_f1nd_s3cr3ts}";
static const char FAKE1[] = "FLAG{this_is_not_the_flag_keep_looking}";
static const char FAKE2[] = "FLAG{nope_wrong_one_try_harder}";

int check_password(const char *input) {
    return strcmp(input, "openSesame2025!") == 0;
}

int main() {
    char buf[128];
    printf("=== Secret Vault ===\n");
    printf("Password: ");
    if (!fgets(buf, sizeof(buf), stdin)) return 1;
    buf[strcspn(buf, "\n")] = 0;

    if (check_password(buf)) {
        printf("Access granted: %s\n", FLAG);
    } else {
        printf("Wrong password.\n");
        /* 힌트: 리버싱 불필요, strings 명령 사용 */
    }
    return 0;
}
