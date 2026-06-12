<?php
// ============================================================
//  미누 kit 경량 SMTP 메일러 (외부 라이브러리 불필요)
// ============================================================

class Mailer {

    private string $host;
    private int    $port;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private string $encryption; // 'tls' | 'ssl' | ''
    /** @var resource|null */
    private $socket = null;
    private string $lastError = '';

    public function __construct() {
        $this->host       = SMTP_HOST;
        $this->port       = SMTP_PORT;
        $this->username   = SMTP_USER;
        $this->password   = SMTP_PASS;
        $this->fromEmail  = SMTP_FROM_EMAIL;
        $this->fromName   = SMTP_FROM_NAME;
        $this->encryption = strtolower(SMTP_ENCRYPTION); // 'tls', 'ssl', ''
    }

    // --------------------------------------------------------
    // 외부 호출용 메서드
    // --------------------------------------------------------
    public function send(string $to, string $subject, string $htmlBody): bool {
        try {
            if (!$this->connect()) return false;
            if (!$this->authenticate()) { $this->quit(); return false; }

            $result = $this->sendMail($to, $subject, $htmlBody);
            $this->quit();
            return $result;
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log('[Mailer] Exception: ' . $e->getMessage());
            return false;
        }
    }

    public function getLastError(): string { return $this->lastError; }

    // --------------------------------------------------------
    // 내부 구현
    // --------------------------------------------------------
    private function connect(): bool {
        $addr = ($this->encryption === 'ssl')
            ? "ssl://{$this->host}:{$this->port}"
            : "tcp://{$this->host}:{$this->port}";

        $errno = 0; $errstr = '';
        $this->socket = @stream_socket_client($addr, $errno, $errstr, 15);
        if (!$this->socket) {
            $this->lastError = "SMTP 연결 실패: $errstr ($errno)";
            error_log('[Mailer] ' . $this->lastError);
            return false;
        }
        stream_set_timeout($this->socket, 15);

        $resp = $this->read();
        if (!$this->isOk($resp, '220')) {
            $this->lastError = "SMTP 서버 응답 오류: $resp";
            return false;
        }

        // EHLO
        $this->write("EHLO " . gethostname());
        $ehlo = $this->read();

        // STARTTLS
        if ($this->encryption === 'tls') {
            $this->write("STARTTLS");
            $resp = $this->read();
            if (!$this->isOk($resp, '220')) {
                $this->lastError = "STARTTLS 실패: $resp";
                return false;
            }
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $this->lastError = "TLS 핸드셰이크 실패";
                return false;
            }
            // EHLO 재전송
            $this->write("EHLO " . gethostname());
            $this->read();
        }

        return true;
    }

    private function authenticate(): bool {
        $this->write("AUTH LOGIN");
        $resp = $this->read();
        if (!$this->isOk($resp, '334')) {
            $this->lastError = "AUTH 시작 실패: $resp";
            return false;
        }

        $this->write(base64_encode($this->username));
        $resp = $this->read();
        if (!$this->isOk($resp, '334')) {
            $this->lastError = "사용자명 전송 실패: $resp";
            return false;
        }

        $this->write(base64_encode($this->password));
        $resp = $this->read();
        if (!$this->isOk($resp, '235')) {
            $this->lastError = "SMTP 인증 실패 (비밀번호 오류 또는 앱 비밀번호 필요): $resp";
            return false;
        }
        return true;
    }

    private function sendMail(string $to, string $subject, string $htmlBody): bool {
        // MAIL FROM
        $this->write("MAIL FROM:<{$this->fromEmail}>");
        $resp = $this->read();
        if (!$this->isOk($resp, '250')) { $this->lastError = "MAIL FROM 오류: $resp"; return false; }

        // RCPT TO
        $this->write("RCPT TO:<{$to}>");
        $resp = $this->read();
        if (!$this->isOk($resp, '250') && !$this->isOk($resp, '251')) {
            $this->lastError = "RCPT TO 오류: $resp"; return false;
        }

        // DATA
        $this->write("DATA");
        $resp = $this->read();
        if (!$this->isOk($resp, '354')) { $this->lastError = "DATA 오류: $resp"; return false; }

        // 헤더 + 본문
        $boundary = md5(uniqid());
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromEncoded    = '=?UTF-8?B?' . base64_encode($this->fromName) . '?=';
        $date = date('r');

        $message  = "Date: $date\r\n";
        $message .= "From: {$fromEncoded} <{$this->fromEmail}>\r\n";
        $message .= "To: <{$to}>\r\n";
        $message .= "Subject: $encodedSubject\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
        $message .= "\r\n";
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode(strip_tags($htmlBody))) . "\r\n";
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($htmlBody)) . "\r\n";
        $message .= "--{$boundary}--\r\n";
        $message .= ".";

        $this->write($message);
        $resp = $this->read();
        if (!$this->isOk($resp, '250')) { $this->lastError = "메일 전송 실패: $resp"; return false; }

        return true;
    }

    private function quit(): void {
        if ($this->socket) {
            $this->write("QUIT");
            $this->read();
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function write(string $data): void {
        if ($this->socket) fwrite($this->socket, $data . "\r\n");
    }

    private function read(): string {
        $response = '';
        while ($line = fgets($this->socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break; // 마지막 줄
        }
        return rtrim($response);
    }

    private function isOk(string $response, string $code): bool {
        return strpos($response, $code) === 0;
    }
}

// --------------------------------------------------------
//  비밀번호 재설정 이메일 HTML 템플릿
// --------------------------------------------------------
function buildResetEmailHtml(string $username, string $code, int $minutes = 10): string {
    $siteName = defined('SITE_NAME') ? SITE_NAME : '미누 kit';
    return <<<HTML
<!DOCTYPE html>
<html lang="ko">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:'Apple SD Gothic Neo',Malgun Gothic,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:30px 0;">
  <tr><td align="center">
    <table width="520" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
      <!-- 헤더 -->
      <tr>
        <td style="background:linear-gradient(135deg,#28a745,#20c997);padding:32px 40px;text-align:center;">
          <div style="font-size:32px;">🥗</div>
          <h1 style="color:#fff;margin:8px 0 0;font-size:22px;font-weight:700;">{$siteName}</h1>
          <p style="color:rgba(255,255,255,.85);margin:4px 0 0;font-size:13px;">밀키트 쇼핑몰</p>
        </td>
      </tr>
      <!-- 본문 -->
      <tr>
        <td style="padding:36px 40px;">
          <h2 style="margin:0 0 8px;font-size:20px;color:#1a1a1a;">비밀번호 재설정 인증코드</h2>
          <p style="margin:0 0 24px;color:#555;font-size:14px;line-height:1.6;">
            안녕하세요, <strong>{$username}</strong>님.<br>
            아래 인증코드를 입력하여 비밀번호를 재설정하세요.
          </p>

          <!-- 인증코드 박스 -->
          <div style="background:#f0faf4;border:2px solid #28a745;border-radius:10px;padding:24px;text-align:center;margin:0 0 24px;">
            <p style="margin:0 0 6px;font-size:12px;color:#666;letter-spacing:1px;text-transform:uppercase;">인증코드</p>
            <div style="font-size:40px;font-weight:800;letter-spacing:10px;color:#28a745;font-family:monospace;">{$code}</div>
            <p style="margin:8px 0 0;font-size:12px;color:#888;">유효 시간: {$minutes}분</p>
          </div>

          <div style="background:#fff8e1;border-left:4px solid #ffc107;border-radius:4px;padding:12px 16px;margin:0 0 24px;">
            <p style="margin:0;font-size:13px;color:#5d4037;line-height:1.5;">
              ⚠️ 본인이 요청하지 않은 경우 이 이메일을 무시하세요.<br>
              인증코드는 타인과 절대 공유하지 마세요.
            </p>
          </div>
        </td>
      </tr>
      <!-- 푸터 -->
      <tr>
        <td style="background:#f9f9f9;padding:16px 40px;border-top:1px solid #eee;text-align:center;">
          <p style="margin:0;font-size:12px;color:#aaa;">&copy; {$siteName} · 본 메일은 발신 전용입니다.</p>
        </td>
      </tr>
    </table>
  </td></tr>
</table>
</body>
</html>
HTML;
}
