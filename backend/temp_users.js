const sqlite3 = require('sqlite3').verbose();
const db = new sqlite3.Database('database.sqlite');
const fs = require('fs');

db.all('SELECT id, username, email, name, is_admin FROM users', [], (err, rows) => {
    fs.writeFileSync('users.json', JSON.stringify(rows, null, 2), 'utf-8');
    db.close();
});
