'use strict';
// 웹 해킹 챌린지 서버 일괄 실행
const { spawn } = require('child_process');
const path = require('path');

const challenges = [
  { name: 'Web-01 소스코드 탐색',  dir: 'web01', port: 3001 },
  { name: 'Web-02 쿠키 조작',      dir: 'web02', port: 3002 },
  { name: 'Web-03 SQL 인젝션',      dir: 'web03', port: 3003 },
  { name: 'Web-04 경로 탐색',       dir: 'web04', port: 3004 },
  { name: 'Web-05 JWT alg:none',    dir: 'web05', port: 3005 },
  { name: 'Web-06 SSTI 명함생성기',     dir: 'web06', port: 3006 },
  { name: 'Web-07 Prototype Pollution', dir: 'web07', port: 3007 },
  { name: 'Web-08 Race Condition',      dir: 'web08', port: 3008 },
];

console.log('='.repeat(50));
console.log('  KonYang CTF - Web Hacking Challenges');
console.log('='.repeat(50));

for (const ch of challenges) {
  const proc = spawn(process.execPath, ['server.js'], {
    cwd: path.join(__dirname, ch.dir),
    stdio: 'inherit',
  });
  proc.on('error', err => console.error(`[${ch.name}] 오류:`, err.message));
  console.log(`▶ ${ch.name} → http://localhost:${ch.port}`);
}

console.log('='.repeat(50));
console.log('모든 챌린지 서버가 시작되었습니다.');
console.log('종료하려면 Ctrl+C 를 누르세요.');
