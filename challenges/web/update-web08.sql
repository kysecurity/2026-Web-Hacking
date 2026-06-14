UPDATE challenges
SET description = E'포인트를 모아 특별한 아이템을 구매하는 상점입니다.\n\n출석 보너스는 1회만 받을 수 있다고 하는데... 정말 그럴까요?\n\n🌐 http://localhost:3008\n\n**Goal:** FLAG를 구매하는 데 필요한 300pt를 모아 플래그를 획득하세요.\n\n**Hint 1:** 초기 지급 포인트는 60pt, 출석 보너스는 +80pt 입니다.\n**Hint 2:** 서버가 "수령 여부 확인" 후 "지급 처리" 사이에 약간의 시간이 있습니다.\n**Hint 3:** 동시 요청(concurrent requests)을 활용해 보세요.'
WHERE flag = 'FLAG{r4c3_c0nd1t10n_t0ctt0u_d0ubl3_sp3nd}';

SELECT id, title, points FROM challenges WHERE flag = 'FLAG{r4c3_c0nd1t10n_t0ctt0u_d0ubl3_sp3nd}';
