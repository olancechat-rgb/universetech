/* Universe Tech — currency formatter (js/money.js)
   Mirrors App\Support\Money::format() using the config the public layout prints
   into window.UT.currency, so client-side totals follow Settings → Currency. */
(function () {
  'use strict';

  window.UT = window.UT || {};

  var cfg = window.UT.currency || {};
  var symbol = cfg.symbol || '\u09f3';
  var position = cfg.position === 'after' ? 'after' : 'before';
  var decimals = Math.max(0, Math.min(4, parseInt(cfg.decimals, 10) || 0));
  var sep = (typeof cfg.sep === 'string') ? cfg.sep : ',';
  var grouping = cfg.grouping === 'international' ? 'international' : 'south_asian';

  function money(amount, withSymbol) {
    var v = Number(amount) || 0;
    var neg = v < 0;
    v = Math.abs(v);

    var s = v.toFixed(decimals);
    var dot = s.indexOf('.');
    var int = dot >= 0 ? s.slice(0, dot) : s;
    var frac = dot >= 0 ? s.slice(dot + 1) : null;

    if (sep !== '') {
      if (grouping === 'south_asian') {
        if (int.length > 3) {
          var tail = int.slice(-3);
          var head = int.slice(0, -3);
          head = head.replace(/\B(?=(\d{2})+(?!\d))/g, function () { return sep; });
          int = head + sep + tail;
        }
      } else {
        int = int.replace(/\B(?=(\d{3})+(?!\d))/g, function () { return sep; });
      }
    }

    var num = int + (frac !== null ? '.' + frac : '');
    var sign = neg ? '-' : '';

    if (withSymbol === false) return sign + num;

    return position === 'after' ? sign + num + ' ' + symbol : sign + symbol + num;
  }

  window.UT.money = money;
})();
