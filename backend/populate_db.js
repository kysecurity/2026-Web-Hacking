const db = require('./config/db');
const bcrypt = require('bcrypt');

async function populate() {
    const hashedUserPass = await bcrypt.hash('user123', 10);
    const hashedAdminPass = await bcrypt.hash('admin123', 10);

    db.serialize(() => {
        // Clear old data (Disabled to prevent accidental data loss)
        // db.run('DELETE FROM users');
        // db.run('DELETE FROM products');

        // Initial Users
        db.run('INSERT INTO users (username, email, password, name, is_admin) VALUES (?, ?, ?, ?, ?)', 
            ['user1', 'user@mycloset.com', hashedUserPass, '홍길동', 0]);
        db.run('INSERT INTO users (username, email, password, name, is_admin) VALUES (?, ?, ?, ?, ?)', 
            ['admin', 'admin@mycloset.com', hashedAdminPass, '관리자', 1]);

        // Products (Matching Screenshot Aesthetic + Flea Market Discounts)
        const products = [
            ['Fujifilm', '한글지원 💖 파인픽스 Z1100 코랄핑크 ✨', 'Electronics', null, 200, 'FinePix Z1100 Coral Pink', 5, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/A8_t_qntD-F5B0C9D9-7E1A-4B6A-8E0D-C0C1EB3524B.jpg'],
            ['Helmut Lang', 'Helmut lang shoulder Zip long sleeve', 'Outerwear', 158000, 110000, 'Classic Helmut Lang zip sleeve', 3, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/VVRO_iik61-2D3152DB-7AC5-4EBA-959D-A60CF4E22E27.jpg'],
            ['YVES SAINT LAURENT', '입생로랑 생로랑 카드지갑/지갑 금장 정품A급', 'Accessories', 240000, 180000, 'YSL Card Wallet Gold', 2, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/8Kfri3TDK-2535DDD4-011A-4711-937A-A9F16159D465.jpg'],
            ['Gucci', '구찌 오피디아 지갑/카드지갑 정품S급(감정O)', 'Accessories', null, 230, 'Gucci Ophidia Wallet', 1, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/PP9EqSaxRW-DA3FB08D-0DA0-4EDF-9968-D7EA00279BA4.jpg'],
            ['Prada', '프라다 나일론 숄더백 블랙', 'Bags', 1200000, 850000, 'Prada Nylon Shoulder Bag', 1, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/wGcLpuU6U5-397DC0C8-9314-4A25-9367-D1C31EB3524B.jpg'],
            ['Nike', '나이키 x 녹타 글라이드 화이트', 'Shoes', 189000, 150000, 'Nike x Nocta Glide White', 10, 'https://images.production.fruitsfamily.com/public/product/resized%40width620/A8_t_qntD-F5B0C9D9-7E1A-4B6A-8E0D-C0C1EB3524B.jpg']
        ];

        const stmt = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        products.forEach(p => stmt.run(p));
        stmt.finalize();

        console.log('Database populated with premium data.');
    });
}

populate();
