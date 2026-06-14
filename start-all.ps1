# CTF 플랫폼 전체 시작 스크립트 — 관리자 권한 필요
param()

$log = "D:\ctf\logs\startup.log"
New-Item -ItemType Directory -Path "D:\ctf\logs" -Force | Out-Null

function Log($msg) {
    $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    "$ts  $msg" | Tee-Object -FilePath $log -Append | Out-Null
}

Log "=== CTF 전체 시작 ==="

# ── 1. WSL + Docker 컨테이너 ────────────────────────────────
Log "Docker 컨테이너 시작..."
wsl -d Ubuntu-22.04 -- bash -c "cd /mnt/d/ctf/challenges/web && docker compose up -d web01 web02 web03 web04 web05 web07 web08" 2>&1 | Out-Null
Start-Sleep -Seconds 8

# ── 2. WSL IP 취득 ─────────────────────────────────────────
$wslIp = (wsl -d Ubuntu-22.04 -- hostname -I 2>&1) -split '\s+' |
          Where-Object { $_ -match '^\d+\.\d+\.\d+\.\d+$' } |
          Select-Object -First 1
Log "WSL IP: $wslIp"

# ── 3. hosts 파일 업데이트 ─────────────────────────────────
$hostsPath = "C:\Windows\System32\drivers\etc\hosts"
$hosts = Get-Content $hostsPath
if ($hosts | Select-String "web\.kyctf\.local") {
    $hosts = $hosts -replace '^\s*[\d\.]+\s+web\.kyctf\.local.*', "$wslIp  web.kyctf.local"
} else {
    $hosts += "$wslIp  web.kyctf.local"
}
$hosts | Set-Content $hostsPath -Encoding UTF8
Log "hosts: web.kyctf.local -> $wslIp"

# ── 4. netsh portproxy (WSL→127.0.0.1, 포워더 대신) ────────
for ($i = 1; $i -le 8; $i++) {
    $port = 9000 + $i
    netsh interface portproxy delete v4tov4 listenport=$port listenaddress=127.0.0.1 2>$null
    netsh interface portproxy add    v4tov4 listenport=$port listenaddress=127.0.0.1 `
          connectport=$port connectaddress=$wslIp
}
Log "portproxy 등록 완료 (9001~9008)"

# ── 5. CTF Node.js 서버 ────────────────────────────────────
$p = New-Object System.Diagnostics.ProcessStartInfo
$p.FileName = "node"; $p.Arguments = "server.js"
$p.WorkingDirectory = "D:\ctf"
$p.WindowStyle = [System.Diagnostics.ProcessWindowStyle]::Hidden
$p.UseShellExecute = $true
[System.Diagnostics.Process]::Start($p) | Out-Null
Log "CTF 서버 시작"

# ── 6. Prometheus ──────────────────────────────────────────
$p = New-Object System.Diagnostics.ProcessStartInfo
$p.FileName = "C:\prometheus\prometheus.exe"
$p.Arguments = "--config.file=prometheus.yml"
$p.WorkingDirectory = "C:\prometheus"
$p.WindowStyle = [System.Diagnostics.ProcessWindowStyle]::Hidden
$p.UseShellExecute = $true
[System.Diagnostics.Process]::Start($p) | Out-Null
Log "Prometheus 시작"

# ── 7. Grafana ─────────────────────────────────────────────
$p = New-Object System.Diagnostics.ProcessStartInfo
$p.FileName = "C:\grafana\bin\grafana-server.exe"
$p.WorkingDirectory = "C:\grafana\bin"
$p.WindowStyle = [System.Diagnostics.ProcessWindowStyle]::Hidden
$p.UseShellExecute = $true
[System.Diagnostics.Process]::Start($p) | Out-Null
Log "Grafana 시작"

Log "=== 완료 ==="
