const db = require('./config/db');
const axios = require('axios');

const categoriesToFetch = [
    'mens-shirts',
    'mens-shoes',
    'womens-dresses',
    'womens-bags',
    'womens-shoes',
    'sunglasses',
    'tops',
    'womens-jewellery',
    'mens-watches'
];

async function updateDBWithRealMatches() {
    console.log('Fetching perfectly matched products from DummyJSON...');
    let allProducts = [];
    
    for (const cat of categoriesToFetch) {
        try {
            const res = await axios.get(`https://dummyjson.com/products/category/${cat}?limit=10`);
            const items = res.data.products.map(p => {
                return {
                    brand: p.brand || p.title.split(' ')[0],
                    name: p.title,
                    category: cat.includes('shoes') ? 'Shoes' : (cat.includes('bag') ? 'Bags' : (cat.includes('jewel') || cat.includes('watch') || cat.includes('glass') ? 'Accessories' : 'Tops')),
                    price: Math.floor(p.price * 1300), // convert usd to krw approx
                    original_price: Math.floor((p.price / (1 - (p.discountPercentage/100))) * 1300),
                    description: p.description,
                    stock: Math.max(1, p.stock),
                    image_url: p.thumbnail
                };
            });
            allProducts = allProducts.concat(items);
        } catch (e) {
            console.error(`Failed to fetch ${cat}:`, e.message);
        }
    }
    
    console.log(`Fetched ${allProducts.length} items. Dropping old products and inserting new perfectly matched ones...`);
    
    db.serialize(() => {
        db.run('DELETE FROM products');
        
        let inserted = 0;
        const stmt = db.prepare(`INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)`);
        
        allProducts.forEach(p => {
            stmt.run([p.brand, p.name, p.category, p.original_price, p.price, p.description, p.stock, p.image_url], (err) => {
                if (!err) inserted++;
            });
        });
        
        stmt.finalize(() => {
            console.log(`✅ Successfully updated database with ${inserted} products (Images, names, and prices completely matched).`);
            db.close();
        });
    });
}

updateDBWithRealMatches();
