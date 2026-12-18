(function () {
  'use strict';
  var data = window.__DATA__;
  if (!data || !window.TC) return;
  var d = data.thanks, board = document.getElementById('board');
  var C = window.TC;
  var visibleMembers = [];
  var pageInfo = data.pagination || { total: d.members.length, offset: 0, page: 1 };
  for (var vi = 0; vi < d.members.length; vi++) {
    if (d.members[vi].active !== false && d.members[vi].active !== 0) {
      d.members[vi]._serial = (pageInfo.offset || 0) + visibleMembers.length + 1;
      visibleMembers.push(d.members[vi]);
    }
  }
  d.members = visibleMembers;
  if (document.getElementById('memberCount')) C.text(document.getElementById('memberCount'), pageInfo.total == null ? d.members.length : pageInfo.total);
  function opt(name, fallback) { return C.attr(board, 'data-' + name, fallback); }
  var mode = opt('mode', 'grid');
  var animation = opt('animation', 'fade');

  function safeUrl(u) {
    u = C.trim(u);
    return (/^https?:\/\//i.test(u) || /^mailto:/i.test(u)) ? u : '';
  }
  function contactDigits(v) {
    v = C.trim(v).replace(/[^0-9+\-() ,;#*]/g, '');
    return C.trim(v);
  }
  function telHref(v) { var d = contactDigits(v); return d ? 'tel:' + d : ''; }
  function smsHref(v) { var d = contactDigits(v); return d ? 'sms:' + d : ''; }
  function emailHref(v) {
    v = C.trim(v);
    if (!v || /[\s\x00-\x1F\x7F<>"']/.test(v)) return '';
    return 'mailto:' + v;
  }
  function groupName(gid) {
    for (var i = 0; i < d.groups.length; i++) if (d.groups[i].id === gid) return d.groups[i].name;
    return '';
  }
  function buildCard(m) {
    var card = document.createElement('div');
    card.className = 'card';
    if (opt('show-index', '1') === '1') {
      var serial = document.createElement('span'); serial.className = 'card-index';
      C.text(serial, (m._serial < 10 ? '0' : '') + (m._serial || '')); card.appendChild(serial);
    }
    if (opt('show-avatar', '1') === '1') {
      var av = document.createElement('div');
      av.className = 'card-avatar';
      C.addClass(card, 'card-has-avatar');
      var url = safeUrl(m.avatar);
      if (url) {
        var img = document.createElement('img');
        img.src = url; img.alt = '';
        img.setAttribute('loading', 'lazy');
        img.setAttribute('referrerPolicy', 'no-referrer');
        av.appendChild(img);
      } else C.text(av, String(m.name || '?').charAt(0));
      card.appendChild(av);
    }
    var body = document.createElement('div');
    body.className = 'card-body';
    var name = document.createElement('div');
    name.className = 'card-name';
    C.text(name, m.name || '匿名');
    if (opt('show-group', '1') === '1' && groupName(m.group)) {
      var tag = document.createElement('span');
      tag.className = 'card-tag';
      C.text(tag, groupName(m.group));
      name.appendChild(tag);
    }
    if (opt('show-age', '1') === '1' && m.age) {
      var age = document.createElement('span'); age.className = 'card-age'; C.text(age, m.age); name.appendChild(age);
    }
    body.appendChild(name);
    if (opt('show-role', '1') === '1' && m.role) {
      var role = document.createElement('div'); role.className = 'card-role'; C.text(role, m.role); body.appendChild(role);
    }
    if (m.message) {
      var msg = document.createElement('div');
      msg.className = 'card-msg';
      C.text(msg, m.message);
      body.appendChild(msg);
    }
    if (opt('show-tags', '1') === '1' && m.tag_list && m.tag_list.length) {
      var tags = document.createElement('div'); tags.className = 'card-tags';
      for (var ti = 0; ti < m.tag_list.length; ti++) {
        var tagItem = document.createElement('span'); C.text(tagItem, m.tag_list[ti]); tags.appendChild(tagItem);
      }
      body.appendChild(tags);
    }
    var bioText = m.bio_excerpt == null ? String(m.bio || '') : String(m.bio_excerpt);
    if (bioText) {
      var bio = document.createElement('div'); bio.className = 'card-bio';
      var bioTextNode = document.createElement('span'); bioTextNode.className = 'card-bio-text';
      C.text(bioTextNode, bioText + (m.bio_long ? '… ' : '')); bio.appendChild(bioTextNode);
      if (m.bio_long && m.detail_href) {
        var expand = document.createElement('a'); expand.className = 'card-bio-link'; expand.href = m.detail_href;
        var moreText = opt('bio-more-text', '');
        C.text(expand, moreText); expand.setAttribute('aria-label', (moreText || '查看简介') + '：' + (m.name || '成员'));
        if (m.detail_external) { expand.target = '_blank'; expand.rel = 'noopener noreferrer'; }
        bio.appendChild(expand);
      }
      body.appendChild(bio);
    }
    card.appendChild(body);
    if (opt('show-link', '1') === '1' && safeUrl(m.link)) {
      var a = document.createElement('a');
      a.className = 'card-link'; a.href = safeUrl(m.link); a.target = '_blank';
      a.rel = 'noopener noreferrer'; C.text(a, '主页 ↗');
      card.appendChild(a);
    }
    if (opt('show-contact', '1') === '1') {
      var contacts = [];
      var th = telHref(m.phone), eh = emailHref(m.email), sh = smsHref(m.sms);
      if (th) contacts.push({ href: th, label: '拨打电话', icon: '✆', cls: 'contact-tel', val: m.phone });
      if (eh) contacts.push({ href: eh, label: '发送邮件', icon: '✉', cls: 'contact-mail', val: m.email });
      if (sh) contacts.push({ href: sh, label: '发送短信', icon: '✎', cls: 'contact-sms', val: m.sms });
      if (contacts.length) {
        var crow = document.createElement('div'); crow.className = 'card-contact';
        for (var ci2 = 0; ci2 < contacts.length; ci2++) {
          var ct = contacts[ci2];
          var ca = document.createElement('a'); ca.className = 'card-contact-btn ' + ct.cls; ca.href = ct.href;
          ca.setAttribute('aria-label', ct.label + '：' + (m.name || '成员'));
          ca.title = ct.label + (ct.val ? ' ' + ct.val : '');
          var ico = document.createElement('span'); ico.className = 'contact-ico'; ico.setAttribute('aria-hidden', 'true'); C.text(ico, ct.icon); ca.appendChild(ico);
          var txt = document.createElement('span'); txt.className = 'contact-txt'; C.text(txt, ct.label); ca.appendChild(txt);
          crow.appendChild(ca);
        }
        card.appendChild(crow);
      }
    }
    return card;
  }
  function emptyBoard() {
    var e = document.createElement('div');
    e.className = 'empty'; C.text(e, '暂无鸣谢数据，请在后台添加');
    board.appendChild(e);
  }
  function supportsAnimation() {
    var s = document.createElement('div').style;
    return s.animationName !== undefined || s.webkitAnimationName !== undefined || s.MozAnimationName !== undefined;
  }
  function renderGrid() {
    var count = 0, cards = [];
    for (var gi = 0; gi < d.groups.length; gi++) {
      var g = d.groups[gi], list = [];
      for (var mi = 0; mi < d.members.length; mi++) if (d.members[mi].group === g.id) list.push(d.members[mi]);
      if (!list.length) continue;
      var head = document.createElement('div');
      head.className = 'group-head'; C.text(head, (gi + 1 < 10 ? '0' : '') + (gi + 1) + ' / ' + g.name); board.appendChild(head);
      for (var j = 0; j < list.length; j++) {
        var card = buildCard(list[j]);
        card.style.animationDelay = (j * 0.08) + 's';
        C.addClass(card, 'anim-' + animation);
        board.appendChild(card); cards.push(card); count++;
      }
    }
    if (!count) { emptyBoard(); return; }
    if (window.IntersectionObserver && supportsAnimation()) {
      for (var i = 0; i < cards.length; i++) {
        cards[i].style.opacity = '0';
        cards[i].setAttribute('data-delay', cards[i].style.animationDelay);
        cards[i].style.animationDelay = '0s';
      }
      var io = new IntersectionObserver(function (entries) {
        for (var k = 0; k < entries.length; k++) if (entries[k].isIntersecting) {
          var el = entries[k].target;
          el.style.opacity = '';
          el.style.animationDelay = C.attr(el, 'data-delay', '');
          io.unobserve(el);
        }
      }, { threshold: 0.12 });
      for (var q = 0; q < cards.length; q++) io.observe(cards[q]);
    }
  }
  function flowColumnCount() {
    var width = board.clientWidth || 0;
    return Math.max(1, Math.min(4, Math.floor((width + 18) / 298) || 1));
  }
  function renderFlow() {
    if (!d.members.length) { emptyBoard(); return; }
    var cols = Math.min(flowColumnCount(), d.members.length);
    if ('gridTemplateColumns' in board.style) board.style.gridTemplateColumns = 'repeat(' + cols + ',minmax(0,1fr))';
    var buckets = [], i;
    for (i = 0; i < cols; i++) buckets.push([]);
    for (i = 0; i < d.members.length; i++) buckets[i % cols].push(d.members[i]);
    var duplicate = supportsAnimation();
    for (var ci = 0; ci < cols; ci++) {
      var col = document.createElement('div'); col.className = 'flow-col';
      var track = document.createElement('div'); track.className = 'flow-track';
      for (var j = 0; j < buckets[ci].length; j++) track.appendChild(buildCard(buckets[ci][j]));
      col.appendChild(track); board.appendChild(col);
      if (duplicate && track.scrollHeight > board.clientHeight + 24) {
        for (var k = 0; k < buckets[ci].length; k++) track.appendChild(buildCard(buckets[ci][k]));
        track.style.animation = 'flow-' + opt('direction', 'up') + ' ' + (function () { var s = Number(opt('flow-speed', 40)); return (isFinite(s) && s > 0) ? s : 40; })() + 's linear infinite';
      }
    }
  }
  function renderSpotlight() {
    if (!d.members.length) { emptyBoard(); return; }
    var idx = 0, timer = null;
    var wrap = document.createElement('div'); wrap.className = 'spotlight-wrap';
    var slot = document.createElement('div');
    var prev = C.button(); prev.className = 'spotlight-nav prev'; prev.innerHTML = '&#8249;';
    var next = C.button(); next.className = 'spotlight-nav next'; next.innerHTML = '&#8250;';
    var dots = document.createElement('div'); dots.className = 'spotlight-dots';
    var dotList = [];
    function restart() {
      if (timer) clearInterval(timer);
      if (d.members.length > 1) timer = setInterval(function () { show(idx + 1); }, (function () { var s = Number(opt('spotlight-interval', 3)); return (isFinite(s) && s > 0) ? s : 3; })() * 1000);
    }
    function show(i, manual) {
      idx = (i + d.members.length) % d.members.length;
      C.empty(slot);
      var card = buildCard(d.members[idx]); C.addClass(card, 'anim-' + animation); slot.appendChild(card);
      for (var k = 0; k < dotList.length; k++) C.toggleClass(dotList[k], 'active', k === idx);
      if (manual) restart();
    }
    function dotClick() {
      for (var n = 0; n < dotList.length; n++) if (dotList[n] === this) { show(n, true); break; }
    }
    for (var mi = 0; mi < d.members.length; mi++) {
      var dot = C.button(); dot.className = 'spot-dot';
      dot.setAttribute('aria-label', '第' + (mi + 1) + '位');
      C.on(dot, 'click', dotClick); dots.appendChild(dot); dotList.push(dot);
    }
    C.on(prev, 'click', function () { show(idx - 1, true); });
    C.on(next, 'click', function () { show(idx + 1, true); });
    prev.disabled = next.disabled = d.members.length < 2;
    wrap.appendChild(prev); wrap.appendChild(slot); wrap.appendChild(next);
    board.appendChild(wrap); board.appendChild(dots);
    show(0); restart();
    C.on(document, 'visibilitychange', function () {
      if (document.hidden) { if (timer) clearInterval(timer); } else restart();
    });
  }

  C.addClass(board, 'card-size-' + opt('card-size', 'medium'));
  function renderCurrent() {
    C.empty(board);
    if (mode === 'grid') renderGrid();
    else if (mode === 'spotlight') renderSpotlight();
    else renderFlow();
  }
  renderCurrent();
  if (mode === 'flow') {
    var flowResizeTimer = null, lastFlowWidth = board.clientWidth;
    var refreshFlowLayout = function () {
      var width = board.clientWidth;
      if (Math.abs(width - lastFlowWidth) < 2) return;
      lastFlowWidth = width; renderCurrent();
    };
    var scheduleFlowLayout = function () {
      if (flowResizeTimer) clearTimeout(flowResizeTimer);
      flowResizeTimer = setTimeout(refreshFlowLayout, 180);
    };
    C.on(window, 'resize', scheduleFlowLayout);
    C.on(window, 'orientationchange', function () { setTimeout(refreshFlowLayout, 320); });
    C.on(window, 'load', refreshFlowLayout);
  }

  var root = document.documentElement;
  var saved = C.storageGet('thanks-theme');
  if (saved === 'light' || saved === 'dark') C.legacyTheme(saved);
  else {
    var initial = C.attr(root, 'data-theme', 'system');
    if (initial === 'system') {
      var dark = false;
      if (window.matchMedia) dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
      C.toggleClass(root, dark ? 'theme-dark' : 'theme-light', true);
    } else C.legacyTheme(initial);
  }
  var toggle = document.getElementById('themeToggle');
  if (toggle) C.on(toggle, 'click', function () {
    var current = C.attr(root, 'data-theme', 'system');
    var darkNow = current === 'dark' || C.hasClass(root, 'theme-dark') ||
      (current === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    var nextTheme = darkNow ? 'light' : 'dark';
    C.legacyTheme(nextTheme); C.storageSet('thanks-theme', nextTheme);
  });
})();
