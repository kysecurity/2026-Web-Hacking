const db = require('./config/db');
const fs = require('fs');

const data = fs.readFileSync('seed_fruitsfamily.js', 'utf8');
const match = data.match(/const products = (\[[\s\S]*?\]);/);
let products = [];
if (match) {
    products = eval(match[1]);
}

// User wants to KEEP up to "1199bazo" products, which are index 42 and 43.
const myProducts = products.slice(0, 44);

db.serialize(() => {
    let inserted = 0;
    const stmt = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    
    myProducts.forEach(p => {
        stmt.run(p.brand, p.name, p.category, p.original_price, p.price, '후루츠패밀리 빈티지 세컨핸드 상품입니다.', 1, p.image_url);
        inserted++;
    });
    
    stmt.finalize(() => {
        console.log(`✅ Restored ${inserted} items up to 1199BAZO products.`);
        db.close();
    });
});
