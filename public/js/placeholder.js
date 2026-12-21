/* ==========================================================================
   Universe Tech — Placeholder Image Generator (js/placeholder.js)
   Every product/hero image in this template is a generated SVG data-URI.
   Usage on any <img>:
     <img data-ph="Asus VivoBook 15" data-tone="2" data-mode="laptop" alt="">
     optional: data-w / data-h (pixel size, default 480x360)
   data-tone 1..6 picks a soft background palette.
   data-mode picks a device silhouette; if omitted, a mode is inferred from
   the label text, falling back to big initials.
   Pure vanilla JS, no network, no binary files.
   ========================================================================== */
(function () {
  'use strict';

  var TONES = {
    1: { bg: '#eaf0f7', art: '#7d93ad' },
    2: { bg: '#fdeee4', art: '#e08a5a' },
    3: { bg: '#e9f3ea', art: '#5f9d73' },
    4: { bg: '#fdf6e0', art: '#cfa63e' },
    5: { bg: '#f0eaf9', art: '#8f7cc9' },
    6: { bg: '#e8f4f6', art: '#5aa3ad' }
  };

  function esc(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&apos;');
  }

  /* --- device silhouettes, drawn on a 480x360 viewBox ----------------- */
  var SHAPES = {
    laptop: function (c) {
      return '<rect x="160" y="92" width="160" height="104" rx="8" fill="' + c + '"/>' +
        '<rect x="174" y="106" width="132" height="76" rx="4" fill="#ffffff" opacity=".55"/>' +
        '<path d="M132 204 h216 l20 28 h-256 z" fill="' + c + '" opacity=".8"/>';
    },
    desktop: function (c) {
      return '<rect x="196" y="68" width="88" height="180" rx="10" fill="' + c + '"/>' +
        '<rect x="210" y="88" width="60" height="7" rx="3.5" fill="#ffffff" opacity=".6"/>' +
        '<rect x="210" y="104" width="60" height="7" rx="3.5" fill="#ffffff" opacity=".6"/>' +
        '<rect x="210" y="120" width="60" height="7" rx="3.5" fill="#ffffff" opacity=".6"/>' +
        '<circle cx="240" cy="226" r="9" fill="#ffffff" opacity=".7"/>';
    },
    monitor: function (c) {
      return '<rect x="140" y="78" width="200" height="128" rx="10" fill="' + c + '"/>' +
        '<rect x="154" y="92" width="172" height="100" rx="4" fill="#ffffff" opacity=".55"/>' +
        '<rect x="224" y="206" width="32" height="26" fill="' + c + '"/>' +
        '<rect x="192" y="232" width="96" height="10" rx="5" fill="' + c + '"/>';
    },
    phone: function (c) {
      return '<rect x="200" y="58" width="80" height="184" rx="14" fill="' + c + '"/>' +
        '<rect x="212" y="74" width="56" height="142" rx="6" fill="#ffffff" opacity=".55"/>' +
        '<circle cx="240" cy="228" r="7" fill="#ffffff" opacity=".75"/>';
    },
    tablet: function (c) {
      return '<rect x="180" y="68" width="120" height="164" rx="12" fill="' + c + '"/>' +
        '<rect x="192" y="82" width="96" height="136" rx="6" fill="#ffffff" opacity=".55"/>' +
        '<circle cx="240" cy="228" r="6" fill="#ffffff" opacity=".75"/>';
    },
    headset: function (c) {
      return '<path d="M160 192 v-22 a80 80 0 0 1 160 0 v22" fill="none" stroke="' + c + '" stroke-width="16"/>' +
        '<rect x="140" y="182" width="38" height="62" rx="13" fill="' + c + '"/>' +
        '<rect x="302" y="182" width="38" height="62" rx="13" fill="' + c + '"/>' +
        '<rect x="216" y="252" width="48" height="10" rx="5" fill="' + c + '" opacity=".6"/>';
    },
    camera: function (c) {
      return '<rect x="150" y="118" width="180" height="112" rx="14" fill="' + c + '"/>' +
        '<circle cx="240" cy="174" r="34" fill="#ffffff" opacity=".55"/>' +
        '<circle cx="240" cy="174" r="20" fill="' + c + '"/>' +
        '<rect x="196" y="98" width="52" height="26" rx="6" fill="' + c + '" opacity=".8"/>';
    },
    router: function (c) {
      return '<rect x="160" y="182" width="160" height="46" rx="10" fill="' + c + '"/>' +
        '<line x1="192" y1="180" x2="172" y2="122" stroke="' + c + '" stroke-width="10" stroke-linecap="round"/>' +
        '<line x1="288" y1="180" x2="308" y2="122" stroke="' + c + '" stroke-width="10" stroke-linecap="round"/>' +
        '<circle cx="220" cy="205" r="6" fill="#ffffff" opacity=".8"/>' +
        '<circle cx="244" cy="205" r="6" fill="#ffffff" opacity=".8"/>' +
        '<circle cx="268" cy="205" r="6" fill="#ffffff" opacity=".8"/>';
    },
    keyboard: function (c) {
      var s = '<rect x="130" y="140" width="220" height="92" rx="12" fill="' + c + '"/>';
      for (var r = 0; r < 3; r++) {
        for (var k = 0; k < 9; k++) {
          s += '<rect x="' + (144 + k * 23) + '" y="' + (154 + r * 25) + '" width="17" height="15" rx="3" fill="#ffffff" opacity=".55"/>';
        }
      }
      return s + '<rect x="144" y="204" width="80" height="15" rx="3" fill="#ffffff" opacity=".55"/>';
    },
    mouse: function (c) {
      return '<rect x="204" y="70" width="72" height="150" rx="34" fill="' + c + '"/>' +
        '<line x1="240" y1="76" x2="240" y2="118" stroke="#ffffff" stroke-width="6" opacity=".7"/>' +
        '<line x1="204" y1="118" x2="276" y2="118" stroke="#ffffff" stroke-width="5" opacity=".5"/>';
    },
    printer: function (c) {
      return '<rect x="196" y="92" width="88" height="42" rx="6" fill="' + c + '" opacity=".85"/>' +
        '<rect x="150" y="132" width="180" height="88" rx="12" fill="' + c + '"/>' +
        '<rect x="185" y="172" width="110" height="64" rx="4" fill="#ffffff" opacity=".55"/>';
    },
    server: function (c) {
      var s = '<rect x="172" y="66" width="136" height="184" rx="10" fill="' + c + '"/>';
      var ys = [88, 128, 168, 208];
      for (var i = 0; i < ys.length; i++) {
        s += '<rect x="188" y="' + ys[i] + '" width="104" height="8" rx="4" fill="#ffffff" opacity=".55"/>' +
          '<circle cx="276" cy="' + (ys[i] + 26) + '" r="5" fill="#ffffff" opacity=".8"/>';
      }
      return s;
    },
    ups: function (c) {
      return '<path d="M250 66 l-48 84 h36 l-16 86 64-100 h-40 z" fill="' + c + '"/>';
    },
    watch: function (c) {
      return '<rect x="214" y="58" width="52" height="52" rx="10" fill="' + c + '" opacity=".65"/>' +
        '<circle cx="240" cy="182" r="56" fill="' + c + '"/>' +
        '<circle cx="240" cy="182" r="40" fill="#ffffff" opacity=".6"/>' +
        '<rect x="214" y="254" width="52" height="52" rx="10" fill="' + c + '" opacity=".65"/>';
    },
    appliance: function (c) {
      return '<rect x="158" y="96" width="164" height="152" rx="16" fill="' + c + '"/>' +
        '<circle cx="240" cy="172" r="46" fill="#ffffff" opacity=".55"/>' +
        '<circle cx="240" cy="172" r="12" fill="' + c + '"/>';
    },
    generic: function (c) {
      return '<circle cx="240" cy="158" r="62" fill="' + c + '" opacity=".9"/>' +
        '<circle cx="240" cy="158" r="26" fill="#ffffff" opacity=".55"/>';
    }
  };

  var KEYWORDS = [
    ['laptop', 'laptop'], ['notebook', 'laptop'], ['vivobook', 'laptop'],
    ['ideapad', 'laptop'], ['inspiron', 'laptop'], ['latitude', 'laptop'],
    ['pavilion', 'laptop'], [' aspire', 'laptop'], ['macbook', 'laptop'],
    ['desktop', 'desktop'], ['build', 'desktop'], ['tower', 'desktop'],
    ['mini pc', 'desktop'], ['cub', 'desktop'], ['thinkcentre', 'desktop'],
    ['prodesk', 'desktop'], ['optiplex', 'desktop'], ['mac mini', 'desktop'],
    ['monitor', 'monitor'], ['display', 'monitor'], ['screen', 'monitor'],
    ['phone', 'phone'], ['galaxy', 'phone'], ['iphone', 'phone'], ['redmi', 'phone'],
    ['tablet', 'tablet'], ['ipad', 'tablet'], ['tab ', 'tablet'],
    ['headset', 'headset'], ['headphone', 'headset'], ['arctis', 'headset'],
    ['keyboard', 'keyboard'], ['blackwidow', 'keyboard'], ['keypad', 'keyboard'],
    ['mouse', 'mouse'], ['basilisk', 'mouse'], ['g502', 'mouse'], ['superlight', 'mouse'],
    ['camera', 'camera'], ['dslr', 'camera'], ['gopro', 'camera'],
    ['router', 'router'], ['wi-fi', 'router'], ['wifi', 'router'], ['mesh', 'router'],
    ['printer', 'printer'], ['scanner', 'printer'],
    ['server', 'server'], ['nas', 'server'], ['storage', 'server'], ['rack', 'server'],
    ['ups', 'ups'], ['battery', 'ups'], ['power', 'ups'],
    ['watch', 'watch'], ['band', 'watch'],
    ['ac ', 'appliance'], ['fridge', 'appliance'], ['fan', 'appliance'], ['oven', 'appliance'], ['washing', 'appliance']
  ];

  function inferMode(label) {
    var low = ' ' + label.toLowerCase() + ' ';
    for (var i = 0; i < KEYWORDS.length; i++) {
      if (low.indexOf(KEYWORDS[i][0]) !== -1) return KEYWORDS[i][1];
    }
    return null;
  }

  function initialsOf(label) {
    var words = String(label).replace(/[^\p{L}\p{N} ]/gu, '').split(/\s+/).filter(Boolean);
    if (!words.length) return 'UT';
    if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
    return (words[0][0] + words[1][0]).toUpperCase();
  }

  function truncate(s, n) {
    s = String(s);
    return s.length > n ? s.slice(0, n - 1) + '…' : s;
  }

  /* All silhouettes are drawn in a fixed 480x360 coordinate space; w/h only
     set the rendered pixel size (viewBox stays 480x360 so art + label scale). */
  var VB_W = 480, VB_H = 360;

  function makeSvg(label, tone, mode, w, h) {
    var t = TONES[tone] || TONES[1 + (label.length % 6)];
    var c = t.art;
    var inner;

    if (mode && SHAPES[mode]) {
      inner = '<circle cx="240" cy="160" r="108" fill="#ffffff" opacity=".4"/>' + SHAPES[mode](c);
    } else {
      var m = inferMode(label);
      if (m) {
        inner = '<circle cx="240" cy="160" r="108" fill="#ffffff" opacity=".4"/>' + SHAPES[m](c);
      } else {
        inner = '<circle cx="240" cy="160" r="96" fill="#ffffff" opacity=".45"/>' +
          '<text x="240" y="200" font-family="Segoe UI,Arial,sans-serif" font-size="118" ' +
          'font-weight="700" fill="' + c + '" text-anchor="middle">' + esc(initialsOf(label)) + '</text>';
      }
    }

    var labelLine = label
      ? '<text x="240" y="' + (VB_H - 24) + '" font-family="Segoe UI,Arial,sans-serif" font-size="19" ' +
        'fill="#69707c" text-anchor="middle">' + esc(truncate(label, 36)) + '</text>'
      : '';

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + VB_W + ' ' + VB_H + '" ' +
      'width="' + w + '" height="' + h + '" preserveAspectRatio="xMidYMid slice">' +
      '<rect width="' + VB_W + '" height="' + VB_H + '" fill="' + t.bg + '"/>' +
      inner + labelLine +
      '</svg>';
  }

  function apply() {
    var imgs = document.querySelectorAll('img[data-ph]');
    for (var i = 0; i < imgs.length; i++) {
      var img = imgs[i];
      var label = img.getAttribute('data-ph') || '';
      var tone = parseInt(img.getAttribute('data-tone'), 10) || (1 + (label.length % 6));
      var mode = img.getAttribute('data-mode');
      var w = parseInt(img.getAttribute('data-w'), 10) || 480;
      var h = parseInt(img.getAttribute('data-h'), 10) || 360;
      var svg = makeSvg(label, tone, mode, w, h);
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
      if (!img.getAttribute('alt')) img.setAttribute('alt', label);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', apply);
  } else {
    apply();
  }

  /* expose for later pages that inject cards dynamically */
  window.UT = window.UT || {};
  window.UT.placeholder = { apply: apply, makeSvg: makeSvg };
})();
