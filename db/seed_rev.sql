SET client_encoding = 'UTF8';

INSERT INTO challenges (title, description, category, points, flag, is_visible, author_id, min_points, decay_per_minute) VALUES

(
  '[REV-01] 바이너리 속 비밀',
  E'## 난이도: Easy\n\n아무 기능도 없어 보이는 단순한 바이너리입니다.\n실행하면 "Wrong!" 만 출력됩니다.\n하지만 바이너리 안 어딘가에 답이 숨어 있습니다.\n\n### 문제 파일\n`rev01` (ELF 64-bit)\n\n### 설명\n프로그램은 실행 시 인자를 받아 정답과 비교합니다.\n```\n$ ./rev01 hello\nWrong!\n$ ./rev01 ???\nCorrect! FLAG{...}\n```\n플래그가 바이너리에 평문으로 저장되어 있습니다.\n\n### 핵심 도구\n- `strings ./rev01` — 바이너리 내 문자열 전체 출력\n- `grep -i flag` — FLAG 패턴 필터링\n\n### 풀이 방향\n1. `strings rev01 | grep FLAG` 를 실행하세요.\n2. 또는 `xxd rev01 | grep -A2 FLAG` 로 헥스 덤프에서 찾으세요.\n3. 찾은 문자열이 그대로 플래그입니다.\n\n**팁**: `strings` 로 안 찾아지면 `binwalk` 나 `hexdump -C` 도 시도해보세요.',
  'rev', 100,
  'FLAG{str1ngs_1s_y0ur_fr13nd_f1nd_s3cr3ts}',
  true, 137, 0, 0
),

(
  '[REV-02] XOR의 마법',
  E'## 난이도: Easy\n\n플래그를 XOR로 암호화한 뒤 바이너리에 저장해두었습니다.\n복호화 로직은 단순합니다. 키를 찾아 되돌려보세요.\n\n### 문제 파일\n`rev02` (ELF 64-bit)\n\n### 설명\n바이너리를 디컴파일하면 다음과 같은 로직이 보입니다.\n```c\nunsigned char enc[] = {0x27, 0x15, 0x0c, 0x17, 0x7b, 0x45, 0x30, ...};\nunsigned char key = 0x42;  // 힌트: 단일 바이트 키\nfor (int i = 0; i < len; i++)\n    printf("%c", enc[i] ^ key);\n```\n\n### 핵심 도구\n- `Ghidra` 또는 `IDA Free` — 디컴파일로 XOR 로직 파악\n- `gdb` — 런타임에 복호화된 값 확인\n- Python 한 줄로 직접 XOR 가능\n\n### 풀이 방향\n1. `Ghidra`로 바이너리를 열어 main 함수를 분석하세요.\n2. 암호화된 바이트 배열과 XOR 키(0x42)를 추출하세요.\n3. Python으로 복호화:\n```python\nenc = [0x27, 0x15, 0x0c, 0x17, ...]  # 바이너리에서 추출\nkey = 0x42\nprint(bytes([b ^ key for b in enc]).decode())\n```\n\n**힌트**: XOR은 같은 키로 두 번 적용하면 원래 값이 됩니다.',
  'rev', 150,
  'FLAG{x0r_1s_s1mpl3_but_3ff3ct1v3_crypt0}',
  true, 137, 0, 0
),

(
  '[REV-03] 인코딩 체인',
  E'## 난이도: Easy\n\n플래그가 여러 단계의 인코딩을 거쳐 저장되어 있습니다.\n한 겹씩 벗겨내면 플래그가 나타납니다.\n\n### 문제 파일\n`rev03.py` (Python 스크립트, 소스 제공)\n\n### 소스 코드\n```python\nimport base64\nflag = "FLAG{...}"  # 원본 플래그\n\n# 1단계: 문자열 뒤집기\nstep1 = flag[::-1]\n# 2단계: Base64 인코딩\nstep2 = base64.b64encode(step1.encode()).decode()\n# 3단계: ROT13\nimport codecs\nstep3 = codecs.encode(step2, ''rot_13'')\n\nprint("암호화된 플래그:", step3)\n# 출력: nYWRkM2VjNDFfNDNkX2IzNDFfM2NuM2ZfMzFn\n```\n\n### 풀이 방향\n역순으로 디코딩하면 됩니다.\n```python\nimport base64, codecs\nencoded = "nYWRkM2VjNDFfNDNkX2IzNDFfM2NuM2ZfMzFn"\nstep1 = codecs.decode(encoded, ''rot_13'')   # ROT13 역변환\nstep2 = base64.b64decode(step1).decode()    # Base64 디코딩\nstep3 = step2[::-1]                         # 뒤집기 역변환\nprint(step3)  # FLAG{...}\n```\n\n**팁**: 인코딩과 암호화는 다릅니다. 인코딩은 키 없이 되돌릴 수 있습니다.',
  'rev', 200,
  'FLAG{3nc0d1ng_ch41n_b4s364_r0t13_r3v3rs3}',
  true, 137, 0, 0
),

(
  '[REV-04] 크랙미',
  E'## 난이도: Medium\n\n시리얼 키를 입력받아 검증하는 크랙미 프로그램입니다.\n소스 코드 없이 바이너리만 제공됩니다. 올바른 시리얼 키를 찾으세요.\n\n### 문제 파일\n`crackme` (ELF 64-bit, stripped)\n\n### 실행 예시\n```\n$ ./crackme\n시리얼 키를 입력하세요: XXXX-XXXX-XXXX\nInvalid key!\n\n$ ./crackme\n시리얼 키를 입력하세요: ????\nValid! Your flag: FLAG{...}\n```\n\n### 검증 로직 (디컴파일 결과)\n```c\nint check(char *key) {\n    // 길이 체크: 정확히 14자 (XXXX-XXXX-XXXX)\n    if (strlen(key) != 14) return 0;\n    // 5번째, 10번째 문자는 ''-''\n    if (key[4] != ''-'' || key[9] != ''-'') return 0;\n    // 첫 파트: 각 자리 ASCII 합 = 0x15C\n    int sum = key[0]+key[1]+key[2]+key[3];\n    if (sum != 0x15C) return 0;\n    // 두 번째 파트: "B4D4" 와 strcmp\n    if (strncmp(key+5, "B4D4", 4) != 0) return 0;\n    // 세 번째 파트: key[10]^key[11] = 0x06, key[12]+key[13] = 0x97\n    if ((key[10]^key[11]) != 0x06) return 0;\n    if ((key[12]+key[13]) != 0x97) return 0;\n    return 1;\n}\n```\n\n### 풀이 방향\n1. `Ghidra`로 분석해 검증 조건을 모두 파악하세요.\n2. 조건을 역산해 유효한 시리얼 키를 구성하세요.\n3. `gdb`에서 분기점에 브레이크포인트를 걸어 조건을 하나씩 통과시키는 방법도 유효합니다.',
  'rev', 300,
  'FLAG{cr4ckm3_s3r14l_k3y_r3v3rs3_3ng1n33r}',
  true, 137, 0, 0
),

(
  '[PWN-05] 안티디버깅 우회',
  E'## 난이도: Medium\n\n바이너리가 디버거를 감지하면 가짜 플래그를 출력합니다.\n진짜 플래그를 얻으려면 안티디버깅을 우회해야 합니다.\n\n### 문제 파일\n`antidebug` (ELF 64-bit)\n\n### 사용된 안티디버깅 기법\n1. `ptrace(PTRACE_TRACEME, 0, 0, 0)` — 이미 추적 중이면 -1 반환\n2. `/proc/self/status` 에서 `TracerPid` 확인\n3. 타이밍 체크 (`rdtsc` 명령어로 실행 시간 측정)\n\n### 풀이 방법 A: ptrace 패치\n```python\n# pwntools로 ptrace 호출을 NOP으로 패치\nfrom pwn import *\ne = ELF(''./antidebug'')\n# ptrace syscall (0x65) 위치를 찾아 xor eax, eax 로 교체\n```\n\n### 풀이 방법 B: LD_PRELOAD 훅\n```c\n// hook.c\nlong ptrace(int req, ...) { return 0; }  // 항상 성공 반환\n```\n```bash\ngcc -shared -fPIC hook.c -o hook.so\nLD_PRELOAD=./hook.so ./antidebug\n```\n\n### 풀이 방법 C: strace / ltrace\n```bash\nstrace -e trace=ptrace ./antidebug  # ptrace 호출 추적\nltrace ./antidebug  # 라이브러리 호출 추적\n```\n\n**팁**: `Ghidra`로 안티디버깅 체크 함수를 먼저 파악한 뒤 패치하는 것이 가장 확실합니다.',
  'rev', 400,
  'FLAG{4nt1_d3bug_ptr4c3_ld_pr3l04d_byp4ss}',
  true, 137, 0, 0
),

(
  '[REV-06] 가상 머신 탈출',
  E'## 난이도: Hard\n\n바이너리 내부에 커스텀 가상 머신(VM)이 구현되어 있습니다.\nVM 바이트코드를 분석하고 인터프리터 로직을 역분석하여 플래그를 추출하세요.\n\n### 문제 파일\n`vm_chall` (ELF 64-bit)\n\n### VM 구조\n```\n명령어 셋 (1바이트 opcode):\n  0x01  PUSH imm8     — 스택에 즉시값 push\n  0x02  POP reg       — 스택에서 레지스터로 pop\n  0x03  ADD r0, r1    — r0 = r0 + r1\n  0x04  XOR r0, r1    — r0 = r0 ^ r1\n  0x05  CMP r0, imm8  — r0와 즉시값 비교 후 플래그 설정\n  0x06  JNE offset    — 같지 않으면 점프\n  0x07  PRINT r0      — r0의 ASCII 문자 출력\n  0xFF  HALT          — 종료\n```\n\n### 분석 접근법\n1. `Ghidra`로 VM 인터프리터 `dispatch()` 함수를 분석하세요.\n2. 바이너리에 내장된 바이트코드 배열을 추출하세요.\n3. 직접 Python 인터프리터를 짜서 VM 바이트코드를 실행해보세요.\n4. 입력 검증 로직의 분기를 역추적해 올바른 입력을 도출하세요.\n\n### 팁\n```python\n# VM 에뮬레이터 스켈레톤\nbytecode = [0x01, 0x46, 0x02, 0x00, 0x01, 0x07, ...]  # 추출한 바이트코드\nstack, regs, pc = [], [0]*8, 0\nwhile pc < len(bytecode):\n    op = bytecode[pc]; pc += 1\n    if op == 0x01:  # PUSH\n        stack.append(bytecode[pc]); pc += 1\n    elif op == 0x07:  # PRINT\n        print(chr(regs[0]), end='''')\n    # ... 나머지 opcode 구현\n```',
  'rev', 700,
  'FLAG{v1rtu4l_m4ch1n3_byp4ss_0pc0d3_4n4lys1s}',
  true, 137, 0, 0
),

(
  '[REV-07] 자가 수정 코드',
  E'## 난이도: Hard\n\n실행 중에 자기 자신의 코드를 수정하는 바이너리입니다.\n정적 분석으로는 진짜 로직이 보이지 않습니다.\n런타임에 무슨 일이 일어나는지 추적해야 합니다.\n\n### 문제 파일\n`selfmod` (ELF 64-bit)\n\n### 동작 방식\n```\n[프로그램 시작]\n  ↓\n[.text 섹션 일부를 mprotect로 쓰기 가능으로 설정]\n  ↓\n[XOR 키로 암호화된 코드를 런타임에 복호화]\n  ↓\n[복호화된 코드가 실제 검증 로직 실행]\n  ↓\n[.text 섹션을 다시 읽기 전용으로 복구]\n```\n\n### 분석 방법\n**방법 A: GDB 동적 분석**\n```gdb\n(gdb) break *0x401200    # mprotect 호출 이후 주소에 BP\n(gdb) run\n(gdb) x/20i 0x401300     # 복호화된 코드 확인\n(gdb) dump binary memory dump.bin 0x401300 0x401400\n```\n\n**방법 B: /proc/PID/mem 덤프**\n```python\nimport subprocess, os\npid = subprocess.Popen([''./selfmod'']).pid\nwith open(f''/proc/{pid}/mem'', ''rb'') as f:\n    f.seek(0x401300)\n    code = f.read(0x100)\n```\n\n**방법 C: strace로 mprotect 호출 확인**\n```bash\nstrace -e trace=mprotect,mmap ./selfmod\n```\n\n### 풀이 방향\n1. 정적 분석으로 암호화된 코드 블록의 위치와 복호화 키를 파악하세요.\n2. 수동으로 복호화하거나 GDB에서 BP를 걸어 복호화 직후 코드를 덤프하세요.\n3. 복호화된 검증 로직을 분석해 올바른 입력을 도출하세요.',
  'rev', 800,
  'FLAG{s3lf_m0d1fy1ng_c0d3_runt1m3_p4tch_r3v}',
  true, 137, 0, 0
),

(
  '[REV-08] 난독화의 끝',
  E'## 난이도: Insane\n\n상용 패커(UPX 변형)로 패킹되어 있고, 언패킹 후에도\n고도로 난독화된 코드가 기다리고 있습니다.\n여러 레이어의 보호를 모두 제거하고 플래그를 추출하세요.\n\n### 문제 파일\n`obfuscated` (ELF 64-bit, UPX-modified, stripped)\n\n### 보호 레이어 구조\n```\n레이어 1: UPX 변형 패킹 (시그니처 변조됨)\n  ↓ 언패킹\n레이어 2: 불투명 술어(Opaque Predicate) — 죽은 코드로 분석 방해\n  ↓ 정리\n레이어 3: 제어 흐름 평탄화(CFF) — switch-dispatcher 패턴\n  ↓ 복원\n레이어 4: 문자열 암호화 — 커스텀 RC4 변형\n  ↓ 복호화\n레이어 5: 실제 플래그 검증 로직\n```\n\n### 레이어별 우회\n**레이어 1: 언패킹**\n```bash\n# UPX 시그니처가 변조된 경우 수동 패치\nhexedit obfuscated  # "UPX!" → "UPX!" 패치 후\nupx -d obfuscated -o unpacked\n# 안되면 gdb로 언패킹 완료 직후 메모리 덤프\n```\n\n**레이어 3: CFF 복원**\n- dispatcher 변수의 상태 전이를 추적\n- angr 또는 miasm으로 자동 복원 시도\n```python\nimport angr\nproj = angr.Project(''./unpacked'', auto_load_libs=False)\ncfg = proj.analyses.CFGFast()\n```\n\n**레이어 4: RC4 복호화**\n```python\ndef rc4(key, data):\n    S = list(range(256))\n    j = 0\n    for i in range(256):\n        j = (j + S[i] + key[i % len(key)]) % 256\n        S[i], S[j] = S[j], S[i]\n    i = j = 0\n    return bytes([data[k] ^ S[(S[i:=i+1%256] + S[j:=j+S[i]%256]) % 256]\n                  for k in range(len(data))])\n```\n\n**최종 플래그 검증 방법**\n- `angr`로 심볼릭 실행 → 올바른 입력 자동 탐색\n- `z3`로 제약 조건 SMT 풀기',
  'rev', 1000,
  'FLAG{mult1_l4y3r_0bfusc4t10n_unp4ck_d3ob_r3v}',
  true, 137, 0, 0
);
