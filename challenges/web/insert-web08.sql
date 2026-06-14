INSERT INTO challenges
  (title, description, category, points, min_points, decay_per_minute, flag, is_visible, author_id, release_at)
VALUES (
  '[Web-08] 포인트 상점',
  '[Web-08] 포인트를 모아 FLAG를 구매하세요. 출석 보너스는 1회만 수령 가능하지만... 정말 그럴까요? Hint: concurrent requests, TOCTOU, race condition',
  'Web',
  1000,
  300,
  5,
  'FLAG{r4c3_c0nd1t10n_t0ctt0u_d0ubl3_sp3nd}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
);

SELECT id, title, points, flag FROM challenges WHERE flag = 'FLAG{r4c3_c0nd1t10n_t0ctt0u_d0ubl3_sp3nd}';
