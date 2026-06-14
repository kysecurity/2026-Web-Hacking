#!/usr/bin/env python3
"""MISC 챌린지 파일 생성기"""
import os, struct, random, subprocess, zipfile, wave, math

BASE = os.path.dirname(os.path.abspath(__file__))

# ───────────────────────────────────────────────────────────
# MISC-01: LSB 스테가노그래피
# ───────────────────────────────────────────────────────────
def gen_misc01():
    from PIL import Image
    import numpy as np

    FLAG = "FLAG{lsb_st3g4n0gr4phy_p1x3l_s3cr3t}"
    OUT  = os.path.join(BASE, "misc01", "secret_image.png")

    # 512×512 알록달록한 기본 이미지 생성
    rng = np.random.default_rng(42)
    img_arr = rng.integers(50, 220, (512, 512, 3), dtype=np.uint8)
    # 그라데이션 효과 추가 (int32로 연산 후 clip)
    img_arr = img_arr.astype(np.int32)
    for y in range(512):
        img_arr[y, :, 0] = (img_arr[y, :, 0] + np.arange(512) // 4) % 256
        img_arr[y, :, 2] = (img_arr[y, :, 2] + y // 4) % 256
    img_arr = img_arr.astype(np.uint8)

    # 플래그를 비트로 변환 (null 포함)
    data = (FLAG + "\x00").encode()
    bits = []
    for byte in data:
        for i in range(7, -1, -1):
            bits.append((byte >> i) & 1)

    flat = img_arr.flatten()
    assert len(bits) <= len(flat), "이미지가 너무 작음"
    for i, bit in enumerate(bits):
        flat[i] = (flat[i] & 0xFE) | bit

    result = flat.reshape(img_arr.shape)
    Image.fromarray(result).save(OUT)
    print(f"[MISC-01] {OUT}")

# ───────────────────────────────────────────────────────────
# MISC-02: QR 레이어 케이크
# ───────────────────────────────────────────────────────────
def gen_misc02():
    import qrcode
    from PIL import Image
    import numpy as np

    FLAG = "FLAG{qr_c0d3_l4y3r_c4k3_p33l_th3m}"
    OUT  = os.path.join(BASE, "misc02", "qr_layers.png")

    def make_qr(text, size=300):
        qr = qrcode.QRCode(version=3, error_correction=qrcode.constants.ERROR_CORRECT_M,
                           box_size=3, border=2)
        qr.add_data(text)
        qr.make(fit=True)
        img = qr.make_image(fill_color="black", back_color="white").convert("L")
        return np.array(img.resize((size, size)))

    # 3개 QR: R=플래그, G=더미1, B=더미2
    qr_r = make_qr(FLAG)
    qr_g = make_qr("This is not the flag. Keep looking!")
    qr_b = make_qr("https://kyctf.local — nothing here")

    # 각 채널에 QR 비트를 LSB로 삽입
    rng = np.random.default_rng(7)
    canvas = rng.integers(100, 200, (300, 300, 3), dtype=np.uint8)

    def embed_qr_channel(channel, qr_arr):
        flat_c = channel.flatten().astype(np.int32)
        flat_q = qr_arr.flatten()
        for i in range(len(flat_q)):
            bit = 0 if flat_q[i] > 128 else 1   # 검은 픽셀=1, 흰 픽셀=0
            flat_c[i] = (flat_c[i] & 0xFE) | bit
        return flat_c.reshape(channel.shape).astype(np.uint8)

    canvas[:,:,0] = embed_qr_channel(canvas[:,:,0], qr_r)
    canvas[:,:,1] = embed_qr_channel(canvas[:,:,1], qr_g)
    canvas[:,:,2] = embed_qr_channel(canvas[:,:,2], qr_b)

    Image.fromarray(canvas).save(OUT)
    print(f"[MISC-02] {OUT}")

# ───────────────────────────────────────────────────────────
# MISC-03: 파일 카빙
# ───────────────────────────────────────────────────────────
def gen_misc03():
    from PIL import Image, ImageDraw, ImageFont
    import io

    FLAG = "FLAG{f1l3_c4rv1ng_d3l3t3d_n0t_g0n3_f0r3m0st}"
    OUT  = os.path.join(BASE, "misc03", "disk.img")

    # 숨겨진 JPEG 생성 (플래그 포함)
    img = Image.new("RGB", (200, 80), color=(30, 30, 60))
    draw = ImageDraw.Draw(img)
    draw.text((10, 10), "SECRET FILE", fill=(255, 200, 0))
    draw.text((10, 40), FLAG, fill=(0, 255, 128))
    buf = io.BytesIO()
    img.save(buf, format="JPEG", quality=85)
    hidden_jpeg = buf.getvalue()

    # 겉보기 디스크 이미지 생성
    # 앞부분: 노이즈 + 지운 척하는 더미 데이터
    random.seed(1337)
    noise_before = bytes(random.randint(0, 255) for _ in range(8192))

    # JPEG 매직 바이트로 시작 (0xFF 0xD8 0xFF 0xE0)
    # 사이에 더 많은 노이즈
    noise_after = bytes(random.randint(0, 255) for _ in range(4096))

    with open(OUT, "wb") as f:
        f.write(noise_before)
        f.write(hidden_jpeg)
        f.write(noise_after)

    print(f"[MISC-03] {OUT}  ({os.path.getsize(OUT)} bytes)")

# ───────────────────────────────────────────────────────────
# MISC-04: PCAP 패킷 분석
# ───────────────────────────────────────────────────────────
def gen_misc04():
    FLAG = "FLAG{w1r3sh4rk_pcap_h7tp_tr4ff1c_4n4lys1s}"
    OUT  = os.path.join(BASE, "misc04", "capture.pcap")

    # PCAP 글로벌 헤더 (리틀엔디안)
    PCAP_MAGIC    = 0xA1B2C3D4
    PCAP_VER_MAJ  = 2
    PCAP_VER_MIN  = 4
    PCAP_SNAPLEN  = 65535
    PCAP_NETWORK  = 1   # LINKTYPE_ETHERNET

    def pcap_global_hdr():
        return struct.pack("<IHHiIII",
            PCAP_MAGIC, PCAP_VER_MAJ, PCAP_VER_MIN,
            0, 0, PCAP_SNAPLEN, PCAP_NETWORK)

    def pcap_packet(ts_sec, ts_usec, data):
        return struct.pack("<IIII", ts_sec, ts_usec, len(data), len(data)) + data

    def make_eth_ip_tcp_http(src_mac, dst_mac, src_ip, dst_ip,
                              src_port, dst_port, seq, ack, payload, ts):
        # Ethernet header (14 bytes)
        eth = bytes.fromhex(dst_mac.replace(":","")) + \
              bytes.fromhex(src_mac.replace(":","")) + \
              b'\x08\x00'  # IPv4

        # IP header (20 bytes, no options)
        ip_len = 20 + 20 + len(payload)
        ip = struct.pack("!BBHHHBBH4s4s",
            0x45, 0, ip_len, random.randint(1, 65535),
            0, 64, 6, 0,   # TTL=64, Proto=TCP, checksum=0
            bytes(map(int, src_ip.split("."))),
            bytes(map(int, dst_ip.split("."))))

        # TCP header (20 bytes)
        flags = 0x018  # PSH+ACK
        tcp = struct.pack("!HHIIBBHHH",
            src_port, dst_port, seq, ack,
            0x50, flags, 8192, 0, 0)

        frame = eth + ip + tcp + payload.encode()
        return pcap_packet(ts, 0, frame)

    random.seed(42)
    packets = [pcap_global_hdr()]

    # 패킷 1: HTTP GET /secret
    req = ("GET /secret HTTP/1.1\r\n"
           "Host: target.kyctf.local\r\n"
           "User-Agent: Mozilla/5.0\r\n"
           "Connection: keep-alive\r\n\r\n")
    packets.append(make_eth_ip_tcp_http(
        "aa:bb:cc:11:22:33", "00:11:22:aa:bb:cc",
        "192.168.1.100", "192.168.1.1",
        54321, 80, 1000, 0, req, 1700000000))

    # 패킷 2: HTTP 200 OK 응답 (플래그 포함)
    resp = ("HTTP/1.1 200 OK\r\n"
            "Content-Type: text/plain\r\n"
            f"X-Secret-Flag: {FLAG}\r\n"
            "Content-Length: 13\r\n\r\n"
            "Access Denied")
    packets.append(make_eth_ip_tcp_http(
        "00:11:22:aa:bb:cc", "aa:bb:cc:11:22:33",
        "192.168.1.1", "192.168.1.100",
        80, 54321, 5000, 1000 + len(req), resp, 1700000001))

    # 패킷 3: 더미 DNS
    dummy = "GET / HTTP/1.1\r\nHost: google.com\r\n\r\n"
    packets.append(make_eth_ip_tcp_http(
        "aa:bb:cc:11:22:33", "00:11:22:aa:bb:cc",
        "192.168.1.100", "8.8.8.8",
        11234, 80, 2000, 0, dummy, 1700000002))

    with open(OUT, "wb") as f:
        for p in packets:
            f.write(p)

    print(f"[MISC-04] {OUT}  ({os.path.getsize(OUT)} bytes)")

# ───────────────────────────────────────────────────────────
# MISC-05: Git 흔적
# ───────────────────────────────────────────────────────────
def gen_misc05():
    import shutil

    FLAG = "FLAG{g1t_h1st0ry_c0mm1t_s3cr3ts_n3v3r_l135}"
    REPO = os.path.join(BASE, "misc05", "webapp")
    OUT  = os.path.join(BASE, "misc05", "webapp.zip")

    # 기존 repo 삭제 후 새로 생성
    if os.path.exists(REPO):
        shutil.rmtree(REPO)
    os.makedirs(REPO)

    def git(cmd):
        subprocess.run(f"cd {REPO} && git {cmd}", shell=True,
                       capture_output=True)

    git("init")
    git('config user.email "dev@kyctf.local"')
    git('config user.name "CTF Dev"')

    # 커밋 1: 초기 프로젝트
    with open(f"{REPO}/README.md", "w") as f:
        f.write("# WebApp\nSimple web application.\n")
    with open(f"{REPO}/app.py", "w") as f:
        f.write('print("Hello World")\n')
    git("add .")
    git('commit -m "Initial commit"')

    # 커밋 2: 실수로 플래그 커밋
    with open(f"{REPO}/config.py", "w") as f:
        f.write(f'# TEMP DEBUG — REMOVE BEFORE PUSH\n'
                f'SECRET_KEY = "{FLAG}"\n'
                f'DB_PASS = "admin1234"\n')
    git("add config.py")
    git('commit -m "Add config (temp)"')

    # 커밋 3: 플래그 제거 (하지만 기록은 남음)
    with open(f"{REPO}/config.py", "w") as f:
        f.write('SECRET_KEY = "REDACTED"\n'
                'DB_PASS    = "REDACTED"\n')
    git("add config.py")
    git('commit -m "Remove sensitive data from config"')

    # 커밋 4: 기능 추가
    with open(f"{REPO}/utils.py", "w") as f:
        f.write('def greet(name):\n    return f"Hello, {name}!"\n')
    git("add utils.py")
    git('commit -m "Add utils"')

    # zip으로 패키징 (.git 포함)
    with zipfile.ZipFile(OUT, "w", zipfile.ZIP_DEFLATED) as zf:
        for root, dirs, files in os.walk(REPO):
            for file in files:
                fpath = os.path.join(root, file)
                arcname = os.path.relpath(fpath, os.path.dirname(REPO))
                zf.write(fpath, arcname)

    print(f"[MISC-05] {OUT}  ({os.path.getsize(OUT)} bytes)")

# ───────────────────────────────────────────────────────────
# MISC-06: 오디오 스펙트로그램
# ───────────────────────────────────────────────────────────
def gen_misc06():
    import numpy as np
    from PIL import Image, ImageDraw, ImageFont

    FLAG = "FLAG{sp3ctr0gr4m_4ud10_fr3qu3ncy_h1dd3n}"
    OUT  = os.path.join(BASE, "misc06", "mystery.wav")

    SAMPLE_RATE = 44100
    DURATION    = 8.0    # 초
    N_SAMPLES   = int(SAMPLE_RATE * DURATION)

    # 스펙트로그램에 텍스트가 보이도록 오디오 생성
    # 각 문자를 특정 주파수 대역에 할당
    signal = np.zeros(N_SAMPLES, dtype=np.float64)

    # 방법: 각 문자를 ASCII값 기반 주파수로 단기 버스트 생성
    chars = FLAG
    char_duration = DURATION / len(chars)
    base_freq = 1000  # Hz

    for i, ch in enumerate(chars):
        start = int(i * char_duration * SAMPLE_RATE)
        end   = int((i + 1) * char_duration * SAMPLE_RATE)
        # 문자 코드에 비례한 주파수 (1000~8000 Hz)
        freq = base_freq + (ord(ch) - 32) * 60
        t = np.linspace(0, char_duration, end - start, endpoint=False)
        # 주파수 버스트 + 약간의 harmonics
        signal[start:end] += 0.6 * np.sin(2 * np.pi * freq * t)
        signal[start:end] += 0.3 * np.sin(2 * np.pi * freq * 2 * t)
        signal[start:end] += 0.1 * np.sin(2 * np.pi * freq * 3 * t)

    # 배경 노이즈 추가 (숨김 효과)
    rng = np.random.default_rng(99)
    signal += rng.normal(0, 0.05, N_SAMPLES)

    # 정규화
    mx = np.max(np.abs(signal))
    if mx > 0:
        signal = signal / mx * 0.9
    pcm = (signal * 32767).astype(np.int16)

    with wave.open(OUT, "w") as wf:
        wf.setnchannels(1)
        wf.setsampwidth(2)
        wf.setframerate(SAMPLE_RATE)
        wf.writeframes(pcm.tobytes())

    print(f"[MISC-06] {OUT}  ({os.path.getsize(OUT)} bytes)")

# ───────────────────────────────────────────────────────────
# MISC-07: 인코딩 지옥
# ───────────────────────────────────────────────────────────
def gen_misc07():
    import base64, codecs, urllib.parse

    FLAG = "FLAG{m4ny_l4y3rs_b1n_b64_r0t_h3x_url_b32_r3v}"
    OUT  = os.path.join(BASE, "misc07", "encoded.txt")

    # 7겹 인코딩:
    # 1) 바이너리 문자열 (공백 구분)
    # 2) Base64
    # 3) ROT13
    # 4) Hex
    # 5) URL encode
    # 6) Base32
    # 7) 역순(reverse)

    step1 = " ".join(format(ord(c), "08b") for c in FLAG)
    step2 = base64.b64encode(step1.encode()).decode()
    step3 = codecs.encode(step2, "rot_13")
    step4 = step3.encode().hex()
    step5 = urllib.parse.quote(step4)
    step6 = base64.b32encode(step5.encode()).decode()
    step7 = step6[::-1]

    content = f"""# 인코딩 지옥에 오신 것을 환영합니다
# 7겹의 인코딩을 역순으로 풀어야 플래그를 얻을 수 있습니다.
# 힌트: binary → base64 → rot13 → hex → url → base32 → reverse
#       위 순서의 역방향으로 디코딩하세요.

{step7}
"""
    with open(OUT, "w", encoding="utf-8") as f:
        f.write(content)

    print(f"[MISC-07] {OUT}")

# ───────────────────────────────────────────────────────────
# MISC-08: 메모리 덤프
# ───────────────────────────────────────────────────────────
def gen_misc08():
    FLAG = "FLAG{v0l4t1l1ty_m3m0ry_f0r3ns1cs_3nv4r5_pr0}"
    OUT  = os.path.join(BASE, "misc08", "memory.raw")

    # 프로세스 메모리처럼 보이는 바이너리 덤프 생성
    rng = random.Random(2024)

    # 앞부분: ELF 헤더 흉내 + 노이즈
    elf_magic = b'\x7fELF\x02\x01\x01\x00' + b'\x00' * 8
    noise1    = bytes(rng.randint(0, 255) for _ in range(4096 - len(elf_magic)))
    stack_junk= bytes(rng.randint(0x20, 0x7e) for _ in range(2048))

    # 환경변수 블록 (Volatility의 envars 플러그인이 찾는 패턴)
    env_block = (
        b"PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin\x00"
        b"HOME=/root\x00"
        b"SHELL=/bin/bash\x00"
        b"TERM=xterm-256color\x00"
        b"USER=root\x00"
        + b"CTF_SECRET_FLAG=" + FLAG.encode() + b"\x00"
        + b"LANG=en_US.UTF-8\x00"
        b"LOGNAME=root\x00"
    )

    # 중간 노이즈
    noise2 = bytes(rng.randint(0, 255) for _ in range(8192))

    # 프로세스 이름처럼 보이는 문자열들
    proc_strings = (
        b"python3\x00"
        b"/usr/bin/python3\x00"
        b"ctf_challenge\x00"
        b"secret_server\x00"
    )

    noise3 = bytes(rng.randint(0, 255) for _ in range(4096))

    dump = elf_magic + noise1 + stack_junk + env_block + noise2 + proc_strings + noise3

    with open(OUT, "wb") as f:
        f.write(dump)

    print(f"[MISC-08] {OUT}  ({os.path.getsize(OUT)} bytes)")

# ─────────────────────────────────────
if __name__ == "__main__":
    print("=== MISC 챌린지 파일 생성 중 ===")
    gen_misc01()
    gen_misc02()
    gen_misc03()
    gen_misc04()
    gen_misc05()
    gen_misc06()
    gen_misc07()
    gen_misc08()
    print("=== 완료 ===")
