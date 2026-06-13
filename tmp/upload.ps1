$tempDir = 'C:\Users\user\Desktop\MyCloset_Temp'
if (Test-Path $tempDir) { Remove-Item -Path $tempDir -Recurse -Force }
New-Item -ItemType Directory -Force -Path $tempDir | Out-Null
Copy-Item -Path 'c:\Users\user\Desktop\MyCloset\*' -Destination $tempDir -Recurse -Exclude 'node_modules', 'logs', '.git', 'tmp'
Compress-Archive -Path "$tempDir\*" -DestinationPath 'C:\Users\user\Desktop\MyCloset_Transfer.zip' -Force
$response = curl.exe -s --upload-file "C:\Users\user\Desktop\MyCloset_Transfer.zip" "https://bashupload.com/MyCloset.zip"
Remove-Item -Path $tempDir -Recurse -Force
Remove-Item -Path 'C:\Users\user\Desktop\MyCloset_Transfer.zip' -Force
Write-Output "LINK: $response"
