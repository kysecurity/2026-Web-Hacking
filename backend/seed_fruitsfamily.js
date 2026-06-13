// 기존 fruitsfamily 상품 삭제 후 이미지-이름-가격 정확히 맞춘 데이터로 재등록
const db = require('./config/db');

const products = [
  { brand: "Adidas", name: "아디다스 베이지 대대장 데님 자켓", category: "Outerwear", price: 95000, original_price: 95000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/6Rp5vaaaNd-2D943A46-692A-474B-BCE8-3C7049AEE449.jpg" },
  { brand: "Kapital", name: "KAPITAL 네이비 데님 블레이저", category: "Outerwear", price: 900000, original_price: 1200000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/lDwmFIdPvW-1775802332675-upe1z5pvl.jpg" },
  { brand: "Polo Ralph Lauren", name: "폴로 랄프로렌 화이트 셔츠", category: "Tops", price: 56000, original_price: 56000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/MwYFoCjKHL-0D0A8E46-72FC-480C-91C9-843614CD44CB.jpg" },
  { brand: "San San Gear", name: "산산기어 26SS 도킹 자켓 레몬", category: "Outerwear", price: 200000, original_price: 200000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/MJC3H8Agz7-1775802746913.jpg" },
  { brand: "Helmut Lang", name: "Helmut Lang Fur Sleeve Top", category: "Tops", price: 165000, original_price: 165000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/LLNiEVXAbt-599452B4-5923-4DD0-9F85-850D41432B3F.jpg" },
  { brand: "Panasonic", name: "파나소닉 HDC-TM35 빈티지 캠코더", category: "Accessories", price: 295000, original_price: 295000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/cs-P6xvlC9-B28665D2-1873-4115-8B21-4552B3D4CF4A.jpg" },
  { brand: "Comme des Garcons", name: "Comme des Garcons 하프 팬츠 S", category: "Pants", price: 400000, original_price: 400000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/WP0qOjsrD0-1775801313072-t2gl8lccm.jpeg" },
  { brand: "ILRYU", name: "일류 Misaligned Denim Jacket 블랙", category: "Outerwear", price: 250000, original_price: 250000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/wS2vu-2wSk-C60CD7F7-2A3B-42FD-BA7C-71F315E5312E.jpg" },
  { brand: "AMI", name: "아미 하트로고 화이트 크루넥 니트", category: "Tops", price: 72000, original_price: 80000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/JCP9Mka8Xp-7BC9C11F-A09F-4658-9F04-A91C3EEA20C6.jpg" },
  { brand: "Canon", name: "Canon IXY 70 디지털 카메라", category: "Accessories", price: 479000, original_price: 479000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/OTVsHXehHq-EE78CD63-EB41-40D6-ABCB-CF8AEA33F61E.jpg" },
  { brand: "Asics", name: "아식스 하이퍼싱크 265", category: "Shoes", price: 157000, original_price: 160000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/pQPHoqsAcH-1775802066853.jpg" },
  { brand: "Diesel", name: "디젤 카고 투웨이 자켓", category: "Outerwear", price: 149000, original_price: 149000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/UlF34WSI62G-AD7B4BA7-5179-424F-9385-B9BA5FA5ABAC.jpg" },
  { brand: "Oakley", name: "00s Oakley 테크 카고 멀티포켓 팬츠", category: "Pants", price: 280000, original_price: 280000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/O4p7_lYRPZV-5AA63682-5DF4-4801-BF5F-D10C195D5886.jpg" },
  { brand: "Stussy", name: "스투시 8볼 모헤어 니트 가디건", category: "Tops", price: 320000, original_price: 320000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/BHhctY2yl2-DBD74436-85B8-4345-BCF6-662F9182B420.jpg" },
  { brand: "Arc'teryx", name: "아크테릭스 베타 SL 자켓 XL", category: "Outerwear", price: 650000, original_price: 650000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/-Gg7DZBPxn-7CF43D02-1B1A-4827-8D2F-D881991C07FB.jpg" },
  { brand: "Hysteric Glamour", name: "히스테릭 글래머 메쉬 캡", category: "Accessories", price: 130000, original_price: 130000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/QGjfkeNHRn-8AD319A0-D6C4-4B77-9EBD-5DFC40BD2D0D.jpg" },
  { brand: "Chrome Hearts", name: "크롬하츠 포에버 링 정품", category: "Accessories", price: 350000, original_price: 350000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/0XtDgoc_hd-1775802489885.jpg" },
  { brand: "Vivienne Westwood", name: "비비안 웨스트우드 초커 목걸이", category: "Accessories", price: 180000, original_price: 180000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/TTqihJzo3d-70FD9C12-45B3-45CA-84A4-A7A040883927.jpg" },
  { brand: "Diesel", name: "디젤 빈티지 레더 벨트", category: "Accessories", price: 95000, original_price: 95000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/_h0fRH0QMc-A120D5DF-02A8-455A-A2DF-D0990E15A6AE.jpg" },
  { brand: "RRL", name: "RRL 슬림핏 웨스턴 콘쵸 플란넬 셔츠 M", category: "Tops", price: 200000, original_price: 200000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/JFGrl1M5HR-437B08A2-B3F1-4B5B-A3EE-173BCCC059DA.jpg" },
  { brand: "Dr. Martens", name: "닥터마틴 1461 스무스 블랙 UK4", category: "Shoes", price: 180000, original_price: 180000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/Z0YnGa1kAS-D4E763AF-14DF-409A-AF53-AD6E0473B34A.jpg" },
  { brand: "Anti Social Social Club", name: "안티소셜소셜클럽 마인드 게임 후드 XL", category: "Tops", price: 75000, original_price: 80645, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/urPVjMRYQ2-7671E947-DF3A-4880-B71F-EC71040491ED.jpg" },
  { brand: "OURSELVES", name: "아워셀브스 오가닉 코튼 데님", category: "Pants", price: 80000, original_price: 80000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/eYUcZfwSk2-0002A21F-0E83-42FC-A9EC-BD5874379B9A.jpg" },
  { brand: "Vetements", name: "베트멍 레이어드 셔츠 핑크 네이비 M", category: "Tops", price: 342000, original_price: 380000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/hQI8pUsLST-62F5DD3A-2DE5-45EA-91DF-C7EFB26D4BD5.jpg" },
  { brand: "JiCHOI", name: "지초이 슬림 스커트 팬츠 1size", category: "Pants", price: 85000, original_price: 85000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/dMtsXJ0dIV-980807BA-AB7F-4B35-BDFD-D45C8297AA2A.jpg" },
  { brand: "Pink Floyd", name: "핑크플로이드 x 그레이트풀데드 롱슬리브 티셔츠", category: "Tops", price: 88000, original_price: 110000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/x8ycKC3iaI-819B5421-3782-4CB0-A60D-0994DE265F29.jpg" },
  { brand: "Warehouse & Co", name: "웨어하우스 DSB 2002XX 1953모델 44", category: "Outerwear", price: 550000, original_price: 550000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/ec3187e6dQ-1775382971088.jpg" },
  { brand: "Supreme", name: "슈프림 꼼데가르송 체크워크 자켓 M", category: "Outerwear", price: 420000, original_price: 420000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/nqGGuFTTHA-93A167AF-D1BE-419B-8D8A-C5E7ABFD9C01.jpg" },
  { brand: "Military Surplus", name: "Military Surplus N3B 밀텍 파카 자켓", category: "Outerwear", price: 150000, original_price: 150000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/DjUaFcAU9z-20260211_151022.jpg" },
  { brand: "Stone Island", name: "스톤아일랜드 와펜 가먼트 맨투맨 L", category: "Tops", price: 210000, original_price: 210000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/6-L7oQrNUt-D810E138-E18A-40FF-BF9A-C4C3BE60295A.jpg" },
  { brand: "Patagonia", name: "파타고니아 신칠라 스냅티 L", category: "Tops", price: 110000, original_price: 110000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/jXCWvKWZGq-C87E4EC4-86A2-4361-996D-D3BA99801173.jpg" },
  { brand: "Bandai", name: "이치방쿠지 드래곤볼 스냅컬렉션2", category: "Accessories", price: 45000, original_price: 45000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/xjlrCsxtVG-1773401718314.jpg" },
  { brand: "Toga Pulla", name: "TOGA PULLA 버클 앵클 부츠 37", category: "Shoes", price: 215000, original_price: 231183, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/udOdc05xd_-B7E6FB96-6C58-4B99-9CDB-8D89BFF05803.jpg" },
  { brand: "Loewe", name: "Loewe 브라운 레더 자켓", category: "Outerwear", price: 449000, original_price: 449000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/pF0dJwtF_2-DCD909C1-3B70-49EE-B20B-C3F6C8CEC8AC.jpg" },
  { brand: "Bodyline", name: "Bodyline 로리타 원피스 블랙", category: "Dresses", price: 141300, original_price: 157000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/zuR1tIgFBk-4C9B961E-C091-4FC8-830A-385B08D1430F.jpg" },
  { brand: "Brunello Cucinelli", name: "브루넬로 쿠치넬리 스웨이드 무통 코트", category: "Outerwear", price: 720000, original_price: 1200000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/5CCnwung08-365DCFC5-C15D-49F7-A94F-17065CFBD8BE.jpg" },
  { brand: "Project G/R", name: "Project G/R Zygon 후드 블랙", category: "Tops", price: 269000, original_price: 269000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/lkM0_Ut74S-7FF41E8B-1671-4FBC-99AB-CBC6E1FDC2A3.jpg" },
  { brand: "Protocol Index", name: "Protocol Index Buttivore 집업 후드 화이트", category: "Tops", price: 305000, original_price: 305000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/fPzEMX9WW6-13D27565-0C89-4679-96CA-50B6F4A13259.jpg" },
  { brand: "Emostanceclub", name: "Emostanceclub WASHED VIENNA HORSE PATCH 집업 카키", category: "Tops", price: 240000, original_price: 240000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/2omvzF52DI-AC07B919-D0C8-4B6D-BF33-A16E78F126F8.jpg" },
  { brand: "Rick Owens", name: "Rick Owens Rorterville 집업 후드", category: "Tops", price: 410000, original_price: 410000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/iFssASGpvb-E68A66ED-FFAC-421C-B9FE-5ECCB59A596D.jpg" },
  { brand: "Dr. Martens x Rick Owens", name: "Dr. Martens x Rick Owens 1460 DMXL 부츠 블랙", category: "Shoes", price: 550000, original_price: 550000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/tLNdDFONMR-901E1CAD-7872-44BB-9DCE-1AC4304AFB30.jpg" },
  { brand: "Rick Owens Drkshdw", name: "Rick Owens Drkshdw 할리우드 카고 와이드 팬츠 블랙", category: "Pants", price: 800000, original_price: 800000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/fXdfEtHbXu-565BFD57-CC0D-4EA7-AFC7-C74F4F971181.jpg" },
  { brand: "1199BAZO", name: "1199bazo CAT 브레이슬렛", category: "Accessories", price: 160000, original_price: 200000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/Id-3drdj12-1772202791315.jpg" },
  { brand: "1199BAZO", name: "1199bazo 27club 브레이슬렛", category: "Accessories", price: 160000, original_price: 160000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/fMTS7DWPNu-1772600057021.png" },
  { brand: "Friends+", name: "Friends+ 데님 자켓 블랙 그린", category: "Outerwear", price: 185000, original_price: 185000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/xmglbXXh-x-FAE633D3-EEB1-4D0F-B7B6-D2F93CDEFC60.jpg" },
  { brand: "Sexphobic", name: "Sexphobic 로고 후드티 블랙", category: "Tops", price: 140000, original_price: 140000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/tr-VLIGw9L-EF9ACD29-4420-487C-BB2B-552981EA2D56.jpg" },
  { brand: "Alice", name: "ALICE 하드코어 볼캡 블랙", category: "Accessories", price: 75000, original_price: 75000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/xeC8m2Yror-A297239F-C3F0-40BF-8321-F449C76BF8DF.jpg" },
  { brand: "Vintage", name: "빈티지 블랙 메쉬 반팔 티셔츠", category: "Tops", price: 45000, original_price: 45000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/vsXT9cmUY-D9777CD0-D5B8-4E6B-914C-5C562609317B.jpg" },
  { brand: "Gucci", name: "구찌 GG 토트백", category: "Bags", price: 470000, original_price: 470000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/eKvpPOmk1g-84819193-D2C8-4495-AAC0-35AB1B0F80A8.jpg" },
  { brand: "Burberry", name: "버버리 체크 퀼팅 자켓 베이지", category: "Outerwear", price: 490000, original_price: 490000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/4n54XNSGM5-FF103CB1-6A0B-4182-8B31-E728ABC37AF7.jpg" },
  { brand: "Bottega Veneta", name: "보테가베네타 인트레치아토 카드지갑", category: "Accessories", price: 339000, original_price: 339000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/N2q44jHttB-1A4F4935-FB88-4BED-93B8-3E94AE56F1F4.jpg" },
  { brand: "Mischief", name: "미스치프 ANATOMIE JEAN 데님", category: "Pants", price: 139000, original_price: 139000, image_url: "https://image.production.fruitsfamily.com/public/product/resized%40width620/Uzl5fT9dOI-F5762BAC-EF5E-4167-8000-0642FFCD6610.jpg" },
];

console.log('기존 fruitsfamily 상품 삭제 중...');

setTimeout(() => {
  // 기존 fruitsfamily image url 패턴 상품 삭제 (이전 잘못 매칭된 것들)
  db.run(
    `DELETE FROM products WHERE image_url LIKE 'https://image.production.fruitsfamily.com%' OR image_url LIKE 'https://fruitsfamily.com/api/image%'`,
    function(err) {
      if (err) { console.error('삭제 실패:', err.message); db.close(); return; }
      console.log(`삭제 완료: ${this.changes}개`);
      console.log(`\n새 상품 ${products.length}개 등록 시작...`);

      let inserted = 0;
      let failed = 0;

      function insertNext(i) {
        if (i >= products.length) {
          console.log(`\n✅ 완료! 성공: ${inserted}개 / 실패: ${failed}개`);
          db.close();
          return;
        }
        const p = products[i];
        db.run(
          `INSERT INTO products (brand, name, category, original_price, price, description, stock, image_url)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)`,
          [p.brand, p.name, p.category, p.original_price, p.price, '후루츠패밀리 빈티지 세컨핸드 상품입니다.', 1, p.image_url],
          function(err) {
            if (err) {
              console.error(`  ❌ [${i+1}] ${p.name}: ${err.message}`);
              failed++;
            } else {
              console.log(`  ✓ [${i+1}] ${p.brand} - ${p.name} ₩${p.price.toLocaleString()}`);
              inserted++;
            }
            insertNext(i + 1);
          }
        );
      }

      insertNext(0);
    }
  );
}, 500);
