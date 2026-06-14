/* PWN-08: Off-by-One + PIE 우회
 * Compile: gcc -o vuln vuln.c -pie -fpie   (모든 보호 기능 활성화)
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

#define BUF_SIZE 64

void win() {
    puts("[+] Off-by-one exploited, full protections bypassed!");
    system("/bin/sh");
}

typedef struct {
    char data[BUF_SIZE];
    int  authenticated;
    void (*callback)(void);
} Session;

void default_callback() {
    puts("[-] Session expired.");
}

void process_session(Session *sess) {
    printf("=== Secure Session Handler ===\n");
    printf("Enter session token (max %d chars): ", BUF_SIZE);

    /* 취약점: fgets로 BUF_SIZE+1 바이트 읽음 → off-by-one */
    fgets(sess->data, BUF_SIZE + 1, stdin);

    /* data[64]의 \n 제거 시 authenticated[0] 덮어씀 */
    int len = strlen(sess->data);
    if (len > 0 && sess->data[len - 1] == '\n')
        sess->data[len - 1] = '\0';

    printf("Token: %s\n", sess->data);
    if (sess->authenticated) {
        puts("[+] Authenticated!");
        sess->callback();
    } else {
        puts("[-] Not authenticated.");
    }
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);

    Session *sess = calloc(1, sizeof(Session));
    sess->authenticated = 0;
    sess->callback = default_callback;

    printf("[*] win()    = %p\n", win);
    printf("[*] PIE base can be calculated from the above address.\n");

    process_session(sess);
    free(sess);
    return 0;
}
