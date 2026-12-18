/* Legacy browser compatibility: IE7/8/9/11 and modern engines. */
(function (win, doc) {
  var tags = ['main', 'header', 'footer', 'section', 'aside', 'nav', 'article'];
  for (var i = 0; i < tags.length; i++) {
    try { doc.createElement(tags[i]); } catch (ignore) {}
  }

  function trim(s) {
    return String(s == null ? '' : s).replace(/^\s+|\s+$/g, '');
  }

  function parseJSON(s) {
    s = trim(s);
    if (win.JSON && win.JSON.parse) {
      try { return win.JSON.parse(s); } catch (e) { return null; }
    }
    if (/^[\],:{}\s]*$/.test(s.replace(/\\(?:["\\\/bfnrt]|u[0-9a-fA-F]{4})/g, '@')
      .replace(/"[^"\\\n\r]*"|true|false|null|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?/g, ']')
      .replace(/(?:^|:|,)(?:\s*\[)+/g, ''))) {
      try { return (new Function('return (' + s + ');'))(); } catch (e2) { return null; }
    }
    return null;
  }

  function on(el, type, fn) {
    if (!el) return;
    if (el.addEventListener) {
      el.addEventListener(type, fn, false);
    } else if (el.attachEvent) {
      el.attachEvent('on' + type, function () {
        var e = win.event || {};
        if (!e.target) e.target = e.srcElement;
        e.preventDefault = function () { e.returnValue = false; };
        e.stopPropagation = function () { e.cancelBubble = true; };
        return fn.call(el, e);
      });
    } else {
      el['on' + type] = fn;
    }
  }

  function attr(el, name, fallback) {
    if (!el || !el.getAttribute) return fallback;
    var v = el.getAttribute(name);
    return v == null ? fallback : v;
  }

  function text(el, value) {
    if (value === undefined) {
      return el.textContent !== undefined ? el.textContent : el.innerText;
    }
    if (el.textContent !== undefined) el.textContent = value;
    else el.innerText = value;
  }

  function hasClass(el, name) {
    return el && new RegExp('(^|\\s)' + name + '(\\s|$)').test(el.className || '');
  }
  function addClass(el, name) {
    if (el && !hasClass(el, name)) el.className = trim((el.className || '') + ' ' + name);
  }
  function removeClass(el, name) {
    if (el) el.className = trim((el.className || '').replace(new RegExp('(^|\\s)' + name + '(?=\\s|$)', 'g'), ' ').replace(/\s+/g, ' '));
  }
  function toggleClass(el, name, state) {
    if (state) addClass(el, name); else removeClass(el, name);
  }

  function byClass(root, name) {
    root = root || doc;
    if (root.getElementsByClassName) {
      var nativeList = root.getElementsByClassName(name), converted = [];
      for (var n = 0; n < nativeList.length; n++) converted.push(nativeList[n]);
      return converted;
    }
    var all = root.all || root.getElementsByTagName('*'), out = [];
    for (var i = 0; i < all.length; i++) if (hasClass(all[i], name)) out.push(all[i]);
    return out;
  }

  function encode(k, v) {
    return encodeURIComponent(k) + '=' + encodeURIComponent(v == null ? '' : v).replace(/%20/g, '+');
  }

  function serializeForm(form, extra) {
    var pairs = [], els = form.elements;
    for (var i = 0; i < els.length; i++) {
      var el = els[i], name = el.name;
      if (!name || el.disabled || el.type === 'file' || el.type === 'submit' || el.type === 'button') continue;
      if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) continue;
      if (el.tagName.toLowerCase() === 'select' && el.multiple) {
        for (var j = 0; j < el.options.length; j++) {
          if (el.options[j].selected) pairs.push(encode(name, el.options[j].value));
        }
      } else {
        pairs.push(encode(name, el.value));
      }
    }
    if (extra) for (var k in extra) if (extra.hasOwnProperty(k)) pairs.push(encode(k, extra[k]));
    return pairs.join('&');
  }

  function xhr(url, params, callback) {
    var x = null;
    try {
      if (win.XMLHttpRequest) x = new win.XMLHttpRequest();
      else if (win.ActiveXObject) {
        try { x = new win.ActiveXObject('MSXML2.XMLHTTP'); }
        catch (e1) { x = new win.ActiveXObject('Microsoft.XMLHTTP'); }
      }
    } catch (e0) { x = null; }
    if (!x) {
      callback({ ok: false, msg: '当前浏览器无法创建请求对象' });
      return;
    }
    var body = typeof params === 'string' ? params : serializePairs(params);
    x.onreadystatechange = function () {
      if (x.readyState !== 4) return;
      x.onreadystatechange = function () {};
      if (x.status >= 200 && x.status < 400) {
        var j = parseJSON(x.responseText);
        callback(j || { ok: false, msg: '服务器返回格式异常' });
      } else {
        var e = parseJSON(x.responseText);
        callback(e && typeof e.ok !== 'undefined' ? e : { ok: false, msg: '请求失败（HTTP ' + x.status + '）' });
      }
    };
    try {
      x.open('POST', url, true);
      x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
      x.send(body);
    } catch (e) {
      callback({ ok: false, msg: '网络请求异常，请稍后重试' });
    }
  }

  function serializePairs(obj) {
    var pairs = [];
    for (var k in obj) if (obj.hasOwnProperty(k)) pairs.push(encode(k, obj[k]));
    return pairs.join('&');
  }

  function storageGet(k) {
    try { return win.localStorage.getItem(k); } catch (e) {}
    var m = doc.cookie.match(new RegExp('(?:^|;\\s*)' + k + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : null;
  }
  function storageSet(k, v) {
    try { win.localStorage.setItem(k, v); return; } catch (e) {}
    doc.cookie = k + '=' + encodeURIComponent(v) + '; path=/; max-age=31536000';
  }

  function visible(el, show) {
    if (!el) return;
    el.style.display = show ? '' : 'none';
    if (show) el.removeAttribute('hidden'); else el.setAttribute('hidden', 'hidden');
  }

  function legacyTheme(name) {
    var root = doc.documentElement;
    root.setAttribute('data-theme', name);
    removeClass(root, 'theme-light'); removeClass(root, 'theme-dark');
    addClass(root, name === 'dark' ? 'theme-dark' : 'theme-light');
  }

  function empty(el) {
    if (!el) return;
    while (el.firstChild) el.removeChild(el.firstChild);
  }

  function button() {
    var el;
    if (!doc.addEventListener && !doc.querySelector) {
      try { el = doc.createElement('<button type="button">'); } catch (e) { el = doc.createElement('button'); }
    } else el = doc.createElement('button');
    el.type = 'button';
    return el;
  }

  win.TC = {
    on: on, attr: attr, text: text, trim: trim,
    hasClass: hasClass, addClass: addClass, removeClass: removeClass, toggleClass: toggleClass,
    byClass: byClass, serializeForm: serializeForm, serializePairs: serializePairs,
    xhr: xhr, parseJSON: parseJSON, storageGet: storageGet, storageSet: storageSet,
    visible: visible, legacyTheme: legacyTheme, empty: empty, button: button
  };
})(window, document);
