#!/bin/bash
# PWN 서비스 시작 (socat으로 각 바이너리를 네트워크에 노출)
# WSL에서 실행: bash start_services.sh

BASE="$(cd "$(dirname "$0")" && pwd)"

declare -A SERVICES=(
    ["pwn01"]="10001"
    ["pwn02"]="10002"
    ["pwn03"]="10003"
    ["pwn04"]="10004"
    ["pwn05"]="10005"
    ["pwn06"]="10006"
    ["pwn07"]="10007"
    ["pwn08"]="10008"
)

# 기존 서비스 종료
pkill -f "socat.*1000[0-8]" 2>/dev/null || true
sleep 1

echo "=== PWN 서비스 시작 ==="
for chal in "${!SERVICES[@]}"; do
    PORT="${SERVICES[$chal]}"
    BINARY="$BASE/$chal/vuln"
    FLAGFILE="$BASE/$chal/flag.txt"

    if [ ! -f "$BINARY" ]; then
        echo "[SKIP] $chal: 바이너리 없음"
        continue
    fi

    # socat으로 TCP 리스닝
    socat TCP-LISTEN:$PORT,reuseaddr,fork \
        EXEC:"$BINARY",pty,stderr,setsid,sigint,sighup &

    echo "[UP] $chal → tcp:0.0.0.0:$PORT"
done

echo ""
echo "접속: nc localhost <port>"
echo "예시: nc localhost 10001"
wait
