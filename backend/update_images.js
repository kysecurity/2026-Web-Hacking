// 후루츠패밀리 CDN 이미지 URL로 기존 등록 상품 이미지 업데이트
const db = require('./config/db');

// 마켓 페이지에서 수집한 실제 CDN 썸네일 URL 40개
const imageUrls = [
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/udOdc05xd_-B7E6FB96-6C58-4B99-9CDB-8D89BFF05803.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/pF0dJwtF_2-DCD909C1-3B70-49EE-B20B-C3F6C8CEC8AC.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/zuR1tIgFBk-4C9B961E-C091-4FC8-830A-385B08D1430F.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/5CCnwung08-365DCFC5-C15D-49F7-A94F-17065CFBD8BE.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/lkM0_Ut74S-7FF41E8B-1671-4FBC-99AB-CBC6E1FDC2A3.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/fPzEMX9WW6-13D27565-0C89-4679-96CA-50B6F4A13259.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/2omvzF52DI-AC07B919-D0C8-4B6D-BF33-A16E78F126F8.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/iFssASGpvb-E68A66ED-FFAC-421C-B9FE-5ECCB59A596D.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/tLNdDFONMR-901E1CAD-7872-44BB-9DCE-1AC4304AFB30.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/fXdfEtHbXu-565BFD57-CC0D-4EA7-AFC7-C74F4F971181.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/Id-3drdj12-1772202791315.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/fMTS7DWPNu-1772600057021.png",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/xmglbXXh-x-FAE633D3-EEB1-4D0F-B7B6-D2F93CDEFC60.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/tr-VLIGw9L-EF9ACD29-4420-487C-BB2B-552981EA2D56.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/xeC8m2Yror-A297239F-C3F0-40BF-8321-F449C76BF8DF.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/vsXT9cmUY-D9777CD0-D5B8-4E6B-914C-5C562609317B.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/eKvpPOmk1g-84819193-D2C8-4495-AAC0-35AB1B0F80A8.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/4n54XNSGM5-FF103CB1-6A0B-4182-8B31-E728ABC37AF7.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/N2q44jHttB-1A4F4935-FB88-4BED-93B8-3E94AE56F1F4.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/Uzl5fT9dOI-F5762BAC-EF5E-4167-8000-0642FFCD6610.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/LcvXpumSY0-1D4D78F6-28E3-40A0-895C-E89782F9110D.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/Hz0J7qQ4mY-1E916EED-F6AA-47A1-8BD7-A7B26D25101B.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/NYkxdXHdN_-4D965012-0609-471D-8C84-DBC8178AD1FC.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/ohgVjtN7VK-00E88AB6-1EF8-48AD-9F02-DE5B0149C900.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/JLqSBJQkdx-66E3F928-D938-4D05-88E9-B4B32E3B04D0.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/pyjDZfmdYk-1774875806419.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/LKd31UJMWi-D7030172-3B59-41F3-B99E-4C165BBC4003.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/55OsZSjkJz-DC12CB48-AEE9-40DC-84F2-EC12E444142C.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/B2Kbr0ZoPs--1E380B62-BC47-41BF-B378-CD52ED6A7FC7.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/zFK9xWOUQ5-9883A569-3BAA-49F5-8DB1-516A8046594B.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/VtNw_BTH9p-1735818673904.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/-Is-lVX_PI-92BA4EA2-2813-4FF3-881A-5100532D0FA9.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/RPV3YGNq3C-6946599E-17CA-4BE8-A43B-D06F3500FE30.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/epMCT7fqZQ-F41F7048-E977-4EE3-8062-350082889C78.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/wkl78ZlkXV-AFD27C37-4E03-468E-8DF7-7AC6322F94D3.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/RaxG2A2IU4-932A3966-54A2-49BB-9D17-1FA7F01D3069.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/QLQLy4aSEo-743F93A8-DC0B-4125-9ECB-FE1F33637C39.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/UzUOisSAil-F8B654C8-E71D-4710-8869-BFE57B76D287.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/28kyUJZ33p-1774408738896.jpg",
  "https://image.production.fruitsfamily.com/public/product/resized%40width620/jsDA06e39m-2FBA270C-65AE-4BD5-88DC-7022FD36A111.jpg",
];

// 기존에 등록된 fruitsfamily 상품들의 image_url을 실제 CDN URL로 순서대로 업데이트
setTimeout(() => {
  // image_url이 fruitsfamily.com/api/image 패턴인 상품만 가져와서 업데이트
  db.all(
    `SELECT id FROM products WHERE image_url LIKE 'https://fruitsfamily.com/api/image%' ORDER BY id ASC`,
    [],
    (err, rows) => {
      if (err) { console.error(err); db.close(); return; }

      console.log(`업데이트 대상: ${rows.length}개 상품`);

      let done = 0;
      rows.forEach((row, i) => {
        const newUrl = imageUrls[i % imageUrls.length]; // 이미지가 부족하면 순환
        db.run(
          'UPDATE products SET image_url = ? WHERE id = ?',
          [newUrl, row.id],
          function(err) {
            if (err) {
              console.error(`  ❌ id=${row.id}: ${err.message}`);
            } else {
              console.log(`  ✓ id=${row.id} → URL 업데이트`);
            }
            done++;
            if (done === rows.length) {
              console.log('\n✅ 이미지 URL 업데이트 완료!');
              db.close();
            }
          }
        );
      });
    }
  );
}, 500);
