UPDATE challenges SET flag = 'FLAG{h1dd3n_1n_pl41n_s1ght_s0urc3_c0d3}'  WHERE flag = 'KYISEC{h1dd3n_1n_pl41n_s1ght_s0urc3_c0d3}';
UPDATE challenges SET flag = 'FLAG{c00k13_m0n5t3r_4dm1n_4cc355}'         WHERE flag = 'KYISEC{c00k13_m0n5t3r_4dm1n_4cc355}';
UPDATE challenges SET flag = 'FLAG{sql_1nj3ct10n_adm1n_byp4ss_3z}'       WHERE flag = 'KYISEC{sql_1nj3ct10n_adm1n_byp4ss_3z}';
UPDATE challenges SET flag = 'FLAG{p4th_trav3rs4l_f1l3_r34d_success}'    WHERE flag = 'KYISEC{p4th_trav3rs4l_f1l3_r34d_success}';
UPDATE challenges SET flag = 'FLAG{jwt_4lg_n0n3_byp455_pwn3d}'            WHERE flag = 'KYISEC{jwt_4lg_n0n3_byp455_pwn3d}';

SELECT id, title, flag FROM challenges WHERE title LIKE '[Web-0%' ORDER BY id;
