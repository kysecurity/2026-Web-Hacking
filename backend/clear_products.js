const db = require('./config/db');

db.serialize(() => {
    db.run('DELETE FROM products', function(err) {
        if (err) console.error(err);
        else console.log('Products table cleared.');
    });
    db.run("DELETE FROM sqlite_sequence WHERE name='products'", function(err) {
        if (err) console.error(err);
        else console.log('Products ID sequence reset.');
        db.close();
    });
});
