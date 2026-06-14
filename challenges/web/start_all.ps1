# WEB 챌린지 서버 전체 시작 스크립트
# 실행: PowerShell -ExecutionPolicy Bypass -File start_all.ps1

$BASE = Split-Path -Parent $MyInvocation.MyCommand.Path

Write-Host "=== WEB 챌린지 서버 시작 ===" -ForegroundColor Cyan

# 의존성 설치 확인
Write-Host "[*] 패키지 설치 중..." -ForegroundColor Yellow
pip install -r "$BASE\requirements_all.txt" -q

$challenges = @(
    @{ dir="web01"; port=9001; name="[WEB-01] 로봇의 비밀" },
    @{ dir="web02"; port=9002; name="[WEB-02] 소스를 보라" },
    @{ dir="web03"; port=9003; name="[WEB-03] 쿠키 조작" },
    @{ dir="web04"; port=9004; name="[WEB-04] SQL 인젝션" },
    @{ dir="web05"; port=9005; name="[WEB-05] IDOR" },
    @{ dir="web06"; port=9006; name="[WEB-06] Pickle 역직렬화" },
    @{ dir="web07"; port=9007; name="[WEB-07] JWT 혼용 공격" },
    @{ dir="web08"; port=9008; name="[WEB-08] SSTI + WAF 우회" }
)

foreach ($c in $challenges) {
    $appPath = "$BASE\$($c.dir)\app.py"
    if (Test-Path $appPath) {
        $job = Start-Process python -ArgumentList $appPath `
               -WorkingDirectory "$BASE\$($c.dir)" `
               -PassThru -WindowStyle Hidden
        Write-Host "[+] $($c.name) → http://localhost:$($c.port)  (PID: $($job.Id))" -ForegroundColor Green
    } else {
        Write-Host "[-] $($c.name): app.py 없음 ($appPath)" -ForegroundColor Red
    }
}

Write-Host ""
Write-Host "=== 모든 서버 시작 완료 ===" -ForegroundColor Cyan
Write-Host "종료하려면 stop_all.ps1 을 실행하거나 프로세스를 직접 종료하세요."
