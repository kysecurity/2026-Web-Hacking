import sqlite3
import os

def init_database():
    os.makedirs('db', exist_ok=True)
    conn = sqlite3.connect('db/database.db')
    cursor = conn.cursor()

    # 기존 users 테이블이 있다면 삭제하고 새로 생성
    cursor.execute('DROP TABLE IF EXISTS users')
    cursor.execute('''
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            password TEXT NOT NULL,
            name TEXT,
            address_main TEXT,
            address_detail TEXT,
            phone TEXT,
            email TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')

    # [초기 데이터 셋업] 21501010 / 1234 운영자 계정 평문 저장
    cursor.execute("INSERT INTO users (username, password, name) VALUES ('21501010', '1234', '운영자')")

    # 1. products 테이블 생성
    cursor.execute('DROP TABLE IF EXISTS products')
    cursor.execute('''
        CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price INTEGER,
            image_url TEXT
        )
    ''')
    
    # 2. 초기 데이터 더미(Seed) 추가
    products = [
        # WPC 4종
        ('WPC 100% 프로틴 (초코맛)', '가성비 최고의 머슬 빌더, 진한 초코맛 유청 단백질', 29000, 'wpc_choco.png'),
        ('WPC 100% 프로틴 (딸기맛)', '새콤달콤한 딸기우유 맛 WPC 유청 단백질', 29000, 'wpi_strawberry.png'),
        ('WPC 100% 프로틴 (오레오맛)', '달콤한 쿠키앤크림 오레오맛 WPC 유청 단백질', 29000, 'wpi_oreo.png'),
        ('WPC 100% 프로틴 (커피맛)', '진한 에스프레소 향이 가득한 커피맛 WPC 유청 단백질', 29000, 'coffee_protein.png'),
        
        # WPI 4종
        ('WPI 아이솔레이트 (초코맛)', '유당불내증 걱정 없는 프리미엄 단백질 초코맛', 45000, 'wpc_choco.png'),
        ('WPI 아이솔레이트 (딸기맛)', '유당불내증 걱정 없는 프리미엄 단백질, 상큼한 딸기맛', 45000, 'wpi_strawberry.png'),
        ('플래티넘 WPI (오레오맛)', '압도적인 흡수율과 환상적인 쿠키앤크림 오레오맛의 조화', 49000, 'wpi_oreo.png'),
        ('WPI 아이솔레이트 (커피맛)', '아침을 깨우는 깔끔한 커피맛 프리미엄 WPI', 45000, 'coffee_protein.png'),
        
        # 크레아틴 1종
        ('퓨어 크레아틴 모노하이드레이트 (무맛)', '근력 폭발! 순수 크레아틴 분말, 다른 음료와 섞기 좋은 무맛', 24000, 'creatine_unflavored.png'),
        
        # 카페인 2종
        ('고농축 카페인 파우더 (무맛)', '운동 전 강력한 집중력과 에너지를 끌어올리는 퓨어 카페인', 19000, 'caffeine_unflavored.png'),
        ('에너지 부스트 카페인 (알약)', '물과 함께 간편하게 삼키는 무수 카페인 캡슐, 240정, 1개', 15000, 'caffeine_pills.png'),
        
        # BCAA 5종
        ('안티-카타볼릭 BCAA (파인애플맛)', '운동 중 근손실 방지와 회복을 돕는 새콤달콤 파인애플맛', 32000, 'bcaa_pineapple.png'),
        ('안티-카타볼릭 BCAA (사과맛)', '청사과의 상큼함이 가득한 그린애플 BCAA', 32000, 'apple_supplement.png'),
        ('안티-카타볼릭 BCAA (자두맛)', '기분 좋은 단맛, 자두맛 BCAA 아미노산', 32000, 'arginine_plum.png'),
        ('안티-카타볼릭 BCAA (오렌지맛)', '운동 중 활력을 불어넣는 상큼한 오렌지맛 BCAA', 32000, 'orange_supplement.png'),
        ('안티-카타볼릭 BCAA (레몬맛)', '짜릿한 신맛으로 정신을 번쩍 들게 하는 레몬맛 BCAA', 32000, 'lemon_supplement.png'),
        
        # 아르기닌 5종
        ('L-아르기닌 펌핑 워터 (파인애플맛)', '혈관 확장을 위한 파인애플맛 아르기닌', 28000, 'bcaa_pineapple.png'),
        ('L-아르기닌 펌핑 워터 (사과맛)', '강력한 펌핑을 위한 풋사과맛 아르기닌', 28000, 'apple_supplement.png'),
        ('L-아르기닌 펌핑 워터 (자두맛)', '혈관 확장과 폭발적인 펌핑감을 위한 자두맛 아르기닌', 28000, 'arginine_plum.png'),
        ('L-아르기닌 펌핑 워터 (오렌지맛)', '시원한 오렌지주스 같은 상큼달콤 아르기닌', 28000, 'orange_supplement.png'),
        ('L-아르기닌 펌핑 워터 (레몬맛)', '시원한 레몬에이드 같은 L-아르기닌 부스터', 28000, 'lemon_supplement.png'),
        
        # 오메가3 1종
        ('고함량 스포츠 오메가3 (알약)', '염증 완화 및 관절 회복을 돕는 프리미엄 연질 캡슐 오메가3', 25000, 'omega_pills.png')
    ]
    cursor.executemany('INSERT INTO products (name, description, price, image_url) VALUES (?, ?, ?, ?)', products)

    conn.commit()
    
    # 3. carts 테이블 생성
    cursor.execute('DROP TABLE IF EXISTS carts')
    cursor.execute('''
        CREATE TABLE carts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            selected_option TEXT DEFAULT '',
            price INTEGER NOT NULL,
            FOREIGN KEY (user_id) REFERENCES users (id),
            FOREIGN KEY (product_id) REFERENCES products (id)
        )
    ''')
    conn.commit()
    # 4. qna 테이블 생성
    cursor.execute('DROP TABLE IF EXISTS qna')
    cursor.execute('''
        CREATE TABLE qna (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            author TEXT NOT NULL,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    cursor.execute("INSERT INTO qna (author, title, content) VALUES ('운영자', '배송/교환 관련하여 자주 묻는 질문을 확인해주세요.', '궁금한 점이 있다면 언제든 남겨주세요.')")
    conn.commit()

    # 4-1. qna_replies 테이블 생성
    cursor.execute('DROP TABLE IF EXISTS qna_replies')
    cursor.execute('''
        CREATE TABLE qna_replies (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            qna_id INTEGER NOT NULL,
            author TEXT NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (qna_id) REFERENCES qna (id)
        )
    ''')
    conn.commit()
    # 5. notices 테이블 생성
    cursor.execute('DROP TABLE IF EXISTS notices')
    cursor.execute('''
        CREATE TABLE notices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    conn.commit()

    # 6. orders 테이블 생성 (결제내역)
    cursor.execute('DROP TABLE IF EXISTS orders')
    cursor.execute('''
        CREATE TABLE orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            receiver_name TEXT NOT NULL,
            shipping_address TEXT NOT NULL,
            phone TEXT NOT NULL,
            payment_method TEXT NOT NULL,
            card_number TEXT,
            total_amount INTEGER NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ''')
    conn.commit()

    conn.close()
    print("[+] DB 초기화 완료: database.db 생성 및 데이터 삽입됨 (carts, qna, notices 테이블 추가됨)")

if __name__ == '__main__':
    init_database()
