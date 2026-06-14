#!/usr/bin/env python3
# challenge_files 등록 스크립트
# 각 챌린지 첨부파일을 uploads/ 에 UUID 이름으로 복사 후 SQL 생성
import os, uuid, shutil, mimetypes

UPLOADS_DIR   = r"D:\ctf\uploads"
CHALLENGES_DIR = r"D:\ctf\challenges"
UPLOADED_BY   = 137  # admin 유저 ID

os.makedirs(UPLOADS_DIR, exist_ok=True)

# (challenge_id, 원본파일경로, 원본파일명)
FILES = [
    # MISC
    (44, r"misc\misc01\secret_image.png",  "secret_image.png"),
    (45, r"misc\misc02\qr_layers.png",     "qr_layers.png"),
    (46, r"misc\misc03\disk.img",          "disk.img"),
    (47, r"misc\misc04\capture.pcap",      "capture.pcap"),
    (48, r"misc\misc05\webapp.zip",        "webapp.zip"),
    (49, r"misc\misc06\mystery.wav",       "mystery.wav"),
    (50, r"misc\misc07\encoded.txt",       "encoded.txt"),
    (51, r"misc\misc08\memory.raw",        "memory.raw"),
    # CRYPTO
    (36, r"crypto\crypto01\cipher.txt",    "cipher.txt"),
    (37, r"crypto\crypto02\encoded.txt",   "encoded.txt"),
    (38, r"crypto\crypto03\vigenere.txt",  "vigenere.txt"),
    (39, r"crypto\crypto04\rsa.txt",       "rsa.txt"),
    (40, r"crypto\crypto05\ecb_cipher.txt","ecb_cipher.txt"),
    (41, r"crypto\crypto06\common_mod.txt","common_mod.txt"),
    (42, r"crypto\crypto07\ecdsa_sigs.txt","ecdsa_sigs.txt"),
    (43, r"crypto\crypto08\lattice_rsa.txt","lattice_rsa.txt"),
    # PWN (바이너리)
    (20, r"pwn\pwn01\vuln", "pwn01_vuln"),
    (21, r"pwn\pwn02\vuln", "pwn02_vuln"),
    (22, r"pwn\pwn03\vuln", "pwn03_vuln"),
    (23, r"pwn\pwn04\vuln", "pwn04_vuln"),
    (24, r"pwn\pwn05\vuln", "pwn05_vuln"),
    (25, r"pwn\pwn06\vuln", "pwn06_vuln"),
    (26, r"pwn\pwn07\vuln", "pwn07_vuln"),
    (27, r"pwn\pwn08\vuln", "pwn08_vuln"),
    # REV (바이너리)
    (28, r"rev\rev01\crackme", "rev01_crackme"),
    (29, r"rev\rev02\crackme", "rev02_crackme"),
    (30, r"rev\rev03\crackme", "rev03_crackme"),
    (31, r"rev\rev04\crackme", "rev04_crackme"),
    (32, r"rev\rev05\crackme", "rev05_crackme"),
    (33, r"rev\rev06\crackme", "rev06_crackme"),
    (34, r"rev\rev07\crackme", "rev07_crackme"),
    (35, r"rev\rev08\crackme", "rev08_crackme"),
]

sql_lines = ["SET client_encoding = 'UTF8';", ""]

ok = 0
skip = 0

for (chal_id, rel_path, orig_name) in FILES:
    src = os.path.join(CHALLENGES_DIR, rel_path)
    if not os.path.exists(src):
        print(f"[SKIP] 파일 없음: {src}")
        skip += 1
        continue

    file_size = os.path.getsize(src)
    ext = os.path.splitext(orig_name)[1].lower()
    if not ext:
        ext = ""   # 바이너리 (ELF) — 확장자 없음

    # ELF 바이너리는 .elf 확장자로
    if ext == "":
        ext = ".elf"
        stored_name = f"{uuid.uuid4()}.elf"
    else:
        stored_name = f"{uuid.uuid4()}{ext}"

    # mime 타입
    mime, _ = mimetypes.guess_type(orig_name)
    if not mime:
        if ext in (".elf", ""):
            mime = "application/octet-stream"
        elif ext == ".pcap":
            mime = "application/vnd.tcpdump.pcap"
        elif ext == ".raw":
            mime = "application/octet-stream"
        else:
            mime = "application/octet-stream"

    # uploads 폴더에 복사
    dst = os.path.join(UPLOADS_DIR, stored_name)
    shutil.copy2(src, dst)

    # SQL 생성
    sql = (
        f"INSERT INTO challenge_files "
        f"(challenge_id, original_name, stored_name, file_size, mime_type, uploaded_by) "
        f"VALUES ({chal_id}, '{orig_name}', '{stored_name}', {file_size}, '{mime}', {UPLOADED_BY});"
    )
    sql_lines.append(sql)
    print(f"[OK] {orig_name} → {stored_name}")
    ok += 1

# SQL 파일 저장
sql_path = os.path.join(os.path.dirname(__file__), "..", "ctf", "db", "seed_challenge_files.sql")
# D:\ctf\db\
sql_path = r"D:\ctf\db\seed_challenge_files.sql"
with open(sql_path, "w", encoding="utf-8") as f:
    f.write("\n".join(sql_lines) + "\n")

print(f"\n완료: {ok}개 등록, {skip}개 스킵")
print(f"SQL 저장됨: {sql_path}")
