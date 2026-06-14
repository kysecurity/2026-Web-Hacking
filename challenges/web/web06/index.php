<?php
$message = '';
$uploaded_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $file = $_FILES['image'];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    // ⚠️ 취약점: Content-Type만 검사 (클라이언트가 제어 가능)
    if (!in_array($file['type'], $allowed_types)) {
        $message = '<div class="alert alert-error">❌ 이미지 파일만 업로드할 수 있습니다. (JPEG, PNG, GIF, WEBP)</div>';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $message = '<div class="alert alert-error">❌ 업로드 오류가 발생했습니다.</div>';
    } else {
        $filename = basename($file['name']);  // 원본 파일명 그대로 사용
        $dest = '/var/www/html/uploads/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $uploaded_url = '/uploads/' . htmlspecialchars($filename);
            $message = '<div class="alert alert-success">✅ 업로드 성공! <a href="' . $uploaded_url . '" target="_blank">' . htmlspecialchars($filename) . '</a></div>';
        } else {
            $message = '<div class="alert alert-error">❌ 파일 저장에 실패했습니다.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>SnapShare — 이미지 공유</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #fafafa; }
.navbar { background: #fff; border-bottom: 1px solid #dbdbdb; padding: .8rem 2rem; display: flex; justify-content: space-between; align-items: center; }
.brand { font-size: 1.3rem; font-weight: 800; background: linear-gradient(45deg, #f09433, #e6683c, #dc2743, #cc2366, #bc1888); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.container { max-width: 700px; margin: 2.5rem auto; padding: 0 1rem; }
.upload-card { background: #fff; border: 1px solid #dbdbdb; border-radius: 12px; padding: 2.5rem; }
.upload-card h2 { text-align: center; margin-bottom: .5rem; font-size: 1.3rem; color: #262626; }
.upload-card p { text-align: center; color: #8e8e8e; font-size: .9rem; margin-bottom: 2rem; }
.drop-area { border: 2px dashed #dbdbdb; border-radius: 10px; padding: 3rem 2rem; text-align: center; cursor: pointer; transition: border-color .2s; margin-bottom: 1.5rem; }
.drop-area:hover { border-color: #0095f6; }
.drop-area .icon { font-size: 3rem; margin-bottom: .8rem; }
.drop-area p { color: #8e8e8e; font-size: .9rem; margin-bottom: 0; }
.drop-area input[type=file] { display: none; }
.selected-name { color: #0095f6; font-weight: 600; margin-top: .5rem; font-size: .9rem; }
.btn { width: 100%; padding: .75rem; background: #0095f6; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background .2s; }
.btn:hover { background: #007ac1; }
.btn:disabled { background: #b2dffc; cursor: not-allowed; }
.alert { padding: .85rem 1.1rem; border-radius: 8px; margin-bottom: 1.2rem; font-size: .9rem; }
.alert-success { background: #e8f5e9; border: 1px solid #a5d6a7; color: #2e7d32; }
.alert-success a { color: #1565c0; }
.alert-error { background: #ffebee; border: 1px solid #ef9a9a; color: #c62828; }
.gallery { margin-top: 2rem; }
.gallery h3 { font-size: 1rem; color: #262626; margin-bottom: 1rem; }
.gallery-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: .3rem; }
.gallery-item { aspect-ratio: 1; background: #efefef; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #8e8e8e; font-size: .75rem; }
footer { text-align: center; color: #8e8e8e; font-size: .78rem; padding: 2rem; }
</style>
</head>
<body>
<div class="navbar">
  <span class="brand">SnapShare</span>
  <span style="color:#8e8e8e;font-size:.85rem">이미지 공유 플랫폼</span>
</div>
<div class="container">
  <?= $message ?>
  <div class="upload-card">
    <h2>📷 사진 업로드</h2>
    <p>JPEG, PNG, GIF, WEBP 형식의 이미지를 공유해보세요.</p>
    <form method="POST" enctype="multipart/form-data" id="uploadForm">
      <div class="drop-area" onclick="document.getElementById('fileInput').click()">
        <div class="icon">🖼️</div>
        <p>클릭하거나 파일을 드래그하세요</p>
        <p id="selectedName" class="selected-name"></p>
        <input type="file" name="image" id="fileInput" accept="image/*"
               onchange="document.getElementById('selectedName').textContent = this.files[0]?.name || ''">
      </div>
      <button class="btn" type="submit">업로드</button>
    </form>
  </div>

  <?php if ($uploaded_url): ?>
  <div style="margin-top:1.5rem">
    <img src="<?= $uploaded_url ?>" style="max-width:100%;border-radius:8px;border:1px solid #dbdbdb" alt="업로드된 이미지">
  </div>
  <?php endif; ?>

  <div class="gallery" style="margin-top:2rem">
    <h3>최근 업로드</h3>
    <div class="gallery-grid">
      <div class="gallery-item">사진 없음</div>
      <div class="gallery-item">사진 없음</div>
      <div class="gallery-item">사진 없음</div>
    </div>
  </div>
</div>
<footer>SnapShare &copy; 2025 &mdash; 모든 이미지의 저작권은 업로더에게 있습니다.</footer>
</body>
</html>
