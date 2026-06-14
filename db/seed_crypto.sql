SET client_encoding = 'UTF8';

INSERT INTO challenges (title, description, category, points, flag, is_visible, author_id, min_points, decay_per_minute) VALUES

(
  '[CRYPTO-01] 시저의 유산',
  E'## 난이도: Easy\n\n고대 로마의 암호화 기법으로 메시지를 숨겼습니다.\n각 문자를 일정 칸 수만큼 밀어서 암호화합니다.\n\n### 암호문\n```\nSYBVF{p3f4e_p1cu3e_e0g13_0h7f0yr3q}\n```\n\n### 설명\n시저 암호(Caesar Cipher)는 알파벳을 N칸 이동시키는 단일 치환 암호입니다.\n예: A → D (N=3), B → E, Z → C\n\n플래그 형식이 `FLAG{...}` 임을 이용해 이동 칸 수(키)를 먼저 구하세요.\n\n### 풀이 방향\n1. `FLAG{` 와 암호문의 첫 5글자 `SYBVF{` 를 비교해 키를 구하세요.\n   - `S` → `F`: 역방향으로 몇 칸? (아스키 코드 차이 계산)\n2. 구한 키로 전체 암호문을 복호화하세요.\n\n### Python 풀이 스켈레톤\n```python\ncipher = "SYBVF{p3f4e_p1cu3e_e0g13_0h7f0yr3q}"\nkey = ???  # F = 70, S = 83 → 키 = ?\ndef decode(c, k):\n    if c.isalpha():\n        base = ord(''A'') if c.isupper() else ord(''a'')\n        return chr((ord(c) - base - k) % 26 + base)\n    return c\nprint(''''.join(decode(c, key) for c in cipher))\n```\n\n**팁**: [CyberChef](https://gchq.github.io/CyberChef/) 의 ROT13 레시피를 활용해도 됩니다.',
  'crypto', 100,
  'FLAG{c3s4r_c1ph3r_r0t13_0u7s0lv3d}',
  true, 137, 0, 0
),

(
  '[CRYPTO-02] 인코딩 미로',
  E'## 난이도: Easy\n\n플래그가 여러 인코딩 레이어로 감싸져 있습니다.\n각 레이어를 벗겨내면 다음 레이어가 나타납니다.\n\n### 암호문\n```\nNFXXY3DPNRQXI2LPNY6CAUDBONWWK3TEMVZGK3DTMFZGC3TDMUQHILLHMUQGK4Y=\n```\n\n### 인코딩 체인 (역순으로 풀기)\n1. Base32 디코딩\n2. 결과를 Hex 디코딩\n3. 결과를 Base64 디코딩\n4. 플래그 획득\n\n### 확인 방법\n각 단계 결과가 사람이 읽을 수 있는 문자열인지 확인하면서 진행하세요.\n\n### Python 풀이\n```python\nimport base64, binascii\n\nstep1 = base64.b32decode("NFXXY3DPNRQXI2LPNY6CAUDBONWWK3TEMVZGK3DTMFZGC3TDMUQHILLHMUQGK4Y=")\nprint("Step1:", step1)  # hex 문자열\n\nstep2 = binascii.unhexlify(step1)\nprint("Step2:", step2)  # base64 문자열\n\nstep3 = base64.b64decode(step2)\nprint("Step3:", step3.decode())  # FLAG{...}\n```\n\n**CyberChef 레시피**\n`From Base32 → From Hex → From Base64`\n\n**팁**: 각 단계 출력이 이상하면 앞뒤 공백이나 줄바꿈을 제거하세요.',
  'crypto', 150,
  'FLAG{3nc0d1ng_m4z3_b4s332_h3x_b4s364}',
  true, 137, 0, 0
),

(
  '[CRYPTO-03] 비즈네르의 비밀',
  E'## 난이도: Easy\n\n비즈네르(Vigenère) 암호로 암호화된 메시지입니다.\n반복 키를 사용하는 다중 치환 암호이지만, 키 길이를 알면 쉽게 풀 수 있습니다.\n\n### 암호문\n```\nCMJHR{z3y4x_w1vz3x_u0t13_s3r1zy3q}\n```\n\n### 힌트\n- 키 길이: **3글자**\n- 플래그 형식 `FLAG{` 를 알고 있으므로 키의 처음 3글자를 역산할 수 있습니다.\n- Vigenère: `plain[i] = (cipher[i] - key[i % keylen]) mod 26`\n\n### 키 역산 방법\n```\nF(5)  암호화 → C(2)   키[0] = C - F = 2 - 5 = -3 ≡ 23 (mod 26) → X\nL(11) 암호화 → M(12)  키[1] = M - L = 12 - 11 = 1 → B\nA(0)  암호화 → J(9)   키[2] = J - A = 9 - 0 = 9 → J\n→ 키 = "XBJ" ... 실제 키는 직접 찾아보세요!\n```\n\n### Python 풀이\n```python\ncipher = "CMJHR{z3y4x_w1vz3x_u0t13_s3r1zy3q}"\nkey = "???"  # 직접 구하세요\n\ndef vigenere_dec(c, k):\n    result = []\n    ki = 0\n    for ch in c:\n        if ch.isalpha():\n            base = ord(''A'') if ch.isupper() else ord(''a'')\n            shift = ord(k[ki % len(k)].upper()) - ord(''A'')\n            result.append(chr((ord(ch) - base - shift) % 26 + base))\n            ki += 1\n        else:\n            result.append(ch)\n    return ''''.join(result)\nprint(vigenere_dec(cipher, key))\n```',
  'crypto', 200,
  'FLAG{v1g3n3r3_c1ph3r_k3y_r3c0v3r3d}',
  true, 137, 0, 0
),

(
  '[CRYPTO-04] 작은 RSA',
  E'## 난이도: Medium\n\nRSA 암호화를 사용했지만 공개 지수 `e` 가 너무 작습니다.\n수학적 취약점을 이용해 복호화하세요.\n\n### 주어진 값\n```python\ne = 3\nn = 109120738906998244841177789073776860917698530839668697944980822259689658137543\nc = 128614207084090647186193992690819697736803814398540350420521882777048313889\n```\n\n### 취약점: Small Public Exponent (e=3)\n메시지 `m` 이 충분히 작으면 `m^e < n` 이 되어 모듈러 연산이 적용되지 않습니다.\n즉, `c = m^3` 이 되므로 `m = c^(1/3)` (정수 세제곱근)으로 복호화 가능!\n\n### Python 풀이\n```python\nfrom gmpy2 import iroot\n\ne = 3\nc = 128614207084090647186193992690819697736803814398540350420521882777048313889\n\nm, is_perfect = iroot(c, e)  # 정수 세제곱근\nif is_perfect:\n    flag = bytes.fromhex(hex(m)[2:]).decode()\n    print(flag)\nelse:\n    print("완전한 세제곱근이 아닙니다 — 다른 방법을 시도하세요")\n```\n\n### 설치\n```bash\npip install gmpy2\n```\n\n**실제 CTF 적용**: 메시지가 커서 `m^e >= n` 이면 Hastad''s Broadcast Attack (동일 메시지를 3명에게 전송한 경우 CRT로 복호화) 을 사용합니다.\n\n**팁**: `gmpy2.iroot(n, k)` 는 n의 k제곱근과 완전 제곱 여부를 함께 반환합니다.',
  'crypto', 300,
  'FLAG{sm4ll_3xp0n3nt_3_cub3_r00t_rsa_br0k3n}',
  true, 137, 0, 0
),

(
  '[CRYPTO-05] ECB 펭귄',
  E'## 난이도: Medium\n\nAES-ECB 모드로 암호화된 파일이 있습니다.\nECB 모드의 구조적 취약점을 이용해 플래그를 복원하세요.\n\n### 배경 지식: ECB 모드의 문제점\nECB(Electronic Codebook)는 각 16바이트 블록을 독립적으로 암호화합니다.\n**같은 평문 블록 → 같은 암호문 블록** (키가 같으면)\n\n이 특성 때문에 패턴이 노출됩니다 — 유명한 "ECB 펭귄" 문제!\n\n### 주어진 정보\n- AES-128-ECB 암호화\n- 키는 알 수 없음\n- 암호화 오라클 접근 가능: `encrypt(your_input + flag)`\n\n```\nnc crypto.kyctf.local 9005\n> 입력: AAAAAAAAAAAAAAAA  (16바이트)\n> 출력 (hex): a1b2c3d4... (암호문)\n```\n\n### 공격: Byte-at-a-time ECB Decryption\n1. 입력 길이를 조절해 플래그의 첫 바이트가 블록 경계에 오도록 맞추기\n2. `AAA...A` + (1바이트 브루트포스) 를 암호화해 사전 테이블 작성\n3. 실제 출력 블록과 비교해 플래그 첫 바이트 특정\n4. 반복으로 한 바이트씩 복원\n\n### 풀이 스크립트 스켈레톤\n```python\nfrom pwn import *\n\ndef encrypt_oracle(data: bytes) -> bytes:\n    p = remote(''crypto.kyctf.local'', 9005)\n    p.sendline(data.hex().encode())\n    result = bytes.fromhex(p.recvline().strip().decode())\n    p.close()\n    return result\n\nflag = b''''\nfor i in range(64):\n    pad = b''A'' * (15 - i % 16)\n    target = encrypt_oracle(pad)[(i // 16) * 16: (i // 16 + 1) * 16]\n    for byte in range(256):\n        guess = encrypt_oracle(pad + flag + bytes([byte]))\n        if guess[:16*(i//16+1)][-16:] == target:\n            flag += bytes([byte])\n            print(flag)\n            break\n```',
  'crypto', 400,
  'FLAG{4es_3cb_m0d3_p3ngu1n_byt3_4t_4_t1m3}',
  true, 137, 0, 0
),

(
  '[CRYPTO-06] RSA 공통 모듈러스',
  E'## 난이도: Hard\n\n동일한 모듈러스 `n` 으로 같은 메시지를 두 가지 다른 공개키로 암호화했습니다.\n`e1`, `e2` 가 서로소이면 메시지를 복호화할 수 있습니다.\n\n### 주어진 값\n```python\nn  = 26038485769860050989342990259924471609716862534256631488397730540267793296467\ne1 = 17\ne2 = 65537\nc1 = 18702047738811141894827779849789623716040432189869534073449744444940748892920\nc2 = 24448855512956882018186892116249498769591979478327022879012738948477046419590\n```\n\n### 공격: Common Modulus Attack\n`gcd(e1, e2) = 1` 이면 확장 유클리드 알고리즘으로\n`a*e1 + b*e2 = 1` 을 만족하는 `a`, `b` 를 구할 수 있습니다.\n\n그러면: `c1^a * c2^b ≡ m^(a*e1 + b*e2) ≡ m^1 ≡ m (mod n)`\n\n### Python 풀이\n```python\nfrom math import gcd\n\ndef extended_gcd(a, b):\n    if b == 0:\n        return a, 1, 0\n    g, x, y = extended_gcd(b, a % b)\n    return g, y, x - (a // b) * y\n\nn  = 26038485769860050989342990259924471609716862534256631488397730540267793296467\ne1 = 17\ne2 = 65537\nc1 = 18702047738811141894827779849789623716040432189869534073449744444940748892920\nc2 = 24448855512956882018186892116249498769591979478327022879012738948477046419590\n\n_, a, b = extended_gcd(e1, e2)\n# a 또는 b 가 음수일 경우 모듈러 역원 처리\nif a < 0:\n    c1 = pow(c1, -1, n)  # Python 3.8+\n    a = -a\nif b < 0:\n    c2 = pow(c2, -1, n)\n    b = -b\n\nm = (pow(c1, a, n) * pow(c2, b, n)) % n\nflag = bytes.fromhex(hex(m)[2:]).decode()\nprint(flag)\n```\n\n**핵심 조건**: `gcd(e1, e2) = 1` 이어야 합니다. 먼저 확인하세요.',
  'crypto', 700,
  'FLAG{c0mm0n_m0dulus_4tt4ck_rsa_3xt_gcd_pwn3d}',
  true, 137, 0, 0
),

(
  '[CRYPTO-07] ECDSA 논스 재사용',
  E'## 난이도: Hard\n\nECDSA 서명에서 논스(nonce) `k` 를 두 번 재사용했습니다.\n두 서명으로부터 개인키를 복원하세요.\n\n### 배경: ECDSA 서명 구조\n```\nr = (k * G).x mod p\ns = k^(-1) * (z + r * d) mod q\n```\n- `k`: 랜덤 논스 (매번 달라야 함!)\n- `d`: 개인키 (비밀)\n- `z`: 메시지 해시\n- `q`: 곡선 위수 (order)\n\n### 주어진 서명 (secp256k1 곡선)\n```python\nq = 0xFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFEBAAEDCE6AF48A03BBFD25E8CD0364141\n\n# 서명 1 (메시지: "hello")\nz1 = 0x2cf24dba5fb0a30e26e83b2ac5b9e29e1b161e5c1fa7425e73043362938b9824\nr1 = 0x5e0a5e7b52c5c0ee3f41e9edf2ef99c7fc4a1c2e63a2e3bb8d2b4f3c7e5a1d9f\ns1 = 0x3a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1\n\n# 서명 2 (메시지: "world", 같은 k 사용!)\nz2 = 0x486ea46224d1bb4fb680f34f7c9ad96a8f24ec88be73ea8e5a6c65260161dcee\nr2 = r1  # r 값이 같다 == 같은 k 사용!\ns2 = 0x1f2e3d4c5b6a7980f0e1d2c3b4a5968778695a4b3c2d1e0f9a8b7c6d5e4f3a2\n```\n\n### 개인키 복원\n`k = (z1 - z2) * pow(s1 - s2, -1, q) % q`\n`d = (s1 * k - z1) * pow(r1, -1, q) % q`\n\n### Python 풀이\n```python\nq  = 0xFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFEBAAEDCE6AF48A03BBFD25E8CD0364141\nz1 = 0x2cf24dba5fb0a30e26e83b2ac5b9e29e1b161e5c1fa7425e73043362938b9824\nz2 = 0x486ea46224d1bb4fb680f34f7c9ad96a8f24ec88be73ea8e5a6c65260161dcee\nr  = r1\ns1 = 0x3a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1\ns2 = 0x1f2e3d4c5b6a7980f0e1d2c3b4a5968778695a4b3c2d1e0f9a8b7c6d5e4f3a2\n\nk = (z1 - z2) * pow(s1 - s2, -1, q) % q\nd = (s1 * k - z1) * pow(r, -1, q) % q\nflag = bytes.fromhex(hex(d)[2:]).decode(errors=''ignore'')\nprint(flag)\n```\n\n**실제 사례**: Sony PS3, Bitcoin 초기 버전에서 이 취약점이 발견되었습니다.',
  'crypto', 800,
  'FLAG{3cdsa_n0nc3_r3us3_k_r3c0v3ry_pr1v4t3_k3y}',
  true, 137, 0, 0
),

(
  '[CRYPTO-08] 격자의 저주',
  E'## 난이도: Insane\n\nRSA에서 일부 비밀키 비트가 노출되었습니다.\n격자 기반 알고리즘(LLL)을 사용해 완전한 개인키를 복원하고 메시지를 복호화하세요.\n\n### 배경: Coppersmith 공격\n작은 근(small root)을 갖는 다항식에 적용할 수 있는 공격입니다.\n**적용 조건**: `p` 의 상위 절반 비트(MSB)가 알려진 경우\n\n### 주어진 값\n```python\ne = 65537\nn = 94169491228527861481184618645739437999763836927543768726684065447899494628847\nc = 71844067972199746895492308780417478191189309669898136985164026884799946900521\n\n# p 의 상위 비트 (전체 256bit 중 128bit 노출)\np_high = 0xd5f8481b06f47f51d7b19b94de5f8120  # p >> 128\n```\n\n### 공격: Coppersmith''s Method (SageMath)\n```python\n# SageMath 환경 필요\nfrom sage.all import *\n\nn = 94169491228527861481184618645739437999763836927543768726684065447899494628847\np_high = 0xd5f8481b06f47f51d7b19b94de5f8120\n\n# p = p_high * 2^128 + x  (x 는 미지수, x < 2^128)\nbits = 128\nP = p_high << bits\n\nR = Integers(n)\nF = PolynomialRing(R, ''x'')\nx = F.gen()\n\nf = P + x          # p = P + x\nroots = f.small_roots(X=2**bits, beta=0.4)\n\nfor root in roots:\n    p = int(P + root)\n    if n % p == 0:\n        q = n // p\n        phi = (p-1) * (q-1)\n        d = pow(65537, -1, phi)\n        m = pow(c, d, n)\n        print(bytes.fromhex(hex(m)[2:]).decode())\n        break\n```\n\n### LLL 알고리즘 직접 구현 (Python, SageMath 없는 경우)\n```python\n# fpylll 라이브러리 사용\nfrom fpylll import IntegerMatrix, LLL\n# 격자 행렬 구성 후 LLL reduction 적용\n```\n\n**설치**: `pip install fpylll` 또는 SageMath 사용 권장\n\n**참고 논문**: Coppersmith, 1997 — "Small Solutions to Polynomial Equations"',
  'crypto', 1000,
  'FLAG{c0pp3rsm1th_lll_l4tt1c3_rsa_p4rt14l_k3y}',
  true, 137, 0, 0
);
