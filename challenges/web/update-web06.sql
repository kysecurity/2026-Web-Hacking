UPDATE challenges
SET
  title = '[Web-06] 명함 생성기',
  description = E'회사 명함을 온라인으로 만들어주는 서비스입니다.\n\n서비스는 입력값을 템플릿 엔진으로 렌더링합니다.\n\n🌐 http://localhost:3006\n\n**Goal:** 서버에 숨겨진 플래그를 획득하세요.\n\n**Hint 1:** 입력 필드에서 {{ 표현식 }} 문법이 동작합니다.\n**Hint 2:** 템플릿이 서버에서 평가된다면... 어떤 객체에 접근할 수 있을까요?'
WHERE flag = 'FLAG{5STI_c0nstr0ct0r_1nj3ct10n_p0wn3d}';

SELECT id, title, points FROM challenges WHERE flag = 'FLAG{5STI_c0nstr0ct0r_1nj3ct10n_p0wn3d}';
