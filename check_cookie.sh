#!/bin/bash
echo "=== 12. 세션 쿠키 보안 속성 ==="

# 1단계: GET으로 CSRF 토큰 획득
curl -ks -c /tmp/ctf_jar.txt "https://127.0.0.1:3443/auth/login" -o /tmp/ctf_login.html
CSRF=$(grep -oP 'name="_csrf" value="\K[^"]+' /tmp/ctf_login.html 2>/dev/null || echo "")
echo "  CSRF: ${CSRF:0:20}..."

# 2단계: POST 로그인 (헤더 캡처)
curl -ks -D /tmp/ctf_headers.txt \
  -b /tmp/ctf_jar.txt -c /tmp/ctf_jar.txt \
  -X POST "https://127.0.0.1:3443/auth/login" \
  -d "username=v3operator&password=test1234&_csrf=${CSRF}" \
  -o /dev/null

echo "  응답 헤더에서 Set-Cookie:"
grep -i "set-cookie" /tmp/ctf_headers.txt | head -5

echo ""
echo "  보안 속성 분석:"
COOKIE=$(grep -i "set-cookie" /tmp/ctf_headers.txt)
[[ "$COOKIE" =~ HttpOnly ]]  && echo "    HttpOnly  : OK" || echo "    HttpOnly  : MISSING"
[[ "$COOKIE" =~ Secure ]]    && echo "    Secure    : OK" || echo "    Secure    : MISSING"
[[ "$COOKIE" =~ SameSite ]]  && echo "    SameSite  : OK" || echo "    SameSite  : MISSING"
[[ "$COOKIE" =~ ctf.sid ]]   && echo "    Name(ctf.sid): OK" || echo "    Name(ctf.sid): MISSING"
