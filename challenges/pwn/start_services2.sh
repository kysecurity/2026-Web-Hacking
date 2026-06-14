#!/bin/bash
cd /mnt/d/ctf/challenges/pwn

pkill -f "socat.*1000" 2>/dev/null || true
sleep 1

for num in 01 02 03 04 05 06 07 08; do
    port=$((10000 + 10#$num))
    binary="/mnt/d/ctf/challenges/pwn/pwn${num}/vuln"
    if [ -f "$binary" ]; then
        nohup socat TCP-LISTEN:${port},reuseaddr,fork EXEC:"${binary}",pty,stderr > /tmp/pwn${num}.log 2>&1 &
        echo "Started pwn${num} on port ${port}"
    fi
done

sleep 2
ss -tlnp | grep -E "1000[1-8]" | awk '{print $4}' | sort
echo "Done"
