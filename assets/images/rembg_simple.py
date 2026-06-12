from PIL import Image
import sys

src = sys.argv[1]
dst = sys.argv[2]

img = img.convert("RGBA")

# 이미지 크기 출력
img = Image.open(src).convert("RGBA")
data = img.load()
w, h = img.size

# 배경색 샘플 (4 모서리 평균)
corners = [data[0,0], data[w-1,0], data[0,h-1], data[w-1,h-1]]
bg_r = sum(c[0] for c in corners) // 4
bg_g = sum(c[1] for c in corners) // 4
bg_b = sum(c[2] for c in corners) // 4

print(f"배경색 추정: RGB({bg_r},{bg_g},{bg_b})")
threshold = 60

for y in range(h):
    for x in range(w):
        r, g, b, a = data[x, y]
        dr = abs(int(r) - bg_r)
        dg = abs(int(g) - bg_g)
        db = abs(int(b) - bg_b)
        dist = (dr + dg + db) // 3
        if dist < threshold:
            data[x, y] = (r, g, b, max(0, int(a * (dist / threshold))))

img.save(dst, "PNG")
print(f"저장 완료: {dst}")
