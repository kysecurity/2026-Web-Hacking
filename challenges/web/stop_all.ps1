# WEB 챌린지 서버 전체 종료
Write-Host "=== WEB 챌린지 서버 종료 ===" -ForegroundColor Cyan

$ports = @(9001, 9002, 9003, 9004, 9005, 9006, 9007, 9008)

foreach ($port in $ports) {
    $conn = Get-NetTCPConnection -LocalPort $port -ErrorAction SilentlyContinue
    if ($conn) {
        $pid = $conn.OwningProcess
        $proc = Get-Process -Id $pid -ErrorAction SilentlyContinue
        if ($proc) {
            Stop-Process -Id $pid -Force
            Write-Host "[+] 포트 $port 종료 (PID: $pid, $($proc.Name))" -ForegroundColor Green
        }
    } else {
        Write-Host "[-] 포트 $port: 실행 중 아님" -ForegroundColor Gray
    }
}

Write-Host "완료." -ForegroundColor Cyan
