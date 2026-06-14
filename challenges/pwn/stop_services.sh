#!/bin/bash
pkill -f "socat.*1000[0-8]" 2>/dev/null
echo "PWN 서비스 중지됨"
