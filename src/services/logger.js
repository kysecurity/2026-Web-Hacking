'use strict';

/**
 * Winston 구조화 로거
 * - 파일: logs/combined.log (모든 레벨), logs/error.log (error 전용)
 * - 개발 환경: 콘솔에도 출력
 * - JSON 포맷 → log aggregator (Loki / ELK) 로 수집 가능
 */

const winston = require('winston');
const path    = require('path');
const fs      = require('fs');

const LOG_DIR = path.join(__dirname, '..', '..', 'logs');
if (!fs.existsSync(LOG_DIR)) {
  fs.mkdirSync(LOG_DIR, { recursive: true });
}

const logger = winston.createLogger({
  level: process.env.LOG_LEVEL || 'info',

  format: winston.format.combine(
    winston.format.timestamp({ format: 'YYYY-MM-DDTHH:mm:ss.SSSZ' }),
    winston.format.errors({ stack: true }),
    winston.format.json(),
  ),

  transports: [
    // error 전용 파일 (빠른 장애 탐지)
    new winston.transports.File({
      filename: path.join(LOG_DIR, 'error.log'),
      level:    'error',
      maxsize:  10 * 1024 * 1024, // 10MB
      maxFiles: 5,
      tailable: true,
    }),
    // 전체 로그
    new winston.transports.File({
      filename: path.join(LOG_DIR, 'combined.log'),
      maxsize:  20 * 1024 * 1024, // 20MB
      maxFiles: 10,
      tailable: true,
    }),
  ],
});

// 개발/테스트 환경: 콘솔에도 출력
if (process.env.NODE_ENV !== 'production') {
  logger.add(new winston.transports.Console({
    format: winston.format.combine(
      winston.format.colorize(),
      winston.format.printf(({ level, message, timestamp, ...rest }) => {
        const extra = Object.keys(rest).length ? ` ${JSON.stringify(rest)}` : '';
        return `${timestamp} [${level}] ${message}${extra}`;
      }),
    ),
  }));
}

module.exports = logger;
