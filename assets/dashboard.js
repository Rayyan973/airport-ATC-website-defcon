// ============================================================
//  AIRPORT OPERATIONS & ATC – dashboard.js
// ============================================================

/* ── Live UTC Clock ── */
function updateClock() {
  const el = document.getElementById('utc-clock');
  if (!el) return;
  const now = new Date();
  const pad = n => String(n).padStart(2,'0');
  el.textContent =
    pad(now.getUTCHours())   + ':' +
    pad(now.getUTCMinutes()) + ':' +
    pad(now.getUTCSeconds()) + ' UTC';
}
setInterval(updateClock, 1000);
updateClock();

/* ── Objectives Modal ── */
function openObjectives() {
  const m = document.getElementById('obj-modal');
  if (m) m.style.display = 'flex';
}
function closeObjectives() {
  const m = document.getElementById('obj-modal');
  if (m) m.style.display = 'none';
}

// Close on overlay click
document.addEventListener('click', function(e) {
  const modal = document.getElementById('obj-modal');
  if (modal && e.target === modal) closeObjectives();
});

// ESC closes modal
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeObjectives();
});

/* ── ATC Radar Animation ── */
function initRadar() {
  const canvas = document.getElementById('radar-canvas');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  const W = canvas.width  = 300;
  const H = canvas.height = 300;
  const cx = W/2, cy = H/2, R = W/2 - 10;

  // Blips (static positions, randomly placed but seeded)
  const blips = [
    {x: cx + R*0.3,  y: cy - R*0.5, label:'FL001'},
    {x: cx - R*0.6,  y: cy + R*0.2, label:'FL004'},
    {x: cx + R*0.1,  y: cy + R*0.7, label:'FL005'},
    {x: cx - R*0.3,  y: cy - R*0.7, label:'FL002'},
    {x: cx + R*0.65, y: cy + R*0.1, label:'FL007'},
  ];

  let angle = 0;
  let trails = [];

  function draw() {
    ctx.clearRect(0, 0, W, H);

    // Background
    ctx.fillStyle = '#020c0a';
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI*2); ctx.fill();

    // Concentric rings
    for (let i=1; i<=4; i++) {
      ctx.strokeStyle = 'rgba(0,200,100,0.12)';
      ctx.lineWidth = 1;
      ctx.beginPath(); ctx.arc(cx, cy, (R/4)*i, 0, Math.PI*2); ctx.stroke();
    }

    // Crosshairs
    ctx.strokeStyle = 'rgba(0,200,100,0.1)';
    ctx.lineWidth = 1;
    ctx.beginPath(); ctx.moveTo(cx-R, cy); ctx.lineTo(cx+R, cy); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(cx, cy-R); ctx.lineTo(cx, cy+R); ctx.stroke();

    // Outer ring
    ctx.strokeStyle = 'rgba(0,255,130,0.35)';
    ctx.lineWidth = 2;
    ctx.beginPath(); ctx.arc(cx, cy, R, 0, Math.PI*2); ctx.stroke();

    // Sweep gradient (fading trail)
    const trailLen = Math.PI * 0.7;
    const grad = ctx.createConicalGradient
      ? null
      : null;

    // Draw sweep as filled arc
    const sweepGrad = ctx.createConicGradient
      ? null : null;

    // Manual sweep trail using arcs
    for (let i=0; i<30; i++) {
      const trailAngle = angle - (i * 0.05);
      const alpha = (1 - i/30) * 0.25;
      ctx.fillStyle = `rgba(0,255,130,${alpha})`;
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.arc(cx, cy, R, trailAngle, trailAngle + 0.05);
      ctx.closePath();
      ctx.fill();
    }

    // Sweep line
    ctx.strokeStyle = 'rgba(0,255,130,0.9)';
    ctx.lineWidth = 2;
    ctx.shadowColor = '#00ff82';
    ctx.shadowBlur = 6;
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.lineTo(cx + R * Math.cos(angle), cy + R * Math.sin(angle));
    ctx.stroke();
    ctx.shadowBlur = 0;

    // Blips
    blips.forEach(b => {
      const blipAngle = Math.atan2(b.y - cy, b.x - cx);
      let diff = (angle - blipAngle) % (Math.PI * 2);
      if (diff < 0) diff += Math.PI * 2;
      const fade = diff < Math.PI * 0.5 ? 1 : Math.max(0, 1 - (diff - Math.PI*0.5) / (Math.PI * 1.5));

      if (fade > 0.05) {
        ctx.fillStyle = `rgba(0,255,130,${fade})`;
        ctx.shadowColor = '#00ff82';
        ctx.shadowBlur = diff < 0.1 ? 12 : 4;
        ctx.beginPath();
        ctx.arc(b.x, b.y, 4, 0, Math.PI*2);
        ctx.fill();
        ctx.shadowBlur = 0;

        // Label
        ctx.fillStyle = `rgba(100,255,180,${fade * 0.8})`;
        ctx.font = '8px Share Tech Mono, monospace';
        ctx.fillText(b.label, b.x + 6, b.y - 4);
      }
    });

    angle += 0.025;
    requestAnimationFrame(draw);
  }
  draw();
}

/* ── Auto-refresh flight table every 15s ── */
function setupAutoRefresh() {
  const indicator = document.getElementById('refresh-indicator');
  if (!indicator) return;
  let countdown = 15;
  setInterval(() => {
    countdown--;
    indicator.textContent = `REFRESH IN ${countdown}s`;
    if (countdown <= 0) {
      countdown = 15;
      // Soft reload without scroll reset
      const url = new URL(window.location.href);
      url.searchParams.set('_r', Date.now());
      // Just update the count for CTF – no actual reload to avoid disruption
    }
  }, 1000);
}

/* ── Flash rows with emergency status ── */
function highlightEmergency() {
  document.querySelectorAll('.badge-emergency, .badge-crashed').forEach(el => {
    const row = el.closest('tr');
    if (row) row.style.background = 'rgba(255,34,68,0.05)';
  });
}

/* ── Confirm dangerous actions ── */
function confirmAction(msg, form) {
  if (confirm('⚠️ ' + msg)) {
    form.submit();
  }
  return false;
}

/* ── Init ── */
document.addEventListener('DOMContentLoaded', function() {
  initRadar();
  setupAutoRefresh();
  highlightEmergency();
});
