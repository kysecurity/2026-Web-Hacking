from rembg import remove
from PIL import Image
import sys

src = sys.argv[1]
dst = sys.argv[2]

print(f"처리 중: {src}")
with open(src, "rb") as f:
    data = f.read()

result = remove(data)

with open(dst, "wb") as f:
    f.write(result)

print(f"완료: {dst}")
