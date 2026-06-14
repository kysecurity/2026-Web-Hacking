#!/bin/bash
# 자체 서명 인증서 생성 (localhost + 127.0.0.1 SAN 포함)
CERT_DIR="/mnt/d/ctf/certs"
mkdir -p "$CERT_DIR"

# SAN(Subject Alternative Name) 포함 설정 파일
cat > /tmp/openssl_ctf.cnf << 'EOF'
[req]
default_bits       = 2048
prompt             = no
default_md         = sha256
distinguished_name = dn
x509_extensions    = v3_req

[dn]
C  = KR
ST = Chungnam
L  = Nonsan
O  = Konyang University CTF
OU = Security Lab
CN = localhost

[v3_req]
subjectAltName = @alt_names
keyUsage       = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth

[alt_names]
DNS.1 = localhost
DNS.2 = ctf.local
IP.1  = 127.0.0.1
EOF

openssl req -x509 \
  -newkey rsa:2048 \
  -keyout "$CERT_DIR/server.key" \
  -out    "$CERT_DIR/server.crt" \
  -days   365 \
  -nodes \
  -config /tmp/openssl_ctf.cnf

# 권한 설정
chmod 600 "$CERT_DIR/server.key"
chmod 644 "$CERT_DIR/server.crt"

echo "=== 인증서 생성 완료 ==="
openssl x509 -in "$CERT_DIR/server.crt" -noout -subject -issuer -dates
echo ""
echo "파일 위치:"
ls -la "$CERT_DIR/"
