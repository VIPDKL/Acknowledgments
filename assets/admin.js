(function () {
  'use strict';
  if (!window.TC) return;
  var C = window.TC;
  function id(v) { return document.getElementById(v); }
  function field(form, name) { return form.elements[name]; }
  function firstButton(form) {
    var els = form.elements;
    for (var i = 0; i < els.length; i++) if (els[i].type === 'submit') return els[i];
    return null;
  }
  function setBusy(btn, busy) {
    if (!btn) return;
    btn.disabled = !!busy;
    if (busy) C.addClass(btn, 'is-loading'); else C.removeClass(btn, 'is-loading');
    btn.setAttribute('aria-busy', busy ? 'true' : 'false');
  }
  function toast(t, type) {
    var el = id('toast');
    if (!el) { alert(t); return; }
    C.text(el, t); el.className = 'toast show ' + (type || '');
    clearTimeout(el._t); el._t = setTimeout(function () { el.className = 'toast'; }, 2600);
  }
  function post(obj, cb) { C.xhr('actions.php', obj, cb); }
  function formPost(form, act, cb) {
    var extra = { action: act };
    if (window.__ADMIN__) extra.csrf = window.__ADMIN__.csrf;
    C.xhr('actions.php', C.serializeForm(form, extra), cb);
  }

  var loginForm = id('loginForm');
  if (loginForm) {
    C.on(loginForm, 'submit', function (e) {
      e.preventDefault();
      var btn = id('loginBtn'), msg = id('loginMsg');
      C.text(msg, ''); setBusy(btn, true);
      formPost(loginForm, 'login', function (j) {
        if (j.ok) window.location.reload();
        else { C.text(msg, j.msg || '登录失败'); setBusy(btn, false); }
      });
    });
    return;
  }

  var A = window.__ADMIN__;
  if (!A) return;
  var groups = A.thanks.groups.slice(0), members = A.thanks.members.slice(0), currentGroup = '';
  var memberPage = 1, adminPerPage = parseInt(A.config.display.admin_per_page, 10);
  if (isNaN(adminPerPage)) adminPerPage = 0;
  var navItems = C.byClass(document, 'nav-item'), tabs = C.byClass(document, 'tab');
  function navClick() {
    var tab = C.attr(this, 'data-tab', '');
    if (!tab) return;
    for (var i = 0; i < navItems.length; i++) C.removeClass(navItems[i], 'active');
    C.addClass(this, 'active');
    for (var j = 0; j < tabs.length; j++) C.toggleClass(tabs[j], 'active', tabs[j].id === 'tab-' + tab);
    var titles = { dashboard: '管理概览', site: '站点设置', geetest: '行为验证', display: '展示效果', members: '名单管理', security: '安全与备份' };
    if (id('currentSection')) C.text(id('currentSection'), titles[tab] || tab);
  }
  for (var n = 0; n < navItems.length; n++) if (C.attr(navItems[n], 'data-tab', '')) C.on(navItems[n], 'click', navClick);

  C.on(id('logoutBtn'), 'click', function () {
    post({ action: 'logout', csrf: A.csrf }, function () { window.location.reload(); });
  });

  var settingForms = C.byClass(document, 'settings-form');
  function settingSubmit(e) {
    e.preventDefault();
    var form = this, act = C.attr(form, 'data-act', ''), btn = firstButton(form);
    setBusy(btn, true);
    formPost(form, act, function (j) {
      setBusy(btn, false);
      var msgEl = C.byClass(form, 'save-msg')[0];
      if (j.ok) {
        if (msgEl) { C.text(msgEl, j.msg || '已保存'); setTimeout(function () { C.text(msgEl, ''); }, 2500); }
        toast(j.msg || '保存成功', 'success');
        if (act === 'save_display') {
          adminPerPage = parseInt(field(form, 'admin_per_page').value, 10);
          if (isNaN(adminPerPage)) adminPerPage = 0;
          memberPage = 1; renderRows();
        }
        if (act === 'change_password') form.reset();
      } else toast(j.msg || '保存失败', 'error');
    });
  }
  for (var sf = 0; sf < settingForms.length; sf++) C.on(settingForms[sf], 'submit', settingSubmit);

  function groupName(gid) {
    for (var i = 0; i < groups.length; i++) if (groups[i].id === gid) return groups[i].name;
    return '';
  }
  function chipClick() {
    currentGroup = C.attr(this, 'data-group', '');
    memberPage = 1;
    renderChips(); renderRows();
  }
  function renderChips() {
    var box = id('groupList'); C.empty(box);
    var all = document.createElement('span'); all.className = 'chip' + (currentGroup === '' ? ' active' : '');
    C.text(all, '全部'); all.setAttribute('data-group', ''); C.on(all, 'click', chipClick); box.appendChild(all);
    for (var i = 0; i < groups.length; i++) {
      var c = document.createElement('span'); c.className = 'chip' + (currentGroup === groups[i].id ? ' active' : '');
      C.text(c, groups[i].name || '（未命名）'); c.setAttribute('data-group', groups[i].id); C.on(c, 'click', chipClick); box.appendChild(c);
    }
  }
  function makeButton(label, cls, handler, disabled) {
    var b = C.button(); b.className = 'btn mini ' + (cls || '');
    C.text(b, label); b.disabled = !!disabled; C.on(b, 'click', handler); return b;
  }
  function memberIndex(m) {
    for (var i = 0; i < members.length; i++) if (members[i].id === m.id) return i;
    return -1;
  }
  function memberHaystack(m) {
    var text = String(m.name || '') + ' ' + String(m.message || '') + ' ' + String(m.link || '') + ' ' + String(m.bio || '') + ' ' + String(m.age || '');
    var extra = ['role', 'organization', 'location', 'event_date', 'tags', 'admin_note', 'phone', 'email', 'sms'];
    for (var e = 0; e < extra.length; e++) text += ' ' + String(m[extra[e]] || '');
    var fields = m.custom_fields || [];
    for (var i = 0; i < fields.length; i++) text += ' ' + String(fields[i].label || '') + ' ' + String(fields[i].value || '');
    return text.toLowerCase();
  }
  function pageItems(current, pages) {
    var items = [], wanted = [], i;
    if (pages <= 7) {
      for (i = 1; i <= pages; i++) items.push(i);
      return items;
    }
    wanted = [1, pages, current - 1, current, current + 1];
    wanted.sort(function (a, b) { return a - b; });
    var last = 0;
    for (i = 0; i < wanted.length; i++) {
      var p = wanted[i];
      if (p < 1 || p > pages || p === last) continue;
      if (last && p - last > 1) items.push('…');
      items.push(p); last = p;
    }
    return items;
  }
  function renderMemberPagination(total, pages) {
    var info = id('memberPageInfo'), buttons = id('memberPageButtons');
    C.text(info, '共 ' + total + ' 人' + (adminPerPage > 0 ? ' · 第 ' + memberPage + ' / ' + pages + ' 页' : ' · 不分页'));
    C.empty(buttons);
    if (adminPerPage <= 0 || pages <= 1) return;
    buttons.appendChild(makeButton('上一页', 'page-btn', function () { if (memberPage > 1) { memberPage--; renderRows(); } }, memberPage <= 1));
    var items = pageItems(memberPage, pages);
    for (var i = 0; i < items.length; i++) {
      if (items[i] === '…') {
        var dots = document.createElement('span'); dots.className = 'page-ellipsis'; C.text(dots, '…'); buttons.appendChild(dots);
      } else {
        (function (page) {
          buttons.appendChild(makeButton(String(page), 'page-btn' + (page === memberPage ? ' active' : ''), function () { memberPage = page; renderRows(); }, page === memberPage));
        })(items[i]);
      }
    }
    buttons.appendChild(makeButton('下一页', 'page-btn', function () { if (memberPage < pages) { memberPage++; renderRows(); } }, memberPage >= pages));
  }
  function renderRows() {
    var tb = id('memberRows'); C.empty(tb);
    var searchInput = id('memberSearch');
    var query = searchInput ? C.trim(searchInput.value).toLowerCase() : '';
    var filtered = [], i, m;
    for (i = 0; i < members.length; i++) {
      m = members[i];
      if (currentGroup && m.group !== currentGroup) continue;
      if (query && memberHaystack(m).indexOf(query) < 0) continue;
      filtered.push(m);
    }
    var pages = adminPerPage > 0 ? Math.max(1, Math.ceil(filtered.length / adminPerPage)) : 1;
    if (memberPage > pages) memberPage = pages;
    if (memberPage < 1) memberPage = 1;
    var start = adminPerPage > 0 ? (memberPage - 1) * adminPerPage : 0;
    var end = adminPerPage > 0 ? Math.min(filtered.length, start + adminPerPage) : filtered.length;
    var count = 0;
    for (var row = start; row < end; row++) {
      m = filtered[row]; count++;
      var globalIndex = memberIndex(m);
      var tr = document.createElement('tr');
      if (m.active === false || m.active === 0) tr.className = 'member-inactive';
      var orderTd = document.createElement('td'), orderBox = document.createElement('div'); orderBox.className = 'order-btns';
      (function (member, idx) {
        orderBox.appendChild(makeButton('↑', '', function () { moveMember(member, 'up'); }, idx === 0));
        orderBox.appendChild(makeButton('↓', '', function () { moveMember(member, 'down'); }, idx === members.length - 1));
      })(m, globalIndex);
      orderTd.appendChild(orderBox); tr.appendChild(orderTd);
      var nameTd = document.createElement('td'), bold = document.createElement('b'); C.text(bold, m.name || '（未命名）'); nameTd.appendChild(bold);
      var summary = [];
      if (m.age) summary.push(m.age);
      if (m.role) summary.push(m.role);
      if (m.organization) summary.push(m.organization);
      if (summary.length) { var sub = document.createElement('small'); sub.className = 'member-sub'; C.text(sub, summary.join(' · ')); nameTd.appendChild(sub); }
      tr.appendChild(nameTd);
      var groupTd = document.createElement('td'); C.text(groupTd, groupName(m.group)); tr.appendChild(groupTd);
      var statusTd = document.createElement('td'), status = document.createElement('span');
      status.className = 'status ' + ((m.active === false || m.active === 0) ? 'status-off' : 'status-on');
      C.text(status, (m.active === false || m.active === 0) ? '已停用' : '展示中'); statusTd.appendChild(status); tr.appendChild(statusTd);
      var msgTd = document.createElement('td'); msgTd.className = 'msg-cell'; msgTd.title = (m.message || '') + (m.bio ? '\n简介：' + m.bio : ''); C.text(msgTd, m.message || (m.bio ? '已填写人物简介' : '')); tr.appendChild(msgTd);
      var opsTd = document.createElement('td'), ops = document.createElement('div'); ops.className = 'ops';
      (function (member) {
        ops.appendChild(makeButton('编辑', '', function () { openModal(member); }));
        ops.appendChild(makeButton((member.active === false || member.active === 0) ? '启用' : '停用', '', function () { toggleMember(member); }));
        ops.appendChild(makeButton('删除', 'btn-danger-ghost', function () { deleteMember(member); }));
      })(m);
      opsTd.appendChild(ops); tr.appendChild(opsTd); tb.appendChild(tr);
    }
    if (!count) {
      var emptyTr = document.createElement('tr'), emptyTd = document.createElement('td');
      emptyTd.colSpan = 6; emptyTd.className = 'empty-row'; C.text(emptyTd, query ? '没有找到匹配的成员，请更换关键词' : '该分组下暂无成员，点击上方“添加成员”');
      emptyTr.appendChild(emptyTd); tb.appendChild(emptyTr);
    }
    renderMemberPagination(filtered.length, pages);
  }

  if (id('memberSearch')) {
    var searchChanged = function () { memberPage = 1; renderRows(); };
    C.on(id('memberSearch'), 'keyup', searchChanged);
    C.on(id('memberSearch'), 'input', searchChanged);
  }

  C.on(id('addGroupBtn'), 'click', function () {
    var input = id('newGroupName'), name = C.trim(input.value);
    post({ action: 'group_add', csrf: A.csrf, name: name }, function (j) {
      if (j.ok) { groups.push(j.data); input.value = ''; renderChips(); toast('分组已添加', 'success'); }
      else toast(j.msg, 'error');
    });
  });
  C.on(id('deleteGroupBtn'), 'click', function () {
    if (!currentGroup) { toast('请先在上方选择要删除的分组', 'error'); return; }
    if (!confirm('确定删除分组「' + groupName(currentGroup) + '」？该分组下全部成员将一并删除。')) return;
    post({ action: 'group_delete', csrf: A.csrf, id: currentGroup }, function (j) {
      if (j.ok) {
        var newGroups = [], newMembers = [];
        for (var i = 0; i < groups.length; i++) if (groups[i].id !== currentGroup) newGroups.push(groups[i]);
        for (var k = 0; k < members.length; k++) if (members[k].group !== currentGroup) newMembers.push(members[k]);
        groups = newGroups; members = newMembers; currentGroup = ''; renderChips(); renderRows(); toast(j.msg, 'success');
      } else toast(j.msg, 'error');
    });
  });

  var modal = id('memberModal'), memberForm = id('memberForm'), groupSelect = field(memberForm, 'group');
  function addCustomRow(label, value) {
    var box = id('customFields'), row = document.createElement('div'); row.className = 'custom-field-row';
    var nameInput = document.createElement('input'); nameInput.className = 'input custom-label'; nameInput.name = 'custom_label[]'; nameInput.placeholder = '字段名，如：所在地'; nameInput.value = label || '';
    var valueInput = document.createElement('input'); valueInput.className = 'input custom-value'; valueInput.name = 'custom_value[]'; valueInput.placeholder = '字段内容'; valueInput.value = value || '';
    var remove = C.button(); remove.className = 'btn btn-danger-ghost custom-remove'; C.text(remove, '删除');
    C.on(remove, 'click', function () {
      if (box.children.length > 1) box.removeChild(row);
      else { nameInput.value = ''; valueInput.value = ''; }
    });
    row.appendChild(nameInput); row.appendChild(valueInput); row.appendChild(remove); box.appendChild(row);
  }
  function fillCustomRows(fields) {
    C.empty(id('customFields'));
    fields = fields || [];
    for (var i = 0; i < fields.length; i++) addCustomRow(fields[i].label || '', fields[i].value || '');
    if (!fields.length) addCustomRow('', '');
  }
  C.on(id('addCustomField'), 'click', function () {
    addCustomRow('', '');
  });
  function fillGroupSelect() {
    C.empty(groupSelect);
    for (var i = 0; i < groups.length; i++) {
      var o = document.createElement('option'); o.value = groups[i].id; C.text(o, groups[i].name); groupSelect.appendChild(o);
    }
  }
  function openModal(m) {
    fillGroupSelect(); memberForm.reset(); C.text(id('memberMsg'), '');
    if (m) {
      C.text(id('modalTitle'), '编辑成员');
      field(memberForm, 'id').value = m.id; field(memberForm, 'name').value = m.name;
      groupSelect.value = m.group; field(memberForm, 'age').value = m.age || '';
      var extraNames = ['role', 'organization', 'location', 'event_date', 'tags', 'admin_note', 'phone', 'email', 'sms'];
      for (var ei = 0; ei < extraNames.length; ei++) field(memberForm, extraNames[ei]).value = m[extraNames[ei]] || '';
      field(memberForm, 'avatar').value = m.avatar || '';
      field(memberForm, 'link').value = m.link || ''; field(memberForm, 'detail_url').value = m.detail_url || '';
      field(memberForm, 'message').value = m.message || ''; field(memberForm, 'bio').value = m.bio || '';
      field(memberForm, 'active').checked = !(m.active === false || m.active === 0);
      fillCustomRows(m.custom_fields || []);
    } else {
      C.text(id('modalTitle'), '添加成员'); field(memberForm, 'id').value = '';
      field(memberForm, 'active').checked = true;
      groupSelect.value = currentGroup || groups[0].id;
      fillCustomRows([]);
    }
    C.addClass(modal, 'open'); C.visible(modal, true);
    modal.scrollTop = 0;
    var modalBox = C.byClass(modal, 'modal-box')[0];
    if (modalBox) modalBox.scrollTop = 0;
  }
  function closeModal() { C.removeClass(modal, 'open'); C.visible(modal, false); }
  C.on(id('addMemberBtn'), 'click', function () { openModal(null); });
  C.on(id('modalCancel'), 'click', closeModal);
  C.on(modal, 'click', function (e) { if ((e.target || e.srcElement) === modal) closeModal(); });
  C.on(memberForm, 'submit', function (e) {
    e.preventDefault();
    var btn = firstButton(memberForm); setBusy(btn, true);
    formPost(memberForm, 'member_save', function (j) {
      setBusy(btn, false);
      if (j.ok) {
        var pos = -1;
        for (var i = 0; i < members.length; i++) if (members[i].id === j.data.id) pos = i;
        if (pos >= 0) members[pos] = j.data;
        else { members.push(j.data); memberPage = 999999; }
        closeModal(); renderRows(); toast(j.msg, 'success');
      } else C.text(id('memberMsg'), j.msg);
    });
  });
  function toggleMember(m) {
    var next = (m.active === false || m.active === 0);
    post({ action: 'member_toggle', csrf: A.csrf, id: m.id, active: next ? 1 : 0 }, function (j) {
      if (j.ok) { m.active = next; renderRows(); toast(j.msg, 'success'); }
      else toast(j.msg || '状态更新失败', 'error');
    });
  }
  function deleteMember(m) {
    if (!confirm('确定删除成员「' + (m.name || '（未命名）') + '」？')) return;
    post({ action: 'member_delete', csrf: A.csrf, id: m.id }, function (j) {
      if (j.ok) {
        var kept = [];
        for (var i = 0; i < members.length; i++) if (members[i].id !== m.id) kept.push(members[i]);
        members = kept; renderRows(); toast(j.msg, 'success');
      } else toast(j.msg, 'error');
    });
  }
  function moveMember(m, dir) {
    post({ action: 'member_move', csrf: A.csrf, id: m.id, dir: dir }, function (j) {
      if (j.ok) {
        var i = memberIndex(m), t = i + (dir === 'up' ? -1 : 1), tmp = members[t];
        members[t] = members[i]; members[i] = tmp; renderRows();
      } else toast(j.msg, 'error');
    });
  }

  var importForm = id('importForm'), frame = document.createElement('iframe');
  frame.name = 'importFrame'; frame.id = 'importFrame'; frame.style.display = 'none';
  document.body.appendChild(frame);
  importForm.method = 'post'; importForm.action = 'actions.php'; importForm.enctype = 'multipart/form-data';
  importForm.target = 'importFrame';
  var legacy = document.createElement('input'); legacy.type = 'hidden'; legacy.name = 'legacy'; legacy.value = '1'; importForm.appendChild(legacy);
  var importing = false;
  C.on(frame, 'load', function () {
    if (!importing) return;
    importing = false;
    var raw = '';
    try { raw = C.text(frame.contentWindow.document.body); } catch (e) {}
    var j = C.parseJSON(raw);
    if (j && j.ok) { toast(j.msg, 'success'); setTimeout(function () { window.location.reload(); }, 900); }
    else toast(j && j.msg ? j.msg : '导入失败，请检查备份文件', 'error');
  });
  C.on(importForm, 'submit', function (e) {
    if (!id('importFile').value) { e.preventDefault(); toast('请选择要导入的备份文件', 'error'); return; }
    if (!confirm('导入将覆盖当前全部配置与名单，确定继续？')) { e.preventDefault(); return; }
    importing = true;
  });

  function gotoTab(tab) {
    for (var i = 0; i < navItems.length; i++) {
      if (C.attr(navItems[i], 'data-tab', '') === tab) { navClick.call(navItems[i]); break; }
    }
  }
  var gotoLinks = C.byClass(document, 'quick-link');
  for (var gl = 0; gl < gotoLinks.length; gl++) {
    if (C.attr(gotoLinks[gl], 'data-goto', '')) C.on(gotoLinks[gl], 'click', function () { gotoTab(C.attr(this, 'data-goto', '')); });
  }
  var gotoTexts = C.byClass(document, 'text-link');
  for (var gt = 0; gt < gotoTexts.length; gt++) {
    if (C.attr(gotoTexts[gt], 'data-goto', '')) C.on(gotoTexts[gt], 'click', function () { gotoTab(C.attr(this, 'data-goto', '')); });
  }
  if (id('quickAddBtn')) C.on(id('quickAddBtn'), 'click', function () { gotoTab('members'); openModal(null); });
  if (id('refreshPreview')) C.on(id('refreshPreview'), 'click', function () {
    id('previewFrame').src = '../index.php?preview=' + new Date().getTime();
    toast('预览已刷新', 'success');
  });

  renderChips(); renderRows();
})();
