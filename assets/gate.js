(function () {
  'use strict';
  if (!window.TC) return;
  var C = window.TC, gate = document.getElementById('gate');
  var msg = document.getElementById('gateMsg');

  function applyGateTheme() {
    var root = document.documentElement;
    var name = C.attr(root, 'data-theme', 'system');
    var dark = name === 'dark';
    if (name === 'system') {
      dark = !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }
    C.removeClass(root, 'theme-light');
    C.removeClass(root, 'theme-dark');
    C.addClass(root, dark ? 'theme-dark' : 'theme-light');
  }
  applyGateTheme();
  if (window.matchMedia) {
    try {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      if (mq.addEventListener) mq.addEventListener('change', applyGateTheme);
      else if (mq.addListener) mq.addListener(applyGateTheme);
    } catch (themeErr) {}
  }
  var panels = {
    geetest: document.getElementById('panel-geetest'),
    altcha: document.getElementById('panel-altcha'),
    gocaptcha: document.getElementById('panel-gocaptcha'),
    pow: document.getElementById('panel-pow')
  };
  var swAltcha = document.getElementById('switchAltcha');
  var swGocaptcha = document.getElementById('switchGocaptcha');
  var swPow = document.getElementById('switchPow');
  var swOnline = document.getElementById('switchOnline');
  var has = {
    geetest: C.attr(gate, 'data-geetest', '0') === '1',
    altcha: C.attr(gate, 'data-altcha', '0') === '1',
    gocaptcha: C.attr(gate, 'data-gocaptcha', '0') === '1',
    pow: C.attr(gate, 'data-pow', '0') === '1'
  };
  var captchaObj = null, gtStarted = false, gtTimer = null;
  var altchaStarted = false, altchaBound = false, altchaVerifying = false, altchaFallbackTimer = null;
  var gcStarted = false, gcObj = null, gcLoading = false, gcFallbackTimer = null, gcToken = '', gcChecking = false;

  function setMsg(t) { C.text(msg, t || ''); }
  function showPanel(name) {
    for (var k in panels) if (panels.hasOwnProperty(k)) C.visible(panels[k], k === name);
    C.visible(swAltcha, has.altcha && name !== 'altcha');
    C.visible(swGocaptcha, has.gocaptcha && name !== 'gocaptcha');
    C.visible(swPow, has.pow && name !== 'pow');
    C.visible(swOnline, has.geetest && name !== 'geetest');
    setMsg('');
  }
  function enter() {
    setMsg('验证成功，正在进入...');
    var next = C.attr(gate, 'data-next', '');
    if (/^person\.php\?id=[A-Za-z0-9_-]{1,40}(?:&from=\d{1,6})?$/.test(next)) window.location.href = next;
    else window.location.reload();
  }
  function canAltcha() {
    return !!(window.customElements && window.Promise && window.fetch
      && window.customElements.get && window.customElements.get('altcha-widget')
      && document.getElementById('altchaWidget'));
  }
  function canGocaptcha() {
    return !!(window.GoCaptcha && window.GoCaptcha.Slide && document.getElementById('gocaptchaMount'));
  }
  function fallback(from) {
    if (has.altcha && from !== 'altcha' && canAltcha()) {
      showPanel('altcha'); initAltcha();
    } else if (has.gocaptcha && from !== 'gocaptcha' && canGocaptcha()) {
      showPanel('gocaptcha'); initGoCaptcha();
    } else if (has.pow) {
      showPanel('pow');
    } else {
      setMsg('所有验证方式均不可用，请联系管理员');
    }
  }

  C.on(swAltcha, 'click', function (e) {
    e.preventDefault();
    if (!has.altcha) return;
    if (!canAltcha()) { setMsg('当前浏览器不支持 ALTCHA，切换到滑块验证'); fallback('altcha'); return; }
    showPanel('altcha'); initAltcha();
  });
  C.on(swGocaptcha, 'click', function (e) {
    e.preventDefault();
    if (!has.gocaptcha) return;
    if (!canGocaptcha()) { setMsg('滑块组件不可用，切换到计算验证'); if (has.pow) showPanel('pow'); return; }
    showPanel('gocaptcha');
    if (gcStarted) loadGocaptcha(); else initGoCaptcha();
  });
  C.on(swPow, 'click', function (e) { e.preventDefault(); showPanel('pow'); });
  C.on(swOnline, 'click', function (e) { e.preventDefault(); showPanel('geetest'); initGeetestFlow(); });

  function initGeetestFlow() {
    if (gtStarted) return;
    gtStarted = true;
    var btn = document.getElementById('gateBtn');
    if (typeof window.initGeetest4 !== 'function') {
      setMsg('在线验证脚本加载失败，自动切换离线验证');
      gtTimer = setTimeout(function () { fallback('geetest'); }, 800);
      return;
    }
    var ready = false;
    gtTimer = setTimeout(function () {
      if (!ready) { setMsg('在线验证超时，自动切换离线验证'); setTimeout(function () { fallback('geetest'); }, 800); }
    }, 5000);
    try {
      window.initGeetest4({ captchaId: C.attr(gate, 'data-captcha-id', ''), product: 'bind' }, function (obj) {
        ready = true; clearTimeout(gtTimer); captchaObj = obj;
        obj.onSuccess(function () {
          var r = obj.getValidate();
          if (!r || !r.lot_number) { setMsg('验证数据异常，请重新验证'); return; }
          btn.disabled = true;
          C.xhr('verify.php', { lot_number: r.lot_number, captcha_output: r.captcha_output, pass_token: r.pass_token, gen_time: r.gen_time }, function (j) {
            if (j.ok) enter(); else { setMsg(j.msg); btn.disabled = false; }
          });
        });
        obj.onError(function () { setMsg('在线验证服务异常，切换离线验证'); setTimeout(function () { fallback('geetest'); }, 800); });
        if (obj.onClose) obj.onClose(function () { btn.disabled = false; });
      });
    } catch (e) {
      setMsg('在线验证不兼容，自动切换离线验证');
      setTimeout(function () { fallback('geetest'); }, 800);
    }
    C.on(btn, 'click', function () {
      if (captchaObj) captchaObj.showCaptcha(); else setMsg('验证组件尚未就绪，请稍候');
    });
  }

  function bindAltcha(widget) {
    function onVerified(e) {
      if (altchaVerifying) return;
      var payload = e && e.detail && e.detail.payload ? e.detail.payload : '';
      if (!payload) {
        var hidden = document.querySelector('input[name="altcha"]');
        if (hidden) payload = hidden.value;
      }
      if (!payload) { setMsg('验证结果为空，请重新验证'); try { widget.reset(); } catch (x) {} return; }
      altchaVerifying = true;
      setMsg('正在确认验证结果...');
      C.xhr('altcha.php?action=verify', { action: 'verify', altcha: payload }, function (j) {
        if (j.ok) { enter(); return; }
        altchaVerifying = false;
        setMsg(j.msg || '人机验证未通过，请重试');
        try { widget.reset(); } catch (x) {}
      });
    }
    C.on(widget, 'verified', onVerified);
    C.on(widget, 'statechange', function (e) {
      var st = e && e.detail ? e.detail.state : '';
      if (st === 'error') {
        setMsg('ALTCHA 组件加载失败，正在切换滑块验证');
        if (!altchaFallbackTimer) altchaFallbackTimer = setTimeout(function () {
          altchaFallbackTimer = null;
          fallback('altcha');
        }, 1000);
      } else if (st === 'expired') {
        setMsg('验证已过期，请重新验证');
      }
    });
    C.on(widget, 'expired', function () {
      setMsg('验证已过期，请重新验证');
    });
  }

  function initAltcha() {
    if (altchaStarted) return;
    if (!has.altcha) return;
    if (!canAltcha()) {
      setMsg('当前浏览器不支持 ALTCHA，尝试切换滑块验证');
      setTimeout(function () { fallback('altcha'); }, 500);
      return;
    }
    altchaStarted = true;
    var widget = document.getElementById('altchaWidget');
    if (altchaBound) return;
    altchaBound = true;
    C.xhr('altcha.php', { action: 'probe' }, function (probe) {
      if (!probe.ok) {
        altchaStarted = false;
        altchaBound = false;
        setMsg('ALTCHA 服务不可用，正在切换滑块验证');
        setTimeout(function () { fallback('altcha'); }, 600);
        return;
      }
      bindAltcha(widget);
    });
  }

  function loadGocaptcha() {
    if (!gcObj || gcLoading) return;
    gcLoading = true;
    C.xhr('captcha.php', { action: 'make' }, function (j) {
      gcLoading = false;
      if (!j.ok) {
        setMsg(j.msg || '滑块验证加载失败，正在切换计算验证');
        if (!gcFallbackTimer) gcFallbackTimer = setTimeout(function () { gcFallbackTimer = null; fallback('gocaptcha'); }, 800);
        return;
      }
      gcToken = j.token;
      try {
        gcObj.setData({
          image: j.image, thumb: j.thumb,
          thumbX: j.thumbX, thumbY: j.thumbY,
          thumbWidth: j.thumbWidth, thumbHeight: j.thumbHeight
        });
        setMsg('');
      } catch (x) {
        setMsg('滑块组件初始化失败，正在切换计算验证');
        if (!gcFallbackTimer) gcFallbackTimer = setTimeout(function () { gcFallbackTimer = null; fallback('gocaptcha'); }, 800);
      }
    });
  }

  function initGoCaptcha() {
    if (gcStarted) return;
    if (!has.gocaptcha) return;
    if (!canGocaptcha()) { setMsg('当前浏览器不支持滑块验证，尝试切换计算验证'); if (has.pow) setTimeout(function () { showPanel('pow'); }, 700); return; }
    gcStarted = true;
    var mount = document.getElementById('gocaptchaMount');
    if (!mount) { if (has.pow) showPanel('pow'); return; }
    try {
      gcObj = new window.GoCaptcha.Slide({
        width: 260,
        height: 190,
        showTheme: false,
        title: '拖动滑块完成拼图'
      });
      gcObj.mount(mount);
      gcObj.setEvents({
        refresh: function () { setMsg(''); loadGocaptcha(); },
        confirm: function (point, reset) {
          if (gcChecking) return false;
          if (!gcToken || !point) { setMsg('滑块数据异常，请刷新重试'); if (reset) reset(); return false; }
          gcChecking = true;
          setMsg('正在确认滑块位置...');
          C.xhr('captcha.php', {
            action: 'check', token: gcToken,
            x: Math.round(point.x), y: Math.round(point.y)
          }, function (j) {
            if (j.ok) { enter(); return; }
            gcChecking = false;
            setMsg(j.msg || '滑块位置不正确，请重试');
            if (reset) reset();
            setTimeout(loadGocaptcha, 700);
          });
          return false;
        }
      });
      loadGocaptcha();
    } catch (x) {
      setMsg('滑块组件加载失败，正在切换计算验证');
      if (has.pow) setTimeout(function () { showPanel('pow'); }, 800);
    }
  }

  function sha256(ascii) {
    function rrot(x, n) { return (x >>> n) | (x << (32 - n)); }
    var k = [0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,
      0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,
      0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,
      0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,
      0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,
      0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,
      0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,
      0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2];
    var h0 = 0x6a09e667, h1 = 0xbb67ae85, h2 = 0x3c6ef372, h3 = 0xa54ff53a,
        h4 = 0x510e527f, h5 = 0x9b05688c, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;
    var bytes = [], i, t, b;
    for (i = 0; i < ascii.length; i++) {
      var c = ascii.charCodeAt(i);
      if (c < 128) bytes.push(c);
      else if (c < 2048) bytes.push(192 | (c >> 6), 128 | (c & 63));
      else bytes.push(224 | (c >> 12), 128 | ((c >> 6) & 63), 128 | (c & 63));
    }
    var l = bytes.length * 8;
    bytes.push(128);
    while (bytes.length % 64 !== 56) bytes.push(0);
    bytes.push(0, 0, 0, 0);
    for (b = 3; b >= 0; b--) bytes.push((l >>> (b * 8)) & 255);
    var w = new Array(64);
    for (var ch = 0; ch < bytes.length; ch += 64) {
      for (t = 0; t < 16; t++) w[t] = (bytes[ch + t * 4] << 24) | (bytes[ch + t * 4 + 1] << 16) | (bytes[ch + t * 4 + 2] << 8) | bytes[ch + t * 4 + 3];
      for (t = 16; t < 64; t++) {
        var s0 = rrot(w[t - 15], 7) ^ rrot(w[t - 15], 18) ^ (w[t - 15] >>> 3);
        var s1 = rrot(w[t - 2], 17) ^ rrot(w[t - 2], 19) ^ (w[t - 2] >>> 10);
        w[t] = (w[t - 16] + s0 + w[t - 7] + s1) | 0;
      }
      var a = h0, bb = h1, cc = h2, dd = h3, ee = h4, ff = h5, gg = h6, hh = h7;
      for (t = 0; t < 64; t++) {
        var S1 = rrot(ee, 6) ^ rrot(ee, 11) ^ rrot(ee, 25);
        var ch2 = (ee & ff) ^ (~ee & gg);
        var t1 = (hh + S1 + ch2 + k[t] + w[t]) | 0;
        var S0 = rrot(a, 2) ^ rrot(a, 13) ^ rrot(a, 22);
        var mj = (a & bb) ^ (a & cc) ^ (bb & cc);
        var t2 = (S0 + mj) | 0;
        hh = gg; gg = ff; ff = ee; ee = (dd + t1) | 0; dd = cc; cc = bb; bb = a; a = (t1 + t2) | 0;
      }
      h0 = (h0 + a) | 0; h1 = (h1 + bb) | 0; h2 = (h2 + cc) | 0; h3 = (h3 + dd) | 0;
      h4 = (h4 + ee) | 0; h5 = (h5 + ff) | 0; h6 = (h6 + gg) | 0; h7 = (h7 + hh) | 0;
    }
    var hex = '', hs = [h0, h1, h2, h3, h4, h5, h6, h7];
    for (i = 0; i < hs.length; i++) hex += ('00000000' + (hs[i] >>> 0).toString(16)).slice(-8);
    return hex;
  }

  var powBtn = document.getElementById('powBtn'), powStatus = document.getElementById('powStatus'), powRunning = false;
  function startPow() {
    if (powRunning) return;
    powRunning = true; powBtn.disabled = true;
    C.xhr('pow.php', { action: 'make' }, function (j) {
      if (!j.ok) { C.text(powStatus, j.msg); powBtn.disabled = false; powRunning = false; return; }
      C.text(document.getElementById('powDiff'), j.difficulty);
      var target = new Array(j.difficulty + 1).join('0'), nonce = 0, tries = 0;
      C.text(powStatus, '计算中...');
      function batch() {
        var end = nonce + 1000;
        for (; nonce < end; nonce++) {
          tries++;
          if (sha256(j.challenge + String(nonce)).substr(0, j.difficulty) === target) {
            C.text(powStatus, '已尝试 ' + tries + ' 次，校验中...');
            C.xhr('pow.php', { action: 'check', challenge: j.challenge, nonce: String(nonce) }, function (cj) {
              if (cj.ok) enter();
              else { C.text(powStatus, cj.msg); powBtn.disabled = false; powRunning = false; }
            });
            return;
          }
        }
        if (tries % 20000 === 0) C.text(powStatus, '计算中，已尝试 ' + tries + ' 次');
        setTimeout(batch, 0);
      }
      setTimeout(batch, 30);
    });
  }
  C.on(powBtn, 'click', startPow);

  if (has.geetest) { showPanel('geetest'); initGeetestFlow(); }
  else if (has.altcha && canAltcha()) { showPanel('altcha'); initAltcha(); }
  else if (has.gocaptcha && canGocaptcha()) { showPanel('gocaptcha'); initGoCaptcha(); }
  else if (has.pow) { showPanel('pow'); }
  else if (has.altcha) { showPanel('altcha'); initAltcha(); }
  else if (has.gocaptcha) { showPanel('gocaptcha'); initGoCaptcha(); }
  else setMsg('未开启任何验证方式');
})();
