{
  const DELAY = 4000; // ms between steps when "slow" is checked
  const MAX_LOG = 12;
  const MAX_PARTICIPANTS = 200;

  const $ = id => document.getElementById(id);

  const ESC_MAP = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  };
  const esc = s => String(s).replace(/[&<>"']/g, c => ESC_MAP[c]);

  const seed = () => [
    { id: 1, name: 'TypeScript', participants: 48, version: 1 },
    { id: 2, name: 'Angular', participants: 35, version: 1 },
    { id: 3, name: 'React', participants: 62, version: 1 },
    { id: 4, name: 'Docker', participants: 27, version: 1 }
  ];

  const sleep = () => {
    const ms = $('slow').checked ? DELAY : 0;
    return new Promise(resolve => setTimeout(resolve, ms));
  };

  let busy = false;

  // ---------- helpers ----------

  function log(src, msg) {
    const el = $('log');
    const time = new Date().toLocaleTimeString('de-DE');
    const html = `<div>${time} <b>[${esc(src)}]</b> ${esc(msg)}</div>`;
    el.insertAdjacentHTML('afterbegin', html);
    while (el.children.length > MAX_LOG) {
      el.lastChild.remove();
    }
  }

  function flash(el) {
    if (!el) return;
    el.classList.remove('flash');
    void el.offsetWidth; // force reflow to restart the animation
    el.classList.add('flash');
  }

  function step(n) {
    ['s1', 's2', 's3', 's4'].forEach((s, i) => {
      $(s).classList.toggle('on', i + 1 === n);
    });
  }

  // ---------- database (simulated) ----------

  const DB = {
    rows: seed(),

    selectAll() {
      log('DB', 'SELECT * FROM courses');
      return this.rows.map(r => ({ ...r }));
    },

    update(id, p) {
      const r = this.rows.find(x => x.id === id);
      r.participants = p;
      r.version++;
      log('DB', `UPDATE courses SET participants=${p}, ` +
                `version=${r.version} WHERE id=${id}`);
      DbView.render(id);
      return { ...r };
    }
  };

  // ---------- model ----------

  class Model {
    constructor(db) {
      this.db = db;
      this.observers = [];
      this.data = db.selectAll();
      log('Model', `loaded ${this.data.length} rows`);
    }

    subscribe(view) {
      this.observers.push(view);
      view.render(this.data);
    }

    async update(id, p) {
      step(3);
      await sleep();
      const row = this.db.update(id, p);
      this.data = this.data.map(x => (x.id === id ? row : x));
      await sleep();
      this.notify(id);
    }

    reload() {
      this.data = this.db.selectAll();
      log('Model', 'reloaded, notifying views');
      this.notify();
    }

    notify(id) {
      step(4);
      log('Model', `notify() → ${this.observers.length} observers`);
      this.observers.forEach(v => v.render(this.data, id));
    }
  }

  // ---------- controller ----------

  class Controller {
    constructor(model) {
      this.model = model;
    }

    async save(id, raw) {
      step(2);
      const n = Number(raw);
      const valid = raw !== '' && Number.isInteger(n)
                    && n >= 0 && n <= MAX_PARTICIPANTS;
      if (!valid) {
        log('Controller', `rejected input "${raw}"`);
        step(0);
        return `Enter a whole number from 0 to ${MAX_PARTICIPANTS}`;
      }
      log('Controller',
          `save(id=${id}, participants=${n}) → model.update()`);
      await sleep();
      await this.model.update(id, n);
      return '';
    }
  }

  // ---------- views ----------

  const EditView = {
    render(data, id) {
      const sel = $('sel');
      const cur = Number(sel.value) || data[0].id;
      sel.innerHTML = data
        .map(r => `<option value="${r.id}">${esc(r.name)}</option>`)
        .join('');
      sel.value = cur;
      $('val').value = data.find(r => r.id === cur).participants;
      if (id !== undefined) log('Dialog A', 'render()');
    }
  };

  const TableView = {
    render(data, id) {
      $('tb').innerHTML = data.map(r => `
        <tr id="t${r.id}">
          <td>${esc(r.name)}</td>
          <td class="num">${r.participants}</td>
        </tr>`).join('');
      const total = data.reduce((sum, r) => sum + r.participants, 0);
      $('tot').textContent = total;
      if (id !== undefined) {
        flash($('t' + id));
        log('Dialog B', 'render()');
      }
    }
  };

  const ChartView = {
    render(data, id) {
      const max = Math.max(...data.map(r => r.participants), 1);
      $('chart').innerHTML = data.map(r => {
        const pct = Math.round(r.participants / max * 100);
        return `
          <div class="row" id="c${r.id}">
            <div class="l">
              <span>${esc(r.name)}</span>
              <span class="num">${r.participants}</span>
            </div>
            <div class="track">
              <div class="fill" style="width:${pct}%"></div>
            </div>
          </div>`;
      }).join('');
      if (id !== undefined) {
        flash($('c' + id));
        log('Dialog C', 'render()');
      }
    }
  };

  const DbView = {
    render(id) {
      $('db').innerHTML = DB.rows.map(r => `
        <tr id="d${r.id}">
          <td>${r.id}</td>
          <td>${esc(r.name)}</td>
          <td class="num">${r.participants}</td>
          <td class="num">${r.version}</td>
        </tr>`).join('');
      if (id !== undefined) flash($('d' + id));
    }
  };

  // ---------- wiring ----------

  let model, ctrl;

  function boot() {
    $('log').innerHTML = '';
    DB.rows = seed();
    DbView.render();
    model = new Model(DB);
    ctrl = new Controller(model);
    [EditView, TableView, ChartView].forEach(v => model.subscribe(v));
    step(0);
  }

  boot();

  $('sel').addEventListener('change', e => {
    const id = Number(e.target.value);
    $('val').value = model.data.find(r => r.id === id).participants;
    $('err').textContent = '';
  });

  $('val').addEventListener('input', () => {
    $('err').textContent = '';
  });

  $('val').addEventListener('keydown', e => {
    if (e.key === 'Enter') $('save').click();
  });

  $('save').addEventListener('click', async () => {
    if (busy) return;
    busy = true;
    $('err').textContent = '';
    step(1);
    log('Dialog A', 'user clicked Save');
    await sleep();
    const id = Number($('sel').value);
    const raw = $('val').value.trim();
    $('err').textContent = await ctrl.save(id, raw);
    await sleep();
    step(0);
    busy = false;
  });

  $('bypass').addEventListener('click', () => {
    if (busy) return;
    const i = Math.floor(Math.random() * DB.rows.length);
    const r = DB.rows[i];
    r.participants = Math.min(MAX_PARTICIPANTS, r.participants + 5);
    r.version++;
    log('Other app', `UPDATE courses SET participants=${r.participants} ` +
                     `WHERE id=${r.id} (model not informed)`);
    DbView.render(r.id);
  });

  $('reload').addEventListener('click', async () => {
    if (busy) return;
    model.reload();
    await sleep();
    step(0);
  });

  $('reset').addEventListener('click', () => {
    if (busy) return;
    boot();
  });

  $('clr').addEventListener('click', () => {
    $('log').innerHTML = '';
  });

  $('copy').addEventListener('click', async () => {
    const btn = $('copy');
    try {
      await navigator.clipboard.writeText($('src').textContent);
      btn.textContent = 'Copied';
    } catch (e) {
      btn.textContent = 'Select and copy';
    }
    setTimeout(() => (btn.textContent = 'Copy'), 1600);
  });
}
