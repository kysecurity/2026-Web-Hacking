CREATE TABLE IF NOT EXISTS users (
    id       SERIAL PRIMARY KEY,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    email    VARCHAR(100),
    role     VARCHAR(20)  DEFAULT 'user'
);

INSERT INTO users (username, password, email, role) VALUES
('admin',   'Adm1n@S3cur3P4ss!',  'admin@company.internal', 'admin'),
('alice',   'alice_pass_123',      'alice@example.com',       'user'),
('bob',     'b0b_secur3',          'bob@example.com',         'user'),
('charlie', 'ch4rl13pw',           'charlie@example.com',     'user'),
('dave',    'dav3pass',            'dave@example.com',        'user');
