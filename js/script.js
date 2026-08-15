$(function () {
  "use strict";

  /* ------------------------------------------------------------------
     1. Build the mechanical odometer reels
  ------------------------------------------------------------------ */
  function buildReel($container, extraClass) {
    var $strip = $('<div class="reel-strip"></div>');
    for (var n = 0; n <= 9; n++) {
      $strip.append("<span>" + n + "</span>");
    }
    var $reel = $('<div class="digit-reel"></div>');
    if (extraClass) $reel.addClass(extraClass);
    $reel.append($strip);
    $container.append($reel);
    return $strip;
  }

  function buildOdometer($el) {
    var digits = parseInt($el.data("digits"), 10) || 5;
    var $reels = [];
    for (var i = 0; i < digits; i++) {
      $reels.push(buildReel($el));
    }
    return $reels;
  }

  // Builds a combined "whole . fraction" reel row (used for the cost meter)
  function buildOdometerWithFraction($el) {
    var wholeDigits = parseInt($el.data("digits"), 10) || 5;
    var fracDigits = parseInt($el.data("frac-digits"), 10) || 0;
    var wholeReels = [];
    var fracReels = [];

    for (var i = 0; i < wholeDigits; i++) {
      wholeReels.push(buildReel($el));
    }
    if (fracDigits > 0) {
      $el.append('<span class="reel-dot">.</span>');
      for (var j = 0; j < fracDigits; j++) {
        fracReels.push(buildReel($el, "digit-reel-frac"));
      }
    }
    return { whole: wholeReels, frac: fracReels };
  }

  var $unitsOdo = $("#unitsOdometer");
  var $costOdo = $("#costOdometer");
  var unitsDigitCount = parseInt($unitsOdo.data("digits"), 10);

  var unitsReels = buildOdometer($unitsOdo);
  var costParts = buildOdometerWithFraction($costOdo);
  var costWholeDigitCount = costParts.whole.length;
  var costFracDigitCount = costParts.frac.length;

  function setOdometer(reels, digitCount, value, reelHeight) {
    var h = reelHeight || 40;
    var str = String(Math.max(0, Math.floor(value))).slice(-digitCount);
    str = str.padStart(digitCount, "0");
    for (var i = 0; i < digitCount; i++) {
      var digit = parseInt(str[i], 10);
      reels[i].css("transform", "translateY(-" + digit * h + "px)");
    }
  }

  function setCostOdometer(totalAmount) {
    var fixed = Math.max(0, totalAmount).toFixed(2);
    var parts = fixed.split(".");
    setOdometer(costParts.whole, costWholeDigitCount, parseInt(parts[0], 10) || 0, 40);
    setOdometer(costParts.frac, costFracDigitCount, parseInt(parts[1], 10) || 0, 30);
  }

  /* ------------------------------------------------------------------
     2. Pill nav + mobile menu (shared active-state logic)
  ------------------------------------------------------------------ */
  var $pillLinks = $(".pill-link");
  var $pillIndicator = $(".pill-indicator");
  var $mobileLinks = $(".mobile-link");
  var $sections = $("#meter, #tariff, #about");

  function moveIndicator($target) {
    if (!$target.length) return;
    $pillIndicator.css({
      transform: "translateX(" + $target.position().left + "px)",
      width: $target.outerWidth() + "px"
    });
  }

  function setActiveSection(id) {
    $pillLinks.removeClass("active");
    var $activePill = $pillLinks.filter('[data-section="' + id + '"]').addClass("active");
    moveIndicator($activePill);

    $mobileLinks.removeClass("active");
    $mobileLinks.filter('[data-section="' + id + '"]').addClass("active");
  }

  // Scrollspy via IntersectionObserver
  if ("IntersectionObserver" in window) {
    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            setActiveSection(entry.target.id);
          }
        });
      },
      { rootMargin: "-45% 0px -45% 0px", threshold: 0 }
    );
    $sections.each(function () { observer.observe(this); });
  }

  $(window).on("load resize", function () {
    var $active = $pillLinks.filter(".active");
    moveIndicator($active.length ? $active : $pillLinks.first());
  });

  // click handlers just close mobile menu; smooth scroll handled by CSS + anchor
  $(".pill-link, .mobile-link").on("click", function () {
    closeMobileMenu();
  });

  /* ------------------------------------------------------------------
     3. Hamburger / mobile menu
  ------------------------------------------------------------------ */
  var $hamburger = $("#hamburgerBtn");
  var $mobileMenu = $("#mobileMenu");

  function openMobileMenu() {
    $hamburger.addClass("open").attr("aria-expanded", "true");
    $mobileMenu.addClass("open");
  }
  function closeMobileMenu() {
    $hamburger.removeClass("open").attr("aria-expanded", "false");
    $mobileMenu.removeClass("open");
  }
  $hamburger.on("click", function () {
    $mobileMenu.hasClass("open") ? closeMobileMenu() : openMobileMenu();
  });
  $(document).on("click", function (e) {
    if (
      $mobileMenu.hasClass("open") &&
      !$(e.target).closest("#mobileMenu, #hamburgerBtn").length
    ) {
      closeMobileMenu();
    }
  });

  /* ------------------------------------------------------------------
     4. Live PHP-backed calculation
  ------------------------------------------------------------------ */
  var $unitsInput = $("#unitsInput");
  var $unitsSlider = $("#unitsSlider");
  var $statusDot = $("#statusDot");
  var $statusLabel = $("#statusLabel");
  var $breakdownList = $("#breakdownList");
  var $totalPayable = $("#totalPayable");
  var $leds = [$("#ledA"), $("#ledB"), $("#ledC")];

  var debounceTimer = null;

  function setStatus(state) {
    // state: 'idle' | 'loading' | 'live' | 'error'
    $statusDot.removeClass("live");
    if (state === "loading") {
      $statusLabel.text("READING…");
    } else if (state === "live") {
      $statusDot.addClass("live");
      $statusLabel.text("LIVE");
    } else if (state === "error") {
      $statusLabel.text("ERROR");
    } else {
      $statusLabel.text("STANDBY");
    }
  }

  function renderBreakdown(breakdown, totalUnits) {
    $breakdownList.empty();

    var active = breakdown.filter(function (row) { return row.unitsUsed > 0; });

    if (!active.length) {
      $breakdownList.append(
        '<div class="breakdown-row-sub">No consumption recorded yet.</div>'
      );
      return;
    }

    active.forEach(function (row) {
      var pct = totalUnits > 0 ? Math.min(100, (row.unitsUsed / totalUnits) * 100) : 0;
      var $row = $(
        '<div class="breakdown-row">' +
          '<div class="breakdown-row-top">' +
            '<span class="breakdown-label"></span>' +
            '<span class="breakdown-amount"></span>' +
          '</div>' +
          '<div class="breakdown-bar"><div class="breakdown-bar-fill" style="width:0%"></div></div>' +
          '<div class="breakdown-row-sub"></div>' +
        '</div>'
      );
      $row.find(".breakdown-label").text(row.label);
      $row.find(".breakdown-amount").text("₹" + row.amount.toFixed(2));
      $row.find(".breakdown-row-sub").text(
        Math.round(row.unitsUsed) + " units × ₹" + row.rate.toFixed(2)
      );
      $breakdownList.append($row);

      requestAnimationFrame(function () {
        $row.find(".breakdown-bar-fill").css("width", pct + "%");
      });
    });
  }

  function lightLeds(units) {
    // simple visual cue: more LEDs light as consumption climbs through slabs
    $leds[0].toggleClass("on", units > 0);
    $leds[1].toggleClass("on", units > 150);
    $leds[2].toggleClass("on", units > 250);
  }

  function fetchAndRender(units) {
    setStatus("loading");

    $.post("api/calculate.php", { units: units })
      .done(function (res) {
        if (!res.ok) {
          setStatus("error");
          return;
        }
        var data = res.data;
        var totalStr = data.total.toFixed(2);

        setOdometer(unitsReels, unitsDigitCount, data.units, 40);
        setCostOdometer(data.total);
        $totalPayable.text("₹" + totalStr);

        renderBreakdown(data.breakdown, data.units);
        lightLeds(data.units);
        setStatus("live");
      })
      .fail(function () {
        setStatus("error");
      });
  }

  function handleInputChange(units) {
    units = Math.max(0, Math.min(999999, units || 0));
    $unitsInput.val(units);
    if (units <= 600) $unitsSlider.val(units);

    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(function () {
      fetchAndRender(units);
    }, 220);
  }

  $unitsInput.on("input", function () {
    handleInputChange(parseInt($(this).val(), 10));
  });

  $unitsSlider.on("input", function () {
    handleInputChange(parseInt($(this).val(), 10));
  });

  /* ------------------------------------------------------------------
     5. Initial paint — animate reels up from zero on load
  ------------------------------------------------------------------ */
  setOdometer(unitsReels, unitsDigitCount, 0, 40);
  setCostOdometer(0);

  setTimeout(function () {
    fetchAndRender(parseInt($unitsInput.val(), 10) || 0);
    var $active = $pillLinks.filter(".active");
    moveIndicator($active.length ? $active : $pillLinks.first());
  }, 350);
});
