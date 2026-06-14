#!/bin/bash
set -e
echo "[1/2] socat 설치..."
sudo apt-get install -y socat

echo "[2/2] PWN 서비스 시작..."
cd /mnt/d/ctf/challenges/pwn

pkill -f "socat.*1000" 2>/dev/null || true
sleep 1

start_service() {
    local dir="$1"
    local port="$2"
    local binary="/mnt/d/ctf/challenges/pwn/$dir/vuln"
    local flagfile="/mnt/d/ctf/challenges/pwn/$dir/flag.txt"

    if [ ! -f "$binary" ]; then
        echo "[SKIP] $dir: no binary"
        return
    fi

    nohup socat TCP-LISTEN:$port,reuseaddr,fork \
        EXEC:"$binary",pty,stderr,setsid,sigint,sighup \
        > /tmp/pwn_$dir.log 2>&1 &

    echo "[UP] $dir → localhost:$port  (PID $!)"
}

start_service pwn01 10001
start_service pwn02 10002
start_service pwn03 10003
start_service pwn04 10004
start_service pwn05 10005
start_service pwn06 10006
start_service pwn07 10007
start_service pwn08 10008

sleep 2
echo ""
echo "=== 서비스 상태 ==="
for port in 10001 10002 10003 10004 10005 10006 10007 10008; do
    if ss -tlnp 2>/dev/null | grep -q ":$port "; then
        echo "[UP]   $port"
    else
        echo "[DOWN] $port"
    fi
done
