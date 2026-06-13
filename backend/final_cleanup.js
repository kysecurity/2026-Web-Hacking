const db = require('./config/db');
const fs = require('fs');

db.serialize(() => {
    console.log('Cleaning up products table...');
    db.run('DELETE FROM products');
    
    // 1. Populate DB items (the original 6 items like Fujifilm, YSL, Prada)
    const populateData = fs.readFileSync('./populate_db.js', 'utf8');
    const populateMatch = populateData.match(/const products = (\[[\s\S]*?\]);/);
    let populateProducts = [];
    if (populateMatch) populateProducts = eval(populateMatch[1]);
    
    // 2. The user's uploaded items from seed_fruitsfamily.js (items 36 to 43)
    // Project G/R (36) ... to 1199BAZO 27club (43)
    const seedFruitsData = fs.readFileSync('./seed_fruitsfamily.js', 'utf8');
    const fruitsMatch = seedFruitsData.match(/const products = (\[[\s\S]*?\]);/);
    let userUploadedProducts = [];
    if (fruitsMatch) {
        const allFruits = eval(fruitsMatch[1]);
        // Find indices 36 to 43
        userUploadedProducts = allFruits.slice(36, 44); 
    }

    let inserted = 0;
    
    const stmt1 = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    populateProducts.forEach(p => {
        // p is [brand, name, category, original_price, price, description, stock, image_url]
        stmt1.run(p[0], p[1], p[2], p[3], p[4], p[5], p[6], p[7]);
        inserted++;
    });
    stmt1.finalize();

    const stmt2 = db.prepare('INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    userUploadedProducts.forEach(p => {
        stmt2.run(p.brand, p.name, p.category, p.original_price, p.price, '직접 등록한 상품입니다.', p.stock || 1, p.image_url);
        inserted++;
    });
    stmt2.finalize(() => {
        console.log(`✅ successfully kept only ${inserted} user products.`);
        db.close();
    });
});
