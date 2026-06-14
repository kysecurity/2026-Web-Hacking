CREATE TABLE IF NOT EXISTS users (
    id         SERIAL PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(100) NOT NULL,
    nickname   VARCHAR(50),
    bio        TEXT,
    is_private BOOLEAN DEFAULT false
);

INSERT INTO users (username, password, nickname, bio, is_private) VALUES
('admin',    'Adm!nS3cr3t#2025',  '시스템 관리자', 'FLAG{1d0r_4dm1n_pr0f1l3_1d_1_d1r3ct_4cc3ss}', true),
('jisoo',    'jisoo_pass1',        '지수',         '안녕하세요! 보안 공부 중입니다.', false),
('minho',    'minho_pass2',        '민호',         'CTF를 즐기는 대학생입니다.', false),
('yuna',     'yuna_pass3',         '유나',         '웹 개발자 / 보안 관심사.', false),
('testuser', 'test1234',           '테스트유저',   '테스트 계정입니다.', false);
