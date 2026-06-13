const db = require('./config/db');
const fs = require('fs');

db.serialize(() => {
    console.log('Restoring explicitly the 11 items the user registered...');
    db.run('DELETE FROM products');
    
    // Read seed_fruitsfamily.js
    const seedFruitsData = fs.readFileSync('./seed_fruitsfamily.js', 'utf8');
    const fruitsMatch = seedFruitsData.match(/const products = (\[[\s\S]*?\]);/);
    let userUploadedProducts = [];
    if (fruitsMatch) {
        const allFruits = eval(fruitsMatch[1]);
        // The 11 items: indices 33 to 43
        // 33: Loewe, ... 43: 1199BAZO 27club
        userUploadedProducts = allFruits.slice(33, 44); 
    }

    let inserted = 0;
    
    const stmt = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    userUploadedProducts.forEach(p => {
        stmt.run(p.brand, p.name, p.category, p.original_price, p.price, '회원님이 직접 등록하신 상품입니다.', p.stock || 1, p.image_url);
        inserted++;
    });
    
    stmt.finalize(() => {
        console.log(`✅ successfully restored EXACTLY ${inserted} user products.`);
        db.close();
    });
});
