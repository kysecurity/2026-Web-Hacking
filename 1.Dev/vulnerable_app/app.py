from flask import Flask, request, render_template, session, redirect, url_for, flash
import sqlite3
import re

app = Flask(__name__)
app.secret_key = 'super_secret_key_for_hacking_lab'

def get_db_connection():
    conn = sqlite3.connect('db/database.db')
    conn.row_factory = sqlite3.Row
    return conn

@app.route('/')
def index():
    return redirect(url_for('shop'))

@app.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        username = request.form['username']
        password = request.form['lpw']
        
        conn = get_db_connection()
        cursor = conn.cursor()
        
        # SQL Injection Vulnerability remains
        # 가입 기간(age) 확인을 위해 julianday 사용
        query = f"SELECT *, (julianday('now') - julianday(created_at)) as age FROM users WHERE username = '{username}' AND password = '{password}'"
        print(f"[실행된 쿼리] {query}")
        
        cursor.execute(query)
        user = cursor.fetchone()
        
        if user:
            # 🚨 정책 반영: 관리자(admin)가 아니고 가입 후 30일이 경과했다면 자동 삭제
            if user['username'] != 'admin' and user['age'] > 30:
                conn.execute(f"DELETE FROM users WHERE id = {user['id']}")
                conn.commit()
                conn.close()
                return render_template('login.html', error="가입 후 30일이 경과하여 계정이 자동 삭제되었습니다. 다시 가입해주세요.")
            
            conn.close()
            session['user_id'] = user['id']
            session['username'] = user['username']
            # 세션 유지 옵션 제거 (브라우저 종료 시 로그아웃)
            session.permanent = False
            return redirect(url_for('shop'))
        else:
            conn.close()
            return render_template('login.html', error="아이디나 비밀번호가 틀렸습니다.")
            
    return render_template('login.html')

@app.route('/register', methods=['GET', 'POST'])
def register():
    if request.method == 'POST':
        username = request.form['username']
        password = request.form['password']
        name = request.form.get('name', '')
        address_main = request.form.get('address_main', '')
        address_detail = request.form.get('address_detail', '')
        phone1 = request.form.get('phone1', '')
        phone2 = request.form.get('phone2', '')
        phone3 = request.form.get('phone3', '')
        phone = f"{phone1}-{phone2}-{phone3}" if phone1 and phone2 and phone3 else ""
        email = request.form.get('email', '')

        # 🚨 비밀번호 정책 서버사이드 검증
        types_count = 0
        if re.search(r'[A-Za-z]', password): types_count += 1
        if re.search(r'[0-9]', password): types_count += 1
        if re.search(r'[^A-Za-z0-9\s]', password): types_count += 1 # 공백 제외 모든 특수문자 가능 (또는 단순 [^A-Za-z0-9])

        if len(password) < 8 or types_count < 2:
            return render_template('register.html', error="비밀번호는 영문 대소문자/숫자/특수문자 중 2가지 이상 조합, 8자 이상이어야 합니다.")

        conn = get_db_connection()
        try:
            conn.execute('INSERT INTO users (username, password, name, address_main, address_detail, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)', 
                         (username, password, name, address_main, address_detail, phone, email))
            conn.commit()
            
            # 회원가입 완료 후 자동 로그인 (정보를 저장)
            user = conn.execute("SELECT * FROM users WHERE username = ? AND password = ?", (username, password)).fetchone()
            if user:
                session.permanent = True
                session['user_id'] = user['id']
                session['username'] = user['username']
                return redirect(url_for('shop'))
                
            return redirect(url_for('login'))
        except sqlite3.Error:
            return render_template('register.html', error="회원가입 실패 (DB 에러)")
        finally:
            conn.close()
    return render_template('register.html')

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('shop'))

@app.route('/shop')
def shop():
    search_query = request.args.get('search', '')
    conn = get_db_connection()
    
    if search_query:
        products = conn.execute('SELECT * FROM products WHERE name LIKE ?', ('%' + search_query + '%',)).fetchall()
    else:
        products = conn.execute('SELECT * FROM products').fetchall()
    conn.close()
    
    return render_template('shop.html', products=products, search_query=search_query)

@app.route('/product/<int:id>')
def product(id):
    conn = get_db_connection()
    product = conn.execute('SELECT * FROM products WHERE id = ?', (id,)).fetchone()
    conn.close()
    
    if product is None:
        return "상품을 찾을 수 없습니다.", 404
        
    return render_template('detail.html', product=product)

@app.route('/buy', methods=['POST'])
def buy():
    product_id = request.form.get('product_id')
    client_price = request.form.get('price') 
    
    return f"""
        <h1>결제 성공!</h1>
        <p>상품 번호: {product_id}</p>
        <p>결제된 금액: <strong>{client_price}원</strong></p>
        <p><a href='/shop'>쇼핑몰로 돌아가기</a></p>
    """

@app.route('/cart')
def cart():
    # 🚨 취약점 C: IDOR (Insecure Direct Object Reference)
    # URL의 ?user_id=X 파라미터를 통해 타인의 장바구니 조회 가능
    vuln_user_id = request.args.get('user_id')
    
    if vuln_user_id:
        target_user_id = vuln_user_id
    elif 'user_id' in session:
        target_user_id = session['user_id']
    else:
        return redirect(url_for('login'))

    conn = get_db_connection()
    items = conn.execute('''
        SELECT c.id as cart_id, p.id as product_id, p.name, c.price, p.image_url, c.quantity, c.selected_option 
        FROM carts c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ''', (target_user_id,)).fetchall()
    conn.close()
    
    return render_template('cart.html', items=items, displayed_user_id=target_user_id)

@app.route('/api/cart/add', methods=['POST'])
def add_to_cart():
    if 'user_id' not in session:
        return redirect(url_for('login'))
        
    product_id = request.form.get('product_id')
    quantity = int(request.form.get('quantity', 1))
    option = request.form.get('option', '기본')
    price_tamper = request.form.get('price')
    user_id = session['user_id']
    
    conn = get_db_connection()
    
    # 🚨 취약점: 프론트엔드에서 넘어온 price 값을 묻지도 따지지도 않고 그대로 사용 (Parameter Tampering)
    if price_tamper:
        final_price = int(price_tamper)
    else:
        p = conn.execute('SELECT price FROM products WHERE id = ?', (product_id,)).fetchone()
        final_price = p['price'] if p else 0

    existing = conn.execute('SELECT id, quantity FROM carts WHERE user_id = ? AND product_id = ? AND selected_option = ?', (user_id, product_id, option)).fetchone()
    if existing:
        conn.execute('UPDATE carts SET quantity = ?, price = ? WHERE id = ?', (existing['quantity'] + quantity, final_price, existing['id']))
    else:
        conn.execute('INSERT INTO carts (user_id, product_id, quantity, selected_option, price) VALUES (?, ?, ?, ?, ?)', (user_id, product_id, quantity, option, final_price))
    conn.commit()
    conn.close()
    
    return redirect(url_for('cart'))

@app.route('/api/cart/delete/<int:cart_id>', methods=['POST'])
def delete_cart_item(cart_id):
    if 'user_id' not in session:
        return redirect(url_for('login'))
        
    conn = get_db_connection()
    # 🚨 취약점: IDOR (Insecure Direct Object Reference) - 장바구니 삭제 권한 우회
    # 데이터베이스 삭제 시 현재 로그인된 user_id와 장바구니 주인이 일치하는지 검수하지 않음
    # 공격자가 cart_id 숫자만 맞춰서 넘기면 다른 사람의 장바구니 항목도 삭제 가능!
    conn.execute('DELETE FROM carts WHERE id = ?', (cart_id,))
    conn.commit()
    conn.close()
    
    return redirect(url_for('cart'))

# ================= Checkout Routes =================
@app.route('/checkout', methods=['GET', 'POST'])
def checkout():
    if 'user_id' not in session:
        return redirect(url_for('login'))
        
    user_id = session['user_id']
    conn = get_db_connection()
    
    if request.method == 'POST':
        receiver_name = request.form.get('receiver_name')
        shipping_address = request.form.get('shipping_address')
        phone = request.form.get('phone')
        payment_method = request.form.get('payment_method')
        card_number = request.form.get('card_number', '')  # 🚨 취약점: 평문 저장
        
        # Calculate total
        items = conn.execute('SELECT price, quantity FROM carts WHERE user_id = ?', (user_id,)).fetchall()
        total_amount = sum(item['price'] * item['quantity'] for item in items)
        
        if total_amount > 0:
            # Save order
            conn.execute('''
                INSERT INTO orders (user_id, receiver_name, shipping_address, phone, payment_method, card_number, total_amount)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ''', (user_id, receiver_name, shipping_address, phone, payment_method, card_number, total_amount))
            
            # Clear cart
            conn.execute('DELETE FROM carts WHERE user_id = ?', (user_id,))
            conn.commit()
            
        conn.close()
        return redirect(url_for('checkout_success'))
        
    # GET request
    items = conn.execute('SELECT price, quantity FROM carts WHERE user_id = ?', (user_id,)).fetchall()
    total_amount = sum(item['price'] * item['quantity'] for item in items)
    conn.close()
    
    if total_amount == 0:
        return "<script>alert('장바구니가 비어 있습니다.'); history.back();</script>"
        
    return render_template('checkout.html', total_amount=total_amount)

@app.route('/checkout/success')
def checkout_success():
    return render_template('checkout_success.html')

# ================= Community Routes =================
@app.route('/notice')
def notice():
    conn = get_db_connection()
    notices = conn.execute('SELECT * FROM notices ORDER BY id DESC').fetchall()
    conn.close()
    return render_template('notice.html', notices=notices)

@app.route('/notice/write', methods=['GET', 'POST'])
def notice_write():
    if session.get('username') != '21501010':
        return "<script>alert('권한이 없습니다.'); history.back();</script>"
        
    if request.method == 'POST':
        title = request.form['title']
        content = request.form['content']
        
        conn = get_db_connection()
        conn.execute('INSERT INTO notices (title, content) VALUES (?, ?)', (title, content))
        conn.commit()
        conn.close()
        return redirect(url_for('notice'))
        
    return render_template('notice_write.html')

@app.route('/notice/edit/<int:n_id>', methods=['GET', 'POST'])
def notice_edit(n_id):
    if session.get('username') != '21501010':
        return "<script>alert('권한이 없습니다.'); history.back();</script>"
        
    conn = get_db_connection()
    if request.method == 'POST':
        title = request.form['title']
        content = request.form['content']
        conn.execute('UPDATE notices SET title = ?, content = ? WHERE id = ?', (title, content, n_id))
        conn.commit()
        conn.close()
        return redirect(url_for('notice_view', n_id=n_id))
    
    notice_data = conn.execute('SELECT * FROM notices WHERE id = ?', (n_id,)).fetchone()
    conn.close()
    if notice_data is None:
        return "Not found", 404
    return render_template('notice_edit.html', notice=notice_data)

@app.route('/notice/delete/<int:n_id>', methods=['GET', 'POST'])
def notice_delete(n_id):
    if session.get('username') != '21501010':
        return "<script>alert('권한이 없습니다.'); history.back();</script>"
        
    conn = get_db_connection()
    conn.execute('DELETE FROM notices WHERE id = ?', (n_id,))
    conn.commit()
    conn.close()
    return redirect(url_for('notice'))

@app.route('/notice/view/<int:n_id>')
def notice_view(n_id):
    conn = get_db_connection()
    notice_data = conn.execute('SELECT * FROM notices WHERE id = ?', (n_id,)).fetchone()
    conn.close()
    if notice_data is None:
        return "Not found", 404
    return render_template('notice_view.html', notice=notice_data)

@app.route('/faq')
def faq():
    return render_template('faq.html')

@app.route('/qna')
def qna():
    conn = get_db_connection()
    questions = conn.execute('SELECT * FROM qna ORDER BY id DESC').fetchall()
    conn.close()
    return render_template('qna.html', questions=questions)

@app.route('/qna/write', methods=['GET', 'POST'])
def qna_write():
    if request.method == 'POST':
        title = request.form['title']
        content = request.form['content']
        author = session.get('username', '비회원')
        
        conn = get_db_connection()
        conn.execute('INSERT INTO qna (author, title, content) VALUES (?, ?, ?)', (author, title, content))
        conn.commit()
        conn.close()
        return redirect(url_for('qna'))
        
    return render_template('qna_write.html')

@app.route('/qna/view/<int:q_id>')
def qna_view(q_id):
    conn = get_db_connection()
    q = conn.execute('SELECT * FROM qna WHERE id = ?', (q_id,)).fetchone()
    
    # 해당 질문에 대한 답변들(댓글) 가져오기
    replies = conn.execute('SELECT * FROM qna_replies WHERE qna_id = ? ORDER BY id ASC', (q_id,)).fetchall()
    
    conn.close()
    if q is None:
        return "Not found", 404
    return render_template('qna_view.html', q=q, replies=replies)

@app.route('/qna/reply/<int:q_id>', methods=['POST'])
def qna_reply(q_id):
    # 오직 21501010 계정만 답변 가능
    if session.get('username') != '21501010':
        return "<script>alert('권한이 없습니다 (관리자전용).'); history.back();</script>"
        
    content = request.form.get('content')
    author = session.get('username', '관리자')
    
    if content:
        conn = get_db_connection()
        conn.execute('INSERT INTO qna_replies (qna_id, author, content) VALUES (?, ?, ?)', (q_id, author, content))
        conn.commit()
        conn.close()
    
    return redirect(url_for('qna_view', q_id=q_id))

# ================= Admin Routes =================
@app.route('/admin/users')
def admin_users():
    if session.get('username') != '21501010':
        return "<script>alert('관리자 전용 페이지입니다.'); history.back();</script>"
    
    conn = get_db_connection()
    users = conn.execute('SELECT * FROM users ORDER BY id DESC').fetchall()
    conn.close()
    return render_template('admin_dashboard.html', users=users)

@app.route('/admin/orders')
def admin_orders():
    if session.get('username') != '21501010':
        return "<script>alert('관리자 전용 페이지입니다.'); history.back();</script>"
    
    conn = get_db_connection()
    # Fetch orders with username from users table using simple JOIN
    orders = conn.execute('''
        SELECT orders.*, users.username 
        FROM orders 
        LEFT JOIN users ON orders.user_id = users.id 
        ORDER BY orders.id DESC
    ''').fetchall()
    conn.close()
    return render_template('admin_orders.html', orders=orders)

@app.route('/admin/users/delete/<int:user_id>', methods=['GET', 'POST'])
def admin_user_delete(user_id):
    if session.get('username') != '21501010':
        return "<script>alert('관리자 전용 페이지입니다.'); history.back();</script>"
        
    conn = get_db_connection()
    user_to_delete = conn.execute('SELECT username FROM users WHERE id = ?', (user_id,)).fetchone()
    
    if user_to_delete and user_to_delete['username'] not in ['admin', '21501010']:
        conn.execute('DELETE FROM users WHERE id = ?', (user_id,))
        conn.commit()
    conn.close()
    return redirect(url_for('admin_users'))

@app.route('/admin/users/edit/<int:user_id>', methods=['GET', 'POST'])
def admin_user_edit(user_id):
    if session.get('username') != '21501010':
        return "<script>alert('관리자 전용 페이지입니다.'); history.back();</script>"
        
    conn = get_db_connection()
    if request.method == 'POST':
        username = request.form.get('username')
        password = request.form.get('password')
        name = request.form.get('name')
        address_main = request.form.get('address_main')
        address_detail = request.form.get('address_detail')
        phone = request.form.get('phone')
        email = request.form.get('email')
        
        conn.execute('''
            UPDATE users 
            SET username = ?, password = ?, name = ?, address_main = ?, address_detail = ?, phone = ?, email = ?
            WHERE id = ?
        ''', (username, password, name, address_main, address_detail, phone, email, user_id))
        conn.commit()
        conn.close()
        return redirect(url_for('admin_users'))
        
    user_data = conn.execute('SELECT * FROM users WHERE id = ?', (user_id,)).fetchone()
    conn.close()
    if user_data is None:
        return "Not found", 404
    return render_template('admin_user_edit.html', u=user_data)

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)

