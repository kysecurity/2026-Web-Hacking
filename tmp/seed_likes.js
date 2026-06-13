const sqlite3 = require('sqlite3').verbose();
const path = require('path');
const dbPath = path.resolve(__dirname, '../backend/database.sqlite');
const db = new sqlite3.Database(dbPath);

db.serialize(() => {
    // Get all products and users
    db.all('SELECT id FROM products', [], (err, products) => {
        if (err) return console.error(err);
        db.all('SELECT id FROM users', [], (err, users) => {
            if (err) return console.error(err);
            
            if (products.length === 0 || users.length === 0) {
                console.log('No products or users to seed likes.');
                return;
            }

            console.log(`Seeding likes for ${products.length} products and ${users.length} users...`);
            
            products.forEach(p => {
                // Each product gets 5-15 random likes
                const numLikes = Math.floor(Math.random() * 10) + 5;
                const shuffledUsers = users.sort(() => 0.5 - Math.random());
                const selectedUsers = shuffledUsers.slice(0, Math.min(numLikes, users.length));
                
                selectedUsers.forEach(u => {
                    db.run('INSERT OR IGNORE INTO likes (user_id, product_id) VALUES (?, ?)', [u.id, p.id]);
                });
            });
            
            console.log('Finished seeding likes.');
        });
    });
});
