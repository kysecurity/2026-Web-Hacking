const sqlite3 = require('sqlite3').verbose();
const path = require('path');
const dbPath = path.resolve(__dirname, 'database.sqlite');
const db = new sqlite3.Database(dbPath);

db.all('SELECT * FROM products', [], (err, rows) => {
    if (err) return console.error(err);
    console.log(JSON.stringify(rows, null, 2));
    db.close();
});
