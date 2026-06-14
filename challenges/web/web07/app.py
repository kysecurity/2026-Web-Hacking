import os, time, base64
from flask import Flask, request, render_template_string, jsonify
from cryptography.hazmat.primitives import serialization
from cryptography.hazmat.primitives.asymmetric import rsa
import jwt

app = Flask(__name__)

FLAG = "FLAG{jwt_rs256_hs256_4lg_c0nfus10n_publ1c_k3y}"

# RSA 키 페어 생성 (컨테이너 최초 시작 시 1회)
KEY_DIR = '/app/keys'
os.makedirs(KEY_DIR, exist_ok=True)
PRIV_PATH = f'{KEY_DIR}/private.pem'
PUB_PATH  = f'{KEY_DIR}/public.pem'

if not os.path.exists(PRIV_PATH):
    priv = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    with open(PRIV_PATH, 'wb') as f:
        f.write(priv.private_bytes(
            serialization.Encoding.PEM,
            serialization.PrivateFormat.TraditionalOpenSSL,
            serialization.NoEncryption()
        ))
    with open(PUB_PATH, 'wb') as f:
        f.write(priv.public_key().public_bytes(
            serialization.Encoding.PEM,
            serialization.PublicFormat.SubjectPublicKeyInfo
        ))

with open(PRIV_PATH) as f: PRIVATE_KEY = f.read()
with open(PUB_PATH)  as f: PUBLIC_KEY  = f.read()

STYLE = """
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; }
.navbar { background: #1e293b; border-bottom: 1px solid #334155; padding: .8rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.brand { color: #38bdf8; font-weight: 700; font-size: 1rem; font-family: monospace; }
.container { max-width: 820px; margin: 2.5rem auto; padding: 0 1.5rem; }
.card { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 2rem; margin-bottom: 1.5rem; }
.card h2 { color: #f1f5f9; margin-bottom: .5rem; font-size: 1.1rem; }
.card p { color: #94a3b8; line-height: 1.6; font-size: .9rem; margin-bottom: .6rem; }
.endpoint { display: flex; align-items: center; gap: .8rem; padding: .7rem 1rem; background: #0f172a; border-radius: 6px; margin-bottom: .7rem; font-family: monospace; font-size: .85rem; }
.method { padding: .25rem .6rem; border-radius: 4px; font-size: .75rem; font-weight: 700; }
.get { background: rgba(59,130,246,.2); color: #93c5fd; }
.post { background: rgba(34,197,94,.2); color: #86efac; }
.path { color: #e2e8f0; }
.desc { color: #64748b; font-size: .8rem; margin-left: auto; }
.token-box { background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 1.2rem; font-family: monospace; font-size: .78rem; color: #7dd3fc; word-break: break-all; margin-top: .8rem; }
.flag-box { background: rgba(34,197,94,.08); border: 1px solid rgba(34,197,94,.3); border-radius: 8px; padding: 1.2rem; font-family: monospace; font-size: 1rem; color: #4ade80; margin-top: 1rem; word-break: break-all; }
input[type=text] { width: 100%; padding: .6rem .9rem; background: #0f172a; border: 1px solid #334155; border-radius: 6px; color: #e2e8f0; font-family: monospace; font-size: .85rem; margin-bottom: .8rem; }
.btn { padding: .6rem 1.4rem; background: #0284c7; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: .9rem; }
.btn:hover { background: #0369a1; }
footer { text-align: center; color: #475569; font-size: .78rem; padding: 2rem; }
</style>
"""

@app.route('/')
def index():
    return render_template_string(STYLE + """
<div class="navbar"><span class="brand">// AuthAPI v2.1</span><span style="color:#475569;font-size:.82rem">JWT Authentication Service</span></div>
<div class="container">
  <div class="card">
    <h2>📡 API 엔드포인트</h2>
    <p>JWT 기반 인증 API입니다. 아래 엔드포인트를 사용하세요.</p>
    <div class="endpoint"><span class="method post">POST</span><span class="path">/api/login</span><span class="desc">로그인 → JWT 발급 (RS256)</span></div>
    <div class="endpoint"><span class="method get">GET</span><span class="path">/api/pubkey</span><span class="desc">서버 공개키 조회</span></div>
    <div class="endpoint"><span class="method get">GET</span><span class="path">/api/me</span><span class="desc">내 정보 조회 (인증 필요)</span></div>
    <div class="endpoint"><span class="method get">GET</span><span class="path">/api/admin</span><span class="desc">관리자 전용 (role=admin)</span></div>
  </div>
  <div class="card">
    <h2>🔑 테스트 계정</h2>
    <p>username: <code style="color:#7dd3fc">guest</code> / password: <code style="color:#7dd3fc">guestpass</code></p>
  </div>
  <div class="card">
    <h2>💡 사용 예시</h2>
    <p>curl을 이용한 로그인 및 API 호출:</p>
    <div class="token-box">
# 로그인<br>
curl -X POST http://host:9007/api/login \\<br>
&nbsp;&nbsp;-H "Content-Type: application/json" \\<br>
&nbsp;&nbsp;-d '{"username":"guest","password":"guestpass"}'<br><br>
# API 호출<br>
curl http://host:9007/api/me \\<br>
&nbsp;&nbsp;-H "Authorization: Bearer &lt;token&gt;"
    </div>
  </div>
</div>
<footer>AuthAPI &mdash; Powered by JWT RS256</footer>
""")

@app.route('/api/login', methods=['POST'])
def api_login():
    data = request.get_json(silent=True) or {}
    username = data.get('username', '')
    password = data.get('password', '')
    users = {'guest': 'guestpass', 'user1': 'pass1234'}
    if username in users and users[username] == password:
        token = jwt.encode(
            {'username': username, 'role': 'user'},
            PRIVATE_KEY,
            algorithm='RS256'
        )
        return jsonify({'token': token, 'algorithm': 'RS256'})
    return jsonify({'error': 'Invalid credentials'}), 401

@app.route('/api/pubkey')
def api_pubkey():
    # 서버 공개키 노출 (일반적인 JWKS 엔드포인트 대신 PEM 직접 반환)
    return PUBLIC_KEY, 200, {'Content-Type': 'text/plain'}

@app.route('/api/me')
def api_me():
    payload = verify_token()
    if payload is None:
        return jsonify({'error': 'Invalid or missing token'}), 401
    return jsonify({'username': payload.get('username'), 'role': payload.get('role')})

@app.route('/api/admin')
def api_admin():
    payload = verify_token()
    if payload is None:
        return jsonify({'error': 'Invalid or missing token'}), 401
    if payload.get('role') != 'admin':
        return jsonify({'error': 'Admin only', 'your_role': payload.get('role')}), 403
    return jsonify({'message': '관리자 접근 성공', 'flag': FLAG})

def _b64url_decode(s):
    s += '=' * (-len(s) % 4)
    return base64.urlsafe_b64decode(s)

def verify_token():
    """
    ⚠️ 취약점: RS256과 HS256 모두 허용
    HS256 검증 시 공개키(PUBLIC_KEY)를 HMAC secret으로 직접 사용
    → 공격자가 공개키로 HS256 서명하면 검증 통과
    """
    import hmac as _hmac, hashlib as _hashlib, json as _json
    auth = request.headers.get('Authorization', '')
    if not auth.startswith('Bearer '):
        return None
    token = auth[7:]
    parts = token.split('.')
    if len(parts) != 3:
        return None
    try:
        header  = _json.loads(_b64url_decode(parts[0]))
        payload = _json.loads(_b64url_decode(parts[1]))
        alg = header.get('alg', '')
        if alg == 'RS256':
            return jwt.decode(token, PUBLIC_KEY, algorithms=['RS256'])
        elif alg == 'HS256':
            # ⚠️ 취약: 공개키(PEM 문자열)를 HMAC-SHA256 비밀키로 사용
            secret = PUBLIC_KEY.encode()
            signing_input = f'{parts[0]}.{parts[1]}'.encode()
            expected = _hmac.new(secret, signing_input, _hashlib.sha256).digest()
            actual   = _b64url_decode(parts[2])
            if _hmac.compare_digest(expected, actual):
                return payload
    except Exception:
        pass
    return None

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=9007)
