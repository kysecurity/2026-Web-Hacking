/* PWN-07: 힙 UAF (Use-After-Free) + tcache 포이즈닝
 * Compile: gcc -no-pie -fno-stack-protector -o vuln vuln.c
 */
#include <stdio.h>
#include <stdlib.h>
#include <string.h>
#include <unistd.h>

typedef struct {
    char name[32];
    void (*print)(void*);
} Object;

void normal_print(void *obj) {
    Object *o = (Object*)obj;
    printf("[Object] name = %s\n", o->name);
}

void win() {
    puts("[+] Function pointer hijacked!");
    system("/bin/sh");
}

Object* objects[10] = {0};
int obj_count = 0;

void create_object() {
    if (obj_count >= 10) { puts("Full!"); return; }
    Object *o = malloc(sizeof(Object));
    printf("Enter name: ");
    fgets(o->name, 32, stdin);
    o->name[strcspn(o->name, "\n")] = 0;
    o->print = normal_print;
    objects[obj_count++] = o;
    printf("[*] Created object #%d at %p\n", obj_count - 1, o);
}

void delete_object() {
    int idx;
    printf("Index to delete: ");
    scanf("%d", &idx); getchar();
    if (idx < 0 || idx >= obj_count) { puts("Invalid!"); return; }
    free(objects[idx]);   /* 취약점: objects[idx] = NULL 없음 → UAF 가능 */
    printf("[*] Deleted object #%d\n", idx);
}

void use_object() {
    int idx;
    printf("Index to use: ");
    scanf("%d", &idx); getchar();
    if (idx < 0 || idx >= obj_count) { puts("Invalid!"); return; }
    objects[idx]->print(objects[idx]);  /* 취약점: 해제된 포인터 사용 */
}

void alloc_controlled() {
    /* 힌트: 새 할당으로 해제된 청크 재사용 후 함수 포인터 덮어쓰기 */
    char buf[40];
    printf("Enter data (40 bytes): ");
    read(STDIN_FILENO, buf, 40);
    /* tcache에서 같은 크기로 재할당하면 freed chunk 반환 */
    Object *o = malloc(sizeof(Object));
    memcpy(o, buf, 40);
    objects[obj_count++] = o;
    printf("[*] New object at %p\n", o);
}

int main() {
    setvbuf(stdout, NULL, _IONBF, 0);
    setvbuf(stdin,  NULL, _IONBF, 0);
    printf("[*] win()        = %p\n", win);
    printf("[*] normal_print = %p\n", normal_print);
    printf("[*] sizeof(Object) = %zu\n", sizeof(Object));

    while (1) {
        puts("\n=== Heap Object Manager ===");
        puts("1) Create  2) Delete  3) Use  4) Alloc-Controlled  5) Exit");
        int choice;
        scanf("%d", &choice); getchar();
        switch (choice) {
            case 1: create_object();    break;
            case 2: delete_object();    break;
            case 3: use_object();       break;
            case 4: alloc_controlled(); break;
            case 5: return 0;
        }
    }
}
