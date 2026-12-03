const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
for (const project of ['crowncarz_web_adminpanel_2026', 'crowncarz_admini_api_2026']) {
  test(`${project}: switching chats releases previous listener and older messages are reachable`, () => {
    const source = fs.readFileSync(path.join(__dirname, '../../../', project, 'resources/views/messages/driver/office.blade.php'), 'utf8');
    const start = source.indexOf('function openChat(');
    const end = source.indexOf('sendBtn.addEventListener', start);
    let active = 0;
    let lastQuery;
    let listener;
    const elements = [];
    const box = { innerHTML: '', appendChild: el => elements.push(el), scrollHeight: 10 };
    const context = {
      activeChat: null, unsubscribeChat: null, currentDriverId: null, chatTitle: {}, chatStatus: {}, chatDriverAvatar: {}, chatMessage: {}, sendBtn: {}, chatBox: box,
      db: {}, ref: (_, p) => p, query: (p, limit) => ({p, limit}), limitToLast: n => n,
      onValue: (q, cb) => { active++; lastQuery = q; listener = cb; return () => active--; },
      document: { createElement: () => ({classList: {add() {}}}) },
    };
    vm.createContext(context);
    vm.runInContext(source.slice(start, end), context);
    context.openChat('driver1', 'One', true);
    assert.equal(active, 1);
    assert.equal(lastQuery.limit, 100);
    context.openChat('driver2', 'Two', false);
    assert.equal(active, 1);
    assert.equal(lastQuery.p, 'office_to_driver/driver2');
    listener({exists: () => true, val: () => Object.fromEntries(Array.from({length: 100}, (_, i) => [i, {text: 'test', sender: 'office', timestamp: 0}]))});
    const older = elements.find(e => e.textContent === 'Load older messages');
    assert.ok(older);
    older.onclick();
    assert.equal(active, 1);
    assert.equal(lastQuery.limit, 200);
  });
}

test('dashboard driver stream pauses in background and resumes once after page restore', () => {
  const source = fs.readFileSync(path.join(__dirname, '../../resources/views/dashboard.blade.php'), 'utf8');
  const start = source.indexOf('    const driverRef = db.ref("drivers");');
  const end = source.indexOf('    // 2️⃣ Live Bookings Listener', start);
  const events = {};
  let attached = 0;
  const callbacks = new Set();
  const reference = {
    on: (_, callback) => { callbacks.add(callback); attached++; },
    off: (_, callback) => { if (callbacks.delete(callback)) attached--; },
  };
  const context = {db: {ref: () => reference},
    document: {hidden: false, addEventListener: (event, fn) => events[event] = fn},
    window: {addEventListener: (event, fn) => events[event] = fn},
  };
  vm.createContext(context);
  vm.runInContext(source.slice(start, end), context);
  assert.equal(attached, 1);
  events.pageshow();
  assert.equal(attached, 1);
  context.document.hidden = true;
  events.visibilitychange();
  assert.equal(attached, 0);
  context.document.hidden = false;
  events.visibilitychange();
  assert.equal(attached, 1);
  events.pagehide();
  assert.equal(attached, 0);
  events.pageshow();
  assert.equal(attached, 1);
});
