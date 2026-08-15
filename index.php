<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/BillCalculator.php';

// Server-rendered defaults (so the page shows a real PHP-calculated example on first load)
$defaultUnits  = 180;
$defaultResult = BillCalculator::calculate((float) $defaultUnits);
$slabDefs      = BillCalculator::getSlabDefinitions();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>VOLTMETER · Electricity Bill Calculator</title>
<meta name="description" content="Slab-based electricity bill calculator with a live mechanical meter readout.">

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Fonts: Inter stands in for the licensed Sohne/SF Pro Display pairing, used at light weights with tight tracking -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<!-- Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

<link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ambient glow background -->
<div class="glow glow-a"></div>
<div class="glow glow-b"></div>
<div class="grid-overlay"></div>

<!-- ============ NAV ============ -->
<header class="site-nav">
  <div class="brand">
    <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
    <span class="brand-text">VOLT<span class="brand-accent">METER</span></span>
  </div>

  <!-- Desktop floating pill -->
  <nav class="pill-nav d-none d-lg-flex" id="pillNav">
    <a href="#meter" class="pill-link active" data-section="meter"><i class="bi bi-speedometer2"></i><span>Meter</span></a>
    <a href="#tariff" class="pill-link" data-section="tariff"><i class="bi bi-layers-half"></i><span>Tariff</span></a>
    <a href="#about" class="pill-link" data-section="about"><i class="bi bi-info-circle"></i><span>About</span></a>
    <span class="pill-indicator"></span>
  </nav>

  <!-- Mobile hamburger -->
  <button class="hamburger d-lg-none" id="hamburgerBtn" aria-label="Toggle menu" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
</header>

<!-- Mobile slide-down glass menu -->
<nav class="mobile-menu" id="mobileMenu">
  <a href="#meter" class="mobile-link" data-section="meter"><i class="bi bi-speedometer2"></i> Meter</a>
  <a href="#tariff" class="mobile-link" data-section="tariff"><i class="bi bi-layers-half"></i> Tariff</a>
  <a href="#about" class="mobile-link" data-section="about"><i class="bi bi-info-circle"></i> About</a>
</nav>

<main>
<!-- ============ METER / HERO SECTION ============ -->
<section id="meter" class="section meter-section">
  <div class="container">

    <div class="section-eyebrow"><i class="bi bi-cpu"></i> Live PHP-powered reading</div>
    <h1 class="section-title">Read your meter.<br>Know your bill.</h1>
    <p class="section-lead">Enter your units — the digits below turn like a real electromechanical meter, and every reading is calculated server-side in PHP against the slab tariff.</p>

    <div class="meter-layout">

      <!-- Physical meter box -->
      <div class="meter-box glass-panel">
        <div class="meter-box-header">
          <div class="meter-plate">
            <span class="meter-plate-title">UTILITY&nbsp;METER</span>
            <span class="meter-plate-sub">MODEL VM-350 · SINGLE PHASE</span>
          </div>
          <div class="meter-status">
            <span class="status-dot" id="statusDot"></span>
            <span id="statusLabel">STANDBY</span>
          </div>
        </div>

        <div class="meter-glass">
          <div class="reel-block">
            <span class="reel-caption">UNITS CONSUMED · kWh</span>
            <div class="odometer" id="unitsOdometer" data-digits="5"></div>
          </div>

          <div class="reel-divider"></div>

          <div class="reel-block">
            <span class="reel-caption">AMOUNT PAYABLE · ₹</span>
            <div class="odometer odometer-cost" id="costOdometer" data-digits="5" data-frac-digits="2">
              <span class="rupee-sign">₹</span>
            </div>
          </div>

          <div class="meter-sheen"></div>
        </div>

        <div class="meter-footer">
          <div class="led-row">
            <span class="led led-a" id="ledA"></span>
            <span class="led led-b" id="ledB"></span>
            <span class="led led-c" id="ledC"></span>
          </div>
          <span class="meter-serial">SN&nbsp;204-771-093</span>
        </div>
      </div>

      <!-- Input + breakdown -->
      <div class="control-panel glass-panel">
        <label for="unitsInput" class="control-label">Units consumed this cycle</label>
        <div class="input-row">
          <input type="number" id="unitsInput" class="units-input" min="0" max="999999" step="1" value="<?= (int) $defaultUnits ?>" inputmode="numeric" placeholder="e.g. 180">
          <span class="input-suffix">kWh</span>
        </div>
        <input type="range" id="unitsSlider" class="units-slider" min="0" max="600" step="1" value="<?= (int) $defaultUnits ?>">

        <div class="control-hint" id="controlHint">Calculated live via <code>api/calculate.php</code></div>

        <hr class="control-hr">

        <div class="breakdown" id="breakdownList" aria-live="polite">
          <!-- filled by JS, server-rendered fallback below -->
          <?php foreach ($defaultResult['breakdown'] as $row): ?>
            <?php if ($row['unitsUsed'] <= 0) continue; ?>
            <div class="breakdown-row">
              <div class="breakdown-row-top">
                <span class="breakdown-label"><?= htmlspecialchars($row['label']) ?></span>
                <span class="breakdown-amount">₹<?= number_format($row['amount'], 2) ?></span>
              </div>
              <div class="breakdown-bar">
                <div class="breakdown-bar-fill" style="width:<?= min(100, ($row['unitsUsed'] / max(1, $defaultResult['units'])) * 100) ?>%"></div>
              </div>
              <div class="breakdown-row-sub"><?= (int) $row['unitsUsed'] ?> units × ₹<?= number_format($row['rate'], 2) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="total-row">
          <span>Total payable</span>
          <span id="totalPayable">₹<?= number_format($defaultResult['total'], 2) ?></span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ============ TARIFF SECTION ============ -->
<section id="tariff" class="section tariff-section">
  <div class="container">
    <div class="section-eyebrow"><i class="bi bi-layers-half"></i> Slab structure</div>
    <h2 class="section-title">The tariff card</h2>
    <p class="section-lead">Charges are calculated progressively — each slab only taxes the units that fall inside it, not the whole reading.</p>

    <div class="tariff-grid">
      <?php foreach ($slabDefs as $i => $slab): ?>
        <?php
          $icons = ['bi-1-circle', 'bi-2-circle', 'bi-3-circle', 'bi-lightning-fill'];
          $isLast = $i === count($slabDefs) - 1;
        ?>
        <div class="tariff-card glass-panel <?= $isLast ? 'tariff-card-peak' : '' ?>">
          <div class="tariff-icon"><i class="bi <?= $icons[$i] ?>"></i></div>
          <div class="tariff-range"><?= htmlspecialchars($slab['label']) ?></div>
          <div class="tariff-rate">₹<?= number_format($slab['rate'], 2) ?><span>/unit</span></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="glass-panel tariff-table-wrap">
      <table class="table tariff-table mb-0">
        <thead>
          <tr>
            <th>Slab</th>
            <th>Unit range</th>
            <th>Rate</th>
            <th class="text-end">Max charge in slab</th>
          </tr>
        </thead>
        <tbody>
          <?php $cum = 0; foreach ($slabDefs as $i => $slab):
            $size = is_infinite($slab['size']) ? null : $slab['size'];
            $maxCharge = $size ? $size * $slab['rate'] : null;
          ?>
          <tr>
            <td>Slab <?= $i + 1 ?></td>
            <td><?= htmlspecialchars($slab['label']) ?></td>
            <td>₹<?= number_format($slab['rate'], 2) ?> / unit</td>
            <td class="text-end"><?= $maxCharge ? '₹' . number_format($maxCharge, 2) : '—' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- ============ ABOUT SECTION ============ -->
<section id="about" class="section about-section">
  <div class="container">
    <div class="section-eyebrow"><i class="bi bi-info-circle"></i> How it works</div>
    <h2 class="section-title">About this meter</h2>

    <div class="about-grid">
      <div class="glass-panel about-card">
        <div class="about-card-icon"><i class="bi bi-hdd-network"></i></div>
        <h3>Server-side calculation</h3>
        <p>Every reading is sent to <code>api/calculate.php</code>, where a PHP class applies the four-slab tariff and returns the exact energy charge as JSON — nothing is faked in the browser.</p>
      </div>
      <div class="glass-panel about-card">
        <div class="about-card-icon"><i class="bi bi-arrow-repeat"></i></div>
        <h3>Real-time reel animation</h3>
        <p>Each digit is an independent mechanical reel. When a new reading arrives, jQuery rotates only the digits that changed — just like the drum counters on a physical meter.</p>
      </div>
      <div class="glass-panel about-card">
        <div class="about-card-icon"><i class="bi bi-phone"></i></div>
        <h3>Built for every screen</h3>
        <p>The layout is Bootstrap 5 underneath, with a floating pill for desktop navigation and a collapsible glass menu on mobile, so the meter stays legible on any device.</p>
      </div>
    </div>

    <div class="glass-panel about-note">
      <i class="bi bi-quote"></i>
      <p>Built as a demo of a PHP-backed slab electricity billing engine, styled as a dark, glassmorphic control panel with a working mechanical odometer.</p>
    </div>
  </div>
</section>
</main>

<footer class="site-footer">
  <div class="container">
    <span>© <?= date('Y') ?> VoltMeter · PHP + Bootstrap + jQuery demo</span>
  </div>
</footer>

<!-- jQuery + Bootstrap -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>
