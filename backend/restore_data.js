const sqlite3 = require('sqlite3').verbose();
const path = require('path');
const dbPath = path.resolve(__dirname, 'database.sqlite');
const db = new sqlite3.Database(dbPath);

const originalProducts = [
  {
    "brand": "Project G/R",
    "name": "Project G/R Zygon Hoodie Black",
    "category": "Outerwear",
    "price": 269000,
    "description": "Project G/R Zygon Hoodie Black",
    "stock": 1,
    "image_url": "https://kream-phinf.pstatic.net/MjAyNTA3MzBfMjI0/MDAxNzUzODg2NjE4Njk1.uFt9kp5A-nhxSCt2As9BwwoiK-m2jxG2mjlQAQZsOZIg.3g8P2623a3FktsiElrPlu1Qp5sGfkIqEEIhe7J2XKiEg.PNG/a_89235df9d54e42dfaee224c5a1f2beb2.png?type=l_webp"
  },
  {
    "brand": "Protocol Index",
    "name": "Protocol Index Buttivore Zip Hoodie White Melange",
    "category": "Outerwear",
    "price": 305000,
    "description": "Protocol Index Buttivore Zip Hoodie White Melange",
    "stock": 1,
    "image_url": "https://kream-phinf.pstatic.net/MjAyNTA5MTlfMTUw/MDAxNzU4MjUwMjE4MjQy.2QcjWc5CimBeWh2k9B39fy-Lb2DrM7rdunFfh2taQH4g.8iYI9oK_BphF3ZgC4wSJi0yi8CYR0B9e6rSHUbiUnj8g.PNG/a_745c6520b28c4db59ea641ac8425e938.png?type=l_webp"
  },
  {
    "brand": "Emostanceclub",
    "name": "Emostanceclub WASHED VIENNA HORSE PATCH ZIP HOODIE KHAKI",
    "category": "Outerwear",
    "price": 240000,
    "description": "Emostanceclub WASHED VIENNA HORSE PATCH ZIP HOODIE KHAKI",
    "stock": 2,
    "image_url": "https://image.production.fruitsfamily.com/public/product/resized%40width620/VVRO_iik61-2D3152DB-7AC5-4EBA-959D-A60CF4E22E27.jpg"
  },
  {
    "brand": "Rick Owens",
    "name": "Rick Owens Rorterville Zip Hoodie",
    "category": "Outerwear",
    "price": 410000,
    "description": "Rick Owens Rorterville Zip Hoodie",
    "stock": 1,
    "image_url": "https://image.production.fruitsfamily.com/public/product/resized%40width1125/PP9EqSaxRW-DA3FB08D-0DA0-4EDF-9968-D7EA00279BA4.jpg"
  },
  {
    "brand": "Dr. Martens x Rick Owens",
    "name": "Dr. Martens x Rick Owens 1460 DMXL Jumbo Lace Boots Black",
    "category": "Shoes",
    "price": 550000,
    "description": "Dr. Martens x Rick Owens 1460 DMXL Jumbo Lace Boots Black",
    "stock": 1,
    "image_url": "https://image.production.fruitsfamily.com/public/product/resized%40width1125/8Kfri3TDK-2535DDD4-011A-4711-937A-A9F16159D465.jpg"
  },
  {
    "brand": "Rick Owens Drkshdw",
    "name": "Rick Owens Drkshdw Hollywood Creatch Wide Cargo Pants in Black",
    "category": "Pants",
    "price": 800000,
    "description": "Rick Owens Drkshdw Hollywood Creatch Wide Cargo Pants in Black",
    "stock": 2,
    "image_url": "https://image.production.fruitsfamily.com/public/product/resized%40width1125/wGcLpuU6U5-397DC0C8-9314-4A25-9367-D1C31EB3524B.jpg"
  }
];

db.serialize(() => {
    db.run('DELETE FROM products');
    const stmt = db.prepare('INSERT INTO products (brand, name, category, price, description, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
    originalProducts.forEach(p => {
        stmt.run(p.brand, p.name, p.category, p.price, p.description, p.stock, p.image_url);
    });
    stmt.finalize();
    console.log('Restored original products.');
});
