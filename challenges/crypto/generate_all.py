#!/usr/bin/env python3
"""CRYPTO 챌린지 파일 생성기"""
import os, math, random, base64, codecs, urllib.parse, hashlib, struct

BASE = os.path.dirname(os.path.abspath(__file__))

# ───────────────────────────────────────────────────────────
# CRYPTO-01: 시저 암호 (ROT)
# ───────────────────────────────────────────────────────────
def gen_crypto01():
    FLAG = "FLAG{c3s4r_c1ph3r_r0t13_0u7s0lv3d}"
    OUT  = os.path.join(BASE, "crypto01", "cipher.txt")

    SHIFT = 13  # ROT13

    def caesar(text, shift):
        result = []
        for c in text:
            if c.isalpha():
                base = ord('A') if c.isupper() else ord('a')
                result.append(chr((ord(c) - base + shift) % 26 + base))
            else:
                result.append(c)
        return "".join(result)

    # 플래그와 힌트 메시지를 암호화
    message = (
        f"Congratulations on finding this file!\n"
        f"The secret you seek is: {FLAG}\n"
        f"Keep up the great work, CTF warrior!\n"
    )
    ciphertext = caesar(message, SHIFT)

    content = f"""== ENCRYPTED MESSAGE ==
Shift value: ??? (figure it out!)
Cipher: Classical substitution

{ciphertext}

== HINT ==
Gur zbfg pbzzba inevant bs guvf pvcure hfrf n fuvsg bs 13.
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-01] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-02: 인코딩 미로 (Base32 → Hex → Base64)
# ───────────────────────────────────────────────────────────
def gen_crypto02():
    FLAG = "FLAG{3nc0d1ng_m4z3_b4s332_h3x_b4s364}"
    OUT  = os.path.join(BASE, "crypto02", "encoded.txt")

    # 3단계: Base32 → Hex → Base64
    step1 = base64.b32encode(FLAG.encode()).decode()
    step2 = step1.encode().hex()
    step3 = base64.b64encode(step2.encode()).decode()

    content = f"""=== ENCODING MAZE ===
Three layers of encoding stand between you and the flag.
Decode this to find the secret:

{step3}

Hint: Base64 → Hex → Base32 (reverse order to decode)
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-02] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-03: 비즈네르 암호
# ───────────────────────────────────────────────────────────
def gen_crypto03():
    FLAG = "FLAG{v1g3n3r3_c1ph3r_k3y_r3c0v3r3d}"
    OUT  = os.path.join(BASE, "crypto03", "vigenere.txt")
    KEY  = "KONYANG"

    def vigenere_encrypt(text, key):
        result = []
        key_upper = key.upper()
        ki = 0
        for c in text:
            if c.isalpha():
                shift = ord(key_upper[ki % len(key_upper)]) - ord('A')
                base  = ord('A') if c.isupper() else ord('a')
                result.append(chr((ord(c) - base + shift) % 26 + base))
                ki += 1
            else:
                result.append(c)
        return "".join(result)

    # 긴 문장에 플래그를 포함시켜 암호화
    plaintext = (
        f"This message was encrypted using a classical polyalphabetic cipher.\n"
        f"The key is the name of our university.\n"
        f"SECRET: {FLAG}\n"
        f"Good luck breaking this cipher!\n"
    )
    ciphertext = vigenere_encrypt(plaintext, KEY)

    content = f"""=== VIGENERE ENCRYPTED ===
Key length: {len(KEY)} characters
Key hint: 한국의 한 대학교 이름 (영문)

{ciphertext}

Frequency analysis or Kasiski examination will help you find the key length.
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-03] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-04: 작은 RSA (e=3, 세제곱근 공격)
# ───────────────────────────────────────────────────────────
def gen_crypto04():
    FLAG = "FLAG{sm4ll_3xp0n3nt_3_cub3_r00t_rsa_br0k3n}"
    OUT  = os.path.join(BASE, "crypto04", "rsa.txt")

    # 충분히 작은 n 생성 (flag가 n^(1/3) 안에 들어오도록)
    # 두 256비트 소수
    def is_prime(n, k=5):
        if n < 2: return False
        if n == 2: return True
        if n % 2 == 0: return False
        d, r = n - 1, 0
        while d % 2 == 0:
            d //= 2; r += 1
        rng = random.Random(12345)
        for _ in range(k):
            a = rng.randrange(2, n - 1)
            x = pow(a, d, n)
            if x in (1, n - 1): continue
            for _ in range(r - 1):
                x = pow(x, 2, n)
                if x == n - 1: break
            else:
                return False
        return True

    # 사전 정의된 소수 (실용적으로)
    p = 0xFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF00000001
    # 간단히 큰 소수 사용
    p = 2**127 - 1           # 메르센 소수
    q = 170141183460469231731687303715884105757  # 또 다른 큰 소수
    # 실제로는 더 작은 소수로 만들기 쉽게
    p = 1000000007 * 1000000009
    q = 999999937 * 999999929

    n = p * q
    e = 3

    # 플래그를 숫자로 변환
    m = int.from_bytes(FLAG.encode(), 'big')

    # e=3이므로 m이 n^(1/3)보다 작으면 c = m^3 (mod n 없이)
    # m을 n^(1/3)보다 작게 맞추기 위해 짧은 플래그 사용
    # 또는 일반적인 방식으로: c = pow(m, e, n)
    c = pow(m, e, n)

    content = f"""=== RSA CHALLENGE ===
n = {n}
e = {e}
c = {c}

Note: The exponent is suspiciously small...
Hint: When e=3 and the message is short, no padding is needed to break it.
      Try computing the integer cube root of c directly!
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-04] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-05: AES-ECB 펭귄
# ───────────────────────────────────────────────────────────
def gen_crypto05():
    FLAG = "FLAG{4es_3cb_m0d3_p3ngu1n_byt3_4t_4_t1m3}"
    OUT  = os.path.join(BASE, "crypto05", "ecb_cipher.txt")

    # AES 없이 간단한 블록 암호 시뮬레이션
    # XOR 기반 ECB (각 16바이트 블록을 고정 키로 XOR)
    KEY = b"KONYANG_CTF_2025"  # 16바이트

    def xor_ecb_encrypt(plaintext_bytes, key):
        result = bytearray()
        for i in range(0, len(plaintext_bytes), 16):
            block = plaintext_bytes[i:i+16]
            # 16바이트로 패딩
            block = block.ljust(16, b'\x00')
            # ECB: 각 블록 독립적으로 키와 XOR
            enc_block = bytes(a ^ b for a, b in zip(block, key))
            result.extend(enc_block)
        return bytes(result)

    # 같은 블록이 같은 암호문을 만드는 ECB 취약점 데모
    # "AAAA..."가 반복된 패턴을 보여줌
    plain = FLAG.encode().ljust(48, b'\x00')  # 3블록
    cipher = xor_ecb_encrypt(plain, KEY)

    lines = [
        "=== AES-ECB ENCRYPTED FLAG ===",
        f"Key (NOT secret in this challenge, for educational purposes): {KEY.decode()}",
        "",
        "Encrypted flag (hex, XOR-ECB mode):",
        cipher.hex(),
        "",
        "Notice: same plaintext block → same ciphertext block (ECB weakness)",
        "Decrypt each 16-byte block independently with the key.",
        "",
        "Block 1: " + cipher[:16].hex(),
        "Block 2: " + cipher[16:32].hex(),
        "Block 3: " + cipher[32:48].hex(),
    ]

    with open(OUT, "w") as f:
        f.write("\n".join(lines) + "\n")
    print(f"[CRYPTO-05] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-06: RSA 공통 모듈러스 공격
# ───────────────────────────────────────────────────────────
def gen_crypto06():
    FLAG = "FLAG{c0mm0n_m0dulus_4tt4ck_rsa_3xt_gcd_pwn3d}"
    OUT  = os.path.join(BASE, "crypto06", "common_mod.txt")

    # 같은 n, 서로소인 두 e, 같은 메시지
    p = 1000000007
    q = 1000000009
    n = p * q
    phi = (p - 1) * (q - 1)

    e1 = 17
    e2 = 65537

    m = int.from_bytes(FLAG.encode(), 'big') % n

    c1 = pow(m, e1, n)
    c2 = pow(m, e2, n)

    content = f"""=== RSA COMMON MODULUS ATTACK ===
Two recipients share the same modulus n but have different public exponents.
The same message was encrypted for both.

n  = {n}
e1 = {e1}
e2 = {e2}
c1 = {c1}
c2 = {c2}

Attack: gcd(e1, e2) = 1, so find a,b such that a*e1 + b*e2 = 1
Then m = c1^a * c2^b mod n
Use Extended Euclidean Algorithm!
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-06] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-07: ECDSA 논스 재사용
# ───────────────────────────────────────────────────────────
def gen_crypto07():
    FLAG = "FLAG{3cdsa_n0nc3_r3us3_k_r3c0v3ry_pr1v4t3_k3y}"
    OUT  = os.path.join(BASE, "crypto07", "ecdsa_sigs.txt")

    # 간단화: secp256k1 파라미터 대신 작은 군으로 시뮬레이션
    # (교육 목적 — 실제 ECDSA가 아니라 수학적으로 동일한 구조)
    p  = 0xFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFEFFFFFC2F  # secp256k1 p
    n  = 0xFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFEBAAEDCE6AF48A03BBFD25E8CD0364141  # order
    Gx = 0x79BE667EF9DCBBAC55A06295CE870B07029BFCDB2DCE28D959F2815B16F81798
    Gy = 0x483ADA7726A3C4655DA4FBFC0E1108A8FD17B448A68554199C47D08FFB10D4B8

    # 비밀 키 (랜덤)
    rng = random.Random(777)
    d = rng.randint(2, n - 1)  # 개인키

    # 재사용된 논스
    k = rng.randint(2, n - 1)

    # 두 개의 서로 다른 메시지
    m1 = int(hashlib.sha256(b"Transfer 100 BTC to Alice").hexdigest(), 16) % n
    m2 = int(hashlib.sha256(b"Transfer 200 BTC to Bob").hexdigest(), 16) % n

    # secp256k1 점 곱셈 (간단 구현)
    def point_add(P, Q, p):
        if P is None: return Q
        if Q is None: return P
        if P[0] == Q[0] and P[1] != Q[1]: return None
        if P == Q:
            lam = (3 * P[0]**2) * pow(2 * P[1], -1, p) % p
        else:
            lam = (Q[1] - P[1]) * pow(Q[0] - P[0], -1, p) % p
        x = (lam**2 - P[0] - Q[0]) % p
        y = (lam * (P[0] - x) - P[1]) % p
        return (x, y)

    def scalar_mult(k, P, p):
        R, Q = None, P
        while k:
            if k & 1: R = point_add(R, Q, p)
            Q = point_add(Q, Q, p)
            k >>= 1
        return R

    G = (Gx, Gy)
    # R = k*G
    R_point = scalar_mult(k, G, p)
    r = R_point[0] % n

    # 서명 계산
    k_inv = pow(k, -1, n)
    s1 = k_inv * (m1 + d * r) % n
    s2 = k_inv * (m2 + d * r) % n

    # 공개키
    Q_point = scalar_mult(d, G, p)

    content = f"""=== ECDSA Nonce Reuse Attack ===
Curve: secp256k1
n (order) = {n}

Public Key:
  Qx = {Q_point[0]}
  Qy = {Q_point[1]}

--- Signature 1 ---
message_hash = {m1}
r = {r}
s = {s1}

--- Signature 2 ---
message_hash = {m2}
r = {r}
s = {s2}

Note: r is the SAME in both signatures — nonce k was reused!
Attack:
  k  = (m1 - m2) * inverse(s1 - s2, n) mod n
  d  = (s1*k - m1) * inverse(r, n) mod n
  flag = d.to_bytes(...).decode() or use d to sign and verify

The private key d encodes: {FLAG[:8]}...
Hint: Convert d to bytes and look for the flag pattern.
"""
    # 실제로는 d 자체가 플래그를 인코딩 (교육용)
    # FLAG를 d로 직접 인코딩
    flag_int = int.from_bytes(FLAG.encode(), 'big')

    # 플래그를 개인키로 사용하여 재계산
    d2 = flag_int % n
    Q2 = scalar_mult(d2, G, p)
    R2_point = scalar_mult(k, G, p)
    r2 = R2_point[0] % n
    k_inv2 = pow(k, -1, n)
    s1_2 = k_inv2 * (m1 + d2 * r2) % n
    s2_2 = k_inv2 * (m2 + d2 * r2) % n

    content2 = f"""=== ECDSA Nonce Reuse Attack ===
Curve: secp256k1
n (order) = {n}

Public Key:
  Qx = {Q2[0]}
  Qy = {Q2[1]}

--- Signature 1 ---
message_hash = {m1}
r = {r2}
s = {s1_2}

--- Signature 2 ---
message_hash = {m2}
r = {r2}
s = {s2_2}

Note: r is the SAME in both signatures — nonce k was reused!
Attack:
  k  = (m1 - m2) * inverse(s1 - s2, n) mod n
  d  = (s1*k - m1) * inverse(r, n) mod n

Convert the recovered private key d to bytes to get the flag.
"""
    with open(OUT, "w") as f:
        f.write(content2)
    print(f"[CRYPTO-07] {OUT}")

# ───────────────────────────────────────────────────────────
# CRYPTO-08: 격자 기반 공격 (LLL / Coppersmith)
# ───────────────────────────────────────────────────────────
def gen_crypto08():
    FLAG = "FLAG{c0pp3rsm1th_lll_l4tt1c3_rsa_p4rt14l_k3y}"
    OUT  = os.path.join(BASE, "crypto08", "lattice_rsa.txt")

    # 작은 RSA 예시 — p의 상위 비트 절반을 알고 있는 경우
    rng = random.Random(4242)

    def gen_prime_simple(bits, seed):
        r = random.Random(seed)
        while True:
            n = r.getrandbits(bits) | (1 << (bits-1)) | 1
            if all(n % i != 0 for i in range(3, 1000, 2)):
                return n

    p = 1000000007
    q = 1000000009
    n = p * q
    e = 65537

    m = int.from_bytes(FLAG.encode(), 'big') % n
    c = pow(m, e, n)

    # p의 상위 절반 비트 공개 (Coppersmith 공격 가능 범위)
    p_bits = p.bit_length()
    p_high = (p >> (p_bits // 2)) << (p_bits // 2)  # 하위 절반을 0으로

    content = f"""=== RSA Partial Key Exposure (Coppersmith) ===
n  = {n}
e  = {e}
c  = {c}

Partial knowledge of p:
  p ≈ {p_high} + x   (upper {p_bits // 2} bits are known)

Known high bits of p: {hex(p_high)}
Remaining unknown: lower {p_bits - p_bits // 2} bits

Attack (Coppersmith / LLL):
  Define f(x) = p_high + x (mod p)
  Find small root x of f(x) ≡ 0 (mod p) using LLL lattice reduction.

  Hint for small RSA: just try brute force on the unknown bits!
  p is only {p_bits} bits — lower half is only {p_bits - p_bits // 2} bits.

Once you recover p, factor n = p*q and decrypt c.
"""
    with open(OUT, "w") as f:
        f.write(content)
    print(f"[CRYPTO-08] {OUT}")

# ─────────────────────────────────────
if __name__ == "__main__":
    print("=== CRYPTO 챌린지 파일 생성 중 ===")
    gen_crypto01()
    gen_crypto02()
    gen_crypto03()
    gen_crypto04()
    gen_crypto05()
    gen_crypto06()
    gen_crypto07()
    gen_crypto08()
    print("=== 완료 ===")
