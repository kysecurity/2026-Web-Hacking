const db = require('./config/db');

db.serialize(() => {
    db.run("DELETE FROM products WHERE description = '후루츠패밀리 빈티지 세컨핸드 상품입니다.'", function(err) {
        if (err) {
            console.error(err);
        } else {
            console.log('Deleted ' + this.changes + ' items.');
        }
        db.close();
    });
});
