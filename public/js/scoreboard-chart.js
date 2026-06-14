'use strict';

(function () {
  var payload   = null;
  var chart     = null;
  var activeTab = 'score';

  // ms 타임스탬프 → "HH:MM AM/PM" 문자열
  function fmtTime(ms) {
    var d   = new Date(ms);
    var h   = d.getHours();
    var h12 = String(h % 12 || 12).padStart(2, '0');
    var min = String(d.getMinutes()).padStart(2, '0');
    return h12 + ':' + min + ' ' + (h >= 12 ? 'PM' : 'AM');
  }

  // ── 데이터 fetch ─────────────────────────────────────────────
  fetch('/scoreboard/data')
    .then(function (r) { return r.json(); })
    .then(function (data) {
      payload = data;
      renderChart(activeTab);
    })
    .catch(function (err) {
      console.error('[scoreboard-chart] fetch error:', err);
      var ctx = document.getElementById('scoreChart');
      if (ctx) {
        ctx.parentElement.innerHTML =
          '<div class="chart-empty">차트 데이터를 불러오지 못했습니다.</div>';
      }
    });

  // ── 탭 전환 ──────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', function () {
    var tabScore = document.getElementById('tab-score');
    var tabRank  = document.getElementById('tab-rank');
    if (tabScore) {
      tabScore.addEventListener('click', function () {
        activeTab = 'score';
        tabScore.classList.add('active');
        if (tabRank) tabRank.classList.remove('active');
        if (payload) renderChart('score');
      });
    }
    if (tabRank) {
      tabRank.addEventListener('click', function () {
        activeTab = 'rank';
        tabRank.classList.add('active');
        if (tabScore) tabScore.classList.remove('active');
        if (payload) renderChart('rank');
      });
    }
  });

  // ── 차트 렌더 ────────────────────────────────────────────────
  function renderChart(type) {
    var canvas = document.getElementById('scoreChart');
    if (!canvas) return;

    var datasets = type === 'rank'
      ? (payload.rankDatasets || [])
      : (payload.datasets    || []);

    // 데이터가 없으면 빈 메시지
    var hasData = datasets.some(function (ds) {
      return (ds.data || []).some(function (d) { return d && d.y !== null && d.y !== undefined && d.y > 0; });
    });
    if (!hasData) {
      if (chart) { chart.destroy(); chart = null; }
      canvas.parentElement.innerHTML =
        '<div class="chart-empty">제출 데이터가 없습니다.</div>';
      return;
    }

    if (chart) { chart.destroy(); chart = null; }

    // canvas 교체 (destroy 후 잔여 참조 방지)
    var parent = canvas.parentElement;
    parent.removeChild(canvas);
    var newCanvas       = document.createElement('canvas');
    newCanvas.id        = 'scoreChart';
    newCanvas.style.cssText = 'width:100%;height:100%;';
    parent.appendChild(newCanvas);

    var isDarkMode  = !document.documentElement.classList.contains('light-mode');
    var gridColor   = isDarkMode ? '#21262d' : '#e1e4e8';
    var textColor   = isDarkMode ? '#8b949e' : '#656d76';
    var bgColor     = isDarkMode ? '#1c2128' : '#ffffff';
    var borderClr   = isDarkMode ? '#30363d' : '#d0d7de';

    var isRank = type === 'rank';

    // rank 최댓값 (y축 범위용)
    var maxRank = 0;
    if (isRank) {
      datasets.forEach(function (ds) {
        (ds.data || []).forEach(function (d) {
          if (d && d.y !== null && d.y !== undefined) {
            maxRank = Math.max(maxRank, d.y);
          }
        });
      });
    }

    chart = new Chart(newCanvas, {
      type: 'line',
      data: { datasets: datasets },   // labels 없음 — {x,y} 형식
      options: {
        responsive:          true,
        maintainAspectRatio: false,
        animation:           { duration: 300 },
        interaction:         { mode: 'nearest', intersect: false, axis: 'x' },
        scales: {
          x: {
            // ── 실제 ms 타임스탬프 기반 선형 축 ──────────────
            // 시간 간격이 비례하게 표현됨 (CTFd 동일 방식)
            type: 'linear',
            ticks: {
              color:         textColor,
              maxTicksLimit: 8,
              callback: function (val) { return fmtTime(val); },
            },
            grid: { color: gridColor },
          },
          y: {
            title: {
              display: true,
              text:    isRank ? 'Rank' : 'Score',
              color:   textColor,
              font:    { size: 11 },
            },
            reverse:     isRank,
            beginAtZero: !isRank,
            min:         isRank ? 1 : 0,
            max:         isRank ? (maxRank + 0.5) : undefined,
            ticks: {
              color:    textColor,
              stepSize: isRank ? 1 : undefined,
              callback: function (v) {
                if (isRank) return Number.isInteger(v) ? v + '위' : '';
                return v >= 1000
                  ? (v / 1000).toFixed(v % 1000 === 0 ? 0 : 1) + 'k'
                  : v;
              },
            },
            grid: { color: gridColor },
          },
        },
        plugins: {
          legend: {
            position: 'top',
            align:    'start',
            labels: {
              color:         isDarkMode ? '#c9d1d9' : '#1f2328',
              boxWidth:      12,
              boxHeight:     12,
              usePointStyle: true,
              pointStyle:    'circle',
              font:          { size: 11 },
              padding:       14,
            },
          },
          tooltip: {
            backgroundColor: bgColor,
            borderColor:     borderClr,
            borderWidth:     1,
            titleColor:      textColor,
            bodyColor:       isDarkMode ? '#c9d1d9' : '#1f2328',
            padding:         10,
            callbacks: {
              title: function (items) {
                return items.length ? fmtTime(items[0].parsed.x) : '';
              },
              label: function (item) {
                var v = item.parsed.y;
                if (v === null || v === undefined) return null;
                return '  ' + item.dataset.label + ': ' +
                  (isRank ? v + '위' : v.toLocaleString() + '점');
              },
            },
          },
        },
      },
    });
  }
})();
