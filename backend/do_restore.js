const db = require('./config/db');
const fs = require('fs');

// Extract products from seed_fruitsfamily.js
const seedFruitsData = fs.readFileSync('./seed_fruitsfamily.js', 'utf8');
const fruitsMatch = seedFruitsData.match(/const products = (\[[\s\S]*?\]);/);
let fruitsProducts = [];
if (fruitsMatch) {
    fruitsProducts = eval(fruitsMatch[1]);
}

// Extract products from restore_data.js
const restoreData = fs.readFileSync('./restore_data.js', 'utf8');
const restoreMatch = restoreData.match(/const originalProducts = (\[[\s\S]*?\]);/);
let originalProducts = [];
if (restoreMatch) {
    originalProducts = eval(restoreMatch[1]);
}

// Extract products from populate_db.js
const populateData = fs.readFileSync('./populate_db.js', 'utf8');
const populateMatch = populateData.match(/const products = (\[[\s\S]*?\]);/);
let populateProducts = [];
if (populateMatch) {
    populateProducts = eval(populateMatch[1]);
}

db.serialize(() => {
    console.log('Restoring products table...');
    db.run('DELETE FROM products');
    
    let inserted = 0;
    
    // Insert originalProducts (6)
    const stmt1 = db.prepare('INSERT INTO products (brand, name, category, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
    originalProducts.forEach(p => {
        stmt1.run(p.brand, p.name, p.category, p.price, p.description, p.stock, p.image_url);
        inserted++;
    });
    stmt1.finalize();
    console.log(`Restored ${originalProducts.length} from restore_data.js`);

    // Insert populateProducts (6)
    const stmt2 = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    populateProducts.forEach(p => {
        // ['Fujifilm', '한글지원 💖 파인픽스 Z1100 코랄핑크 ✨', 'Electronics', null, 200, 'FinePix Z1100 Coral Pink', 5, 'https://...']
        stmt2.run(p[0], p[1], p[2], p[3], p[4], p[5], p[6], p[7]);
        inserted++;
    });
    stmt2.finalize();
    console.log(`Restored ${populateProducts.length} from populate_db.js`);

    // Insert fruitsProducts (52)
    const stmt3 = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    fruitsProducts.forEach(p => {
        stmt3.run(p.brand, p.name, p.category, p.original_price, p.price, '후루츠패밀리 빈티지 세컨핸드 상품입니다.', 1, p.image_url);
        inserted++;
    });
    stmt3.finalize(() => {
        console.log(`Restored ${fruitsProducts.length} from seed_fruitsfamily.js`);
        console.log(`✅ Total products restored: ${inserted}`);
        db.close();
    });
});
