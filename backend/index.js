// 필요한 모듈 임포트
const express = require('express');
const bodyParser = require('body-parser');
const cors = require('cors');
const helmet = require('helmet');
const bcrypt = require('bcrypt');
const { body, validationResult } = require('express-validator');
const path = require('path');
const morgan = require('morgan');
const logger = require('./config/logger');
const db = require('./config/db'); // 데이터베이스 연결 설정

const app = express();
const PORT = process.env.PORT || 3001; // 3001번 포트 사용 (Windows 권한 불필요)

// 미들웨어 설정
app.use(helmet({
    contentSecurityPolicy: false, // 외부 이미지 및 폰트 허용을 위해 비활성화
}));
app.use(cors()); // 교차 출처 리소스 공유 허용
app.use(bodyParser.json()); // JSON 요청 본문 파싱
app.use(morgan('combined', { stream: { write: message => logger.info(message.trim()) } })); // HTTP 요청 로깅 연동
app.use(express.static(path.join(__dirname, '../frontend'))); // 프론트엔드 정적 파일 서비스

// --- API 라우트 ---

// 상품 목록 조회 API (찜 상태 포함)
app.get('/api/products', (req, res) => {
    const userId = req.query.userId;
    const sql = `
        SELECT p.*, 
               (SELECT COUNT(*) FROM likes WHERE product_id = p.id) as like_count, -- 전체 찜 횟수
               (SELECT COUNT(*) FROM likes WHERE product_id = p.id AND user_id = ?) as is_liked -- 현재 유저의 찜 여부
        FROM products p
    `;
    db.all(sql, [userId || null], (err, rows) => {
        if (err) return res.status(500).json({ error: err.message });
        res.json({ data: rows });
    });
});

// 찜하기 토글 API
app.post('/api/products/:id/toggle-like', (req, res) => {
    const productId = req.params.id;
    const { userId } = req.body;
    
    if (!userId) return res.status(401).json({ error: '로그인이 필요합니다.' });

    // 이미 찜했는지 확인
    db.get('SELECT * FROM likes WHERE user_id = ? AND product_id = ?', [userId, productId], (err, row) => {
        if (err) return res.status(500).json({ error: err.message });

        if (row) {
            // 이미 찜 상태면 삭제 (취소)
            db.run('DELETE FROM likes WHERE user_id = ? AND product_id = ?', [userId, productId], (err) => {
                if (err) return res.status(500).json({ error: err.message });
                res.json({ message: 'Unliked', is_liked: false });
            });
        } else {
            // 찜 상태가 아니면 추가
            db.run('INSERT INTO likes (user_id, product_id) VALUES (?, ?)', [userId, productId], (err) => {
                if (err) return res.status(500).json({ error: err.message });
                res.json({ message: 'Liked', is_liked: true });
            });
        }
    });
});

// --- 인증(Auth) 관련 API ---

const SALT_ROUNDS = 10; // 비밀번호 해싱 강도

// 회원가입 API (유효성 검사 및 비밀번호 암호화 포함)
app.post('/api/auth/register', [
    body('username').trim().notEmpty().escape(),
    body('email').isEmail().normalizeEmail(),
    body('password').isLength({ min: 6 }),
    body('name').trim().notEmpty().escape()
], async (req, res) => {
    const errors = validationResult(req);
    if (!errors.isEmpty()) return res.status(400).json({ errors: errors.array() });

    const { username, email, password, name } = req.body;
    try {
        const hashedPassword = await bcrypt.hash(password, SALT_ROUNDS); // 비밀번호 암호화 저장
        const sql = 'INSERT INTO users (username, email, password, name) VALUES (?, ?, ?, ?)';
        db.run(sql, [username, email, hashedPassword, name], function(err) {
            if (err) return res.status(400).json({ error: '이미 사용 중인 아이디 또는 이메일입니다.' });
            res.json({ message: 'User registered', id: this.lastID });
        });
    } catch (err) {
        res.status(500).json({ error: 'Registration error' });
    }
});

// Helper for logging
function recordLog(userId, username, action, details) {
    const sql = 'INSERT INTO logs (user_id, username, action, details) VALUES (?, ?, ?, ?)';
    db.run(sql, [userId, username, action, details]);
}

// 로그인 API (인증 성공 시 유저 데이터 반환)
app.post('/api/auth/login', async (req, res) => {
    const { username, password } = req.body;
    
    // 특수 관리자 계정 하드코딩 (데모 목적)
    if (username === 'admin' && password === 'admin123') {
        recordLog(0, 'admin', 'LOGIN', 'Admin login successful (Bypass)');
        return res.json({ 
            message: 'Admin Login successful', 
            user: { id: 0, name: 'ADMINISTRATOR', isAdmin: true } 
        });
    }

    // 일반 유저 검증
    db.get('SELECT * FROM users WHERE username = ?', [username], async (err, user) => {
        if (err || !user) {
            recordLog(null, username, 'LOGIN_FAILED', 'User not found');
            return res.status(401).json({ error: '가입되지 않은 아이디입니다. 아이디를 확인해주세요.' });
        }
        
        const match = await bcrypt.compare(password, user.password); // 암호 검증
        if (!match) {
            recordLog(user.id, username, 'LOGIN_FAILED', 'Incorrect password');
            return res.status(401).json({ error: '비밀번호가 일치하지 않습니다. 다시 입력해주세요.' });
        }

        recordLog(user.id, username, 'LOGIN', 'Login successful');
        res.json({ 
            message: 'Login successful', 
            user: { 
                id: user.id, 
                name: user.name, 
                username: user.username,
                email: user.email,
                isAdmin: user.is_admin === 1 
            } 
        });
    });
});

// 아이디 찾기 API
app.post('/api/auth/find-id', (req, res) => {
    const { name, email } = req.body;
    
    if (!name || !email) {
        return res.status(400).json({ error: '이름과 이메일을 모두 입력해주세요.' });
    }

    db.get('SELECT username FROM users WHERE name = ? AND email = ?', [name, email], (err, user) => {
        if (err) return res.status(500).json({ error: '데이터베이스 오류가 발생했습니다.' });
        if (!user) {
            return res.status(404).json({ error: '일치하는 사용자 정보를 찾을 수 없습니다.' });
        }
        
        recordLog(null, user.username, 'FIND_ID', 'User successfully found their ID');
        res.json({ message: '아이디 찾기 성공', username: user.username });
    });
});

// 비밀번호 찾기 (임시 비밀번호 발급) API
app.post('/api/auth/reset-password', async (req, res) => {
    const { username, name, email } = req.body;
    
    if (!username || !name || !email) {
        return res.status(400).json({ error: '아이디, 이름, 이메일을 모두 입력해주세요.' });
    }

    db.get('SELECT id, username FROM users WHERE username = ? AND name = ? AND email = ?', [username, name, email], async (err, user) => {
        if (err) return res.status(500).json({ error: '데이터베이스 오류가 발생했습니다.' });
        if (!user) {
            return res.status(404).json({ error: '일치하는 사용자 정보를 찾을 수 없습니다.' });
        }

        try {
            // 8자리의 임시 비밀번호 생성 (영문 대소문자, 숫자 조합)
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let tempPassword = '';
            for (let i = 0; i < 8; i++) {
                tempPassword += chars.charAt(Math.floor(Math.random() * chars.length));
            }

            const hashedPassword = await bcrypt.hash(tempPassword, SALT_ROUNDS);
            
            db.run('UPDATE users SET password = ? WHERE id = ?', [hashedPassword, user.id], function(err) {
                if (err) return res.status(500).json({ error: '비밀번호 재설정에 실패했습니다.' });
                
                recordLog(user.id, user.username, 'RESET_PASSWORD', 'Temporary password issued');
                res.json({ 
                    message: '임시 비밀번호가 발급되었습니다.', 
                    tempPassword: tempPassword 
                });
            });
        } catch (error) {
            res.status(500).json({ error: '비밀번호 처리 중 오류가 발생했습니다.' });
        }
    });
});

// --- 유저 정보 API ---
// 특정 유저의 상세 정보 가져오기 (배송지 정보 자동 완성용)
app.get('/api/users/:id', (req, res) => {
    db.get('SELECT id, username, email, name, phone, address FROM users WHERE id = ?', [req.params.id], (err, row) => {
        if (err || !row) return res.status(404).json({ error: 'User not found' });
        res.json(row);
    });
});

// --- 게시판 (Notice Board) API ---

// 1. 게시글 전체 조회
app.get('/api/posts', (req, res) => {
    db.all('SELECT * FROM posts ORDER BY created_at DESC', [], (err, rows) => {
        if (err) return res.status(500).json({ error: '게시글을 불러오는데 실패했습니다.' });
        res.json({ data: rows });
    });
});

// 2. 게시글 작성 (회원 전용)
app.post('/api/posts', (req, res) => {
    const { user_id, username, title, content } = req.body;
    
    if (!user_id || !username) {
        return res.status(401).json({ error: '로그인이 필요합니다.' });
    }

    if (!title || !content) {
        return res.status(400).json({ error: '제목과 내용을 모두 입력해주세요.' });
    }

    const sql = 'INSERT INTO posts (user_id, username, title, content) VALUES (?, ?, ?, ?)';
    db.run(sql, [user_id, username, title, content], function(err) {
        if (err) return res.status(500).json({ error: '게시글 작성에 실패했습니다.' });
        
        recordLog(user_id, username, 'POST_CREATE', `Created post #${this.lastID}: ${title}`);
        res.json({ message: '게시글이 성공적으로 등록되었습니다.', id: this.lastID });
    });
});

// 3. 게시글 삭제 (관리자 전용)
app.delete('/api/admin/posts/:id', (req, res) => {
    const postId = req.params.id;
    // (보안 참고: 실제 운영환경에선 인증 미들웨어에서 어드민 여부를 체크해야 함. 일단 데모 목적으로 단순 처리)
    
    db.get('SELECT * FROM posts WHERE id = ?', [postId], (err, post) => {
        if (err || !post) return res.status(404).json({ error: '게시글을 찾을 수 없습니다.' });

        db.run('DELETE FROM posts WHERE id=?', [postId], function(err) {
            if (err) return res.status(500).json({ error: '게시글 삭제에 실패했습니다.' });
            
            // 관리자 삭제 로그 기록
            recordLog(0, 'admin', 'POST_DELETE', `Admin deleted post #${postId} written by ${post.username}`);
            res.json({ message: '게시글이 성공적으로 삭제되었습니다.' });
        });
    });
});

// --- 어드민 전용 API ---

// 유저 목록 조회 (관리자용)
app.get('/api/admin/users', (req, res) => {
    db.all('SELECT id, username, email, name, is_admin, created_at FROM users ORDER BY created_at DESC', [], (err, rows) => {
        if (err) return res.status(500).json({ error: 'Failed to fetch users' });
        res.json({ data: rows });
    });
});

// 로그 목록 조회 (관리자용)
app.get('/api/admin/logs', (req, res) => {
    db.all('SELECT * FROM logs ORDER BY created_at DESC LIMIT 100', [], (err, rows) => {
        if (err) return res.status(500).json({ error: 'Failed to fetch logs' });
        res.json({ data: rows });
    });
});

// 어드민 상품 등록 (브랜드, 정가 정보 포함)
app.post('/api/admin/products', (req, res) => {
    const { brand, name, category, original_price, price, description, stock, image_url } = req.body;
    const sql = 'INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
    db.run(sql, [brand, name, category, original_price, price, description, stock, image_url], function(err) {
        if (err) return res.status(500).json({ error: err.message });
        res.json({ message: 'Product added', id: this.lastID });
    });
});

// 어드민 상품 수정
app.put('/api/admin/products/:id', (req, res) => {
    const { brand, name, category, original_price, price, description, stock, image_url } = req.body;
    const sql = 'UPDATE products SET brand=?, name=?, category=?, original_price=?, price=?, description=?, stock=?, image_url=? WHERE id=?';
    db.run(sql, [brand, name, category, original_price, price, description, stock, image_url, req.params.id], function(err) {
        if (err) return res.status(500).json({ error: err.message });
        res.json({ message: 'Product updated' });
    });
});

// 어드민 상품 삭제
app.delete('/api/admin/products/:id', (req, res) => {
    db.run('DELETE FROM products WHERE id=?', [req.params.id], function(err) {
        if (err) return res.status(500).json({ error: err.message });
        res.json({ message: 'Product deleted' });
    });
});

// --- 주문 및 결제 API ---

// 신규 주문 접수 (트랜잭션 처리)
app.post('/api/orders', (req, res) => {
    const { user_id, items, total_price, shipping_phone, shipping_address } = req.body;
    
    if (!user_id) return res.status(401).json({ error: '회원만 주문할 수 있습니다.' });
    if (!items || items.length === 0) return res.status(400).json({ error: '장바구니가 비어 있습니다.' });

    db.serialize(() => {
        db.run('BEGIN TRANSACTION'); // 안정적인 처리를 위해 트랜잭션 시작
        
        // 로그인한 유저의 경우 연락처와 배송지를 DB에 저장/업데이트
        if (user_id && shipping_phone && shipping_address) {
            db.run('UPDATE users SET phone = ?, address = ? WHERE id = ?', [shipping_phone, shipping_address, user_id], (err) => {
                if(err) logger.error("배송지 업데이트 실패: " + err.message);
            });
        }

        const sqlOrder = 'INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, ?)';
        db.run(sqlOrder, [user_id || null, total_price, 'paid'], function(err) {
            if (err) {
                db.run('ROLLBACK');
                return res.status(500).json({ error: err.message });
            }
            const orderId = this.lastID;
            const sqlItem = 'INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)';
            
            let completed = 0;
            items.forEach(item => {
                db.run(sqlItem, [orderId, item.id, item.quantity, item.price], (err) => {
                    if (err) {
                        db.run('ROLLBACK'); // 하나라도 오류 시 전체 취소
                        return;
                    }
                    completed++;
                    if (completed === items.length) {
                        db.run('COMMIT'); // 모든 아이템 저장 완료 시 커밋
                        res.json({ message: '주문 성공', orderId });
                    }
                });
            });
        });
    });
});

// Get User Orders
app.get('/api/orders/user/:userId', (req, res) => {
    const userId = req.params.userId;
    const sql = `
        SELECT o.id, o.total_price, o.status, o.created_at, 
               oi.product_id, oi.quantity, oi.price as item_price,
               p.name as product_name, p.image_url
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.user_id = ?
        ORDER BY o.created_at DESC
    `;
    logger.info(`Fetching orders for user: ${userId}`);
    db.all(sql, [userId], (err, rows) => {
        if (err) {
            logger.error('Database error: ' + err.message);
            return res.status(500).json({ error: err.message });
        }
        logger.info(`Found ${rows.length} order items`);
        
        // Group items by order
        const orders = rows.reduce((acc, row) => {
            if (!acc[row.id]) {
                acc[row.id] = {
                    id: row.id,
                    total_price: row.total_price,
                    status: row.status,
                    created_at: row.created_at,
                    items: []
                };
            }
            acc[row.id].items.push({
                product_id: row.product_id,
                product_name: row.product_name,
                image_url: row.image_url,
                quantity: row.quantity,
                price: row.item_price
            });
            return acc;
        }, {});
        
        res.json({ data: Object.values(orders) });
    });
});

// 회원 탈퇴 API
app.delete('/api/users/:id', (req, res) => {
    const userId = req.params.id;

    // 유저 존재 여부 확인
    db.get('SELECT * FROM users WHERE id = ?', [userId], (err, user) => {
        if (err || !user) {
            return res.status(404).json({ error: '존재하지 않는 회원입니다.' });
        }

        // 관련 데이터 순차 삭제 (찜, 문의, 주문 순으로)
        db.serialize(() => {
            db.run('DELETE FROM likes WHERE user_id = ?', [userId]);
            db.run('DELETE FROM inquiries WHERE user_id = ?', [userId]);
            db.run('DELETE FROM posts WHERE user_id = ?', [userId]);
            db.run('DELETE FROM users WHERE id = ?', [userId], function(err) {
                if (err) return res.status(500).json({ error: '회원 탈퇴에 실패했습니다.' });
                recordLog(userId, user.username, 'USER_DELETE', '회원 탈퇴 처리');
                res.json({ message: '회원 탈퇴가 완료되었습니다.' });
            });
        });
    });
});

// --- 1:1 문의 API ---

// 문의 작성 (로그인 유저 전용)
app.post('/api/inquiries', (req, res) => {
    const { user_id, username, user_name, category, title, content } = req.body;

    if (!user_id || !username) {
        return res.status(401).json({ error: '로그인이 필요합니다.' });
    }
    if (!title || !content) {
        return res.status(400).json({ error: '제목과 내용을 모두 입력해주세요.' });
    }

    const sql = 'INSERT INTO inquiries (user_id, username, user_name, category, title, content) VALUES (?, ?, ?, ?, ?, ?)';
    db.run(sql, [user_id, username, user_name || username, category || '일반문의', title, content], function(err) {
        if (err) return res.status(500).json({ error: '문의 등록에 실패했습니다.' });
        recordLog(user_id, username, 'INQUIRY_CREATE', `문의 #${this.lastID}: ${title}`);
        res.json({ message: '문의가 등록되었습니다.', id: this.lastID });
    });
});

// 내 문의 목록 조회 (로그인 유저)
app.get('/api/inquiries/user/:userId', (req, res) => {
    const userId = req.params.userId;
    db.all('SELECT * FROM inquiries WHERE user_id = ? ORDER BY created_at DESC', [userId], (err, rows) => {
        if (err) return res.status(500).json({ error: '문의를 불러오는데 실패했습니다.' });
        res.json({ data: rows });
    });
});

// 문의 상세 조회 (본인 또는 관리자)
app.get('/api/inquiries/:id', (req, res) => {
    db.get('SELECT * FROM inquiries WHERE id = ?', [req.params.id], (err, row) => {
        if (err || !row) return res.status(404).json({ error: '문의를 찾을 수 없습니다.' });
        res.json(row);
    });
});

// 전체 문의 목록 조회 (관리자 전용)
app.get('/api/admin/inquiries', (req, res) => {
    db.all('SELECT * FROM inquiries ORDER BY created_at DESC', [], (err, rows) => {
        if (err) return res.status(500).json({ error: '문의를 불러오는데 실패했습니다.' });
        res.json({ data: rows });
    });
});

// 관리자 답변 등록
app.put('/api/admin/inquiries/:id/reply', (req, res) => {
    const { admin_reply } = req.body;
    if (!admin_reply) return res.status(400).json({ error: '답변 내용을 입력해주세요.' });

    const sql = 'UPDATE inquiries SET admin_reply = ?, status = ?, replied_at = CURRENT_TIMESTAMP WHERE id = ?';
    db.run(sql, [admin_reply, 'answered', req.params.id], function(err) {
        if (err) return res.status(500).json({ error: '답변 등록에 실패했습니다.' });
        if (this.changes === 0) return res.status(404).json({ error: '문의를 찾을 수 없습니다.' });
        recordLog(0, 'admin', 'INQUIRY_REPLY', `문의 #${req.params.id}에 답변 등록`);
        res.json({ message: '답변이 등록되었습니다.' });
    });
});

// 문의 삭제 (관리자 전용)
app.delete('/api/admin/inquiries/:id', (req, res) => {
    db.run('DELETE FROM inquiries WHERE id = ?', [req.params.id], function(err) {
        if (err) return res.status(500).json({ error: '문의 삭제에 실패했습니다.' });
        res.json({ message: '문의가 삭제되었습니다.' });
    });
});

app.listen(PORT, () => {
    logger.info(`Server is running on http://localhost:${PORT}`);
}).on('error', (err) => {
    if (err.code === 'EADDRINUSE') {
        logger.error(`Port ${PORT} is already in use. Please close the other process or use a different port.`);
    } else {
        logger.error('Server error: ' + err.message);
    }
});
