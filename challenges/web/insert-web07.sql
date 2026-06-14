INSERT INTO challenges
  (title, description, category, points, min_points, decay_per_minute, flag, is_visible, author_id, release_at)
VALUES (
  '[Web-07] 직원 포털',
  E'KonYang 사내 직원 포털입니다.\n\nJSON API로 프로필을 자유롭게 설정할 수 있습니다.\n\n🌐 http://localhost:3007\n\n**Goal:** 관리자 패널에 접근하여 플래그를 획득하세요.\n\n**Hint 1:** 프로필 API는 중첩 객체의 깊은 병합(deep merge)을 지원합니다.\n**Hint 2:** JavaScript에서 모든 객체가 공유하는 숨겨진 속성은 무엇일까요?\n**Hint 3:** JSON 키 중 특별한 의미를 갖는 것이 있지 않을까요?',
  'Web',
  900,
  250,
  5,
  'FLAG{pr0t0typ3_p0llut10n_0wn3d_n0d3js}',
  TRUE,
  (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1),
  NOW()
);

SELECT id, title, points, flag FROM challenges WHERE flag = 'FLAG{pr0t0typ3_p0llut10n_0wn3d_n0d3js}';
