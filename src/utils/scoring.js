'use strict';

/**
 * calcEarnedPoints — 제출 시점 기준 획득 점수 계산
 *
 * @param {object} challenge  - { points, min_points, decay_per_minute, release_at }
 * @param {Date|string} submittedAt - 제출 시각
 * @returns {number} 실제 획득 점수 (정수)
 */
function calcEarnedPoints(challenge, submittedAt) {
  const decay = Number(challenge.decay_per_minute);
  if (!decay || decay === 0) {
    return challenge.points;
  }

  const releaseMs = new Date(challenge.release_at).getTime();
  const submitMs  = new Date(submittedAt).getTime();
  const t = Math.max(0, (submitMs - releaseMs) / 60000); // minutes
  const raw = challenge.points - decay * t;
  return Math.max(Number(challenge.min_points) || 0, Math.floor(raw));
}

/**
 * calcCurrentPoints — 현재 시각 기준 표시용 점수 (문제 목록/상세 표시)
 *
 * @param {object} challenge  - { points, min_points, decay_per_minute, release_at }
 * @returns {number}
 */
function calcCurrentPoints(challenge) {
  return calcEarnedPoints(challenge, new Date());
}

module.exports = { calcEarnedPoints, calcCurrentPoints };
