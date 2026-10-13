/* ==========================================================================
   江江.com 后台 v3 -- 交互脚本
   即时搜索 / 分组筛选 / 批量选择 / 弹窗 / 快捷键
   ========================================================================== */

/** 通用:按关键字显示/隐藏带 data-search 的元素 */
function jjFilter(items, kw, emptyEl) {
    let visible = 0;
    items.forEach((el) => {
        const hit = !kw || (el.dataset.search || '').toLowerCase().includes(kw);
        el.hidden = !hit;
        if (hit) visible++;
    });
    if (emptyEl) emptyEl.hidden = visible > 0;
    return visible;
}

/** 通用:绑定搜索框 */
function jjBindSearch(inputId, itemSelector, emptyId, extraFn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const empty = emptyId ? document.getElementById(emptyId) : null;
    const run = () => {
        const kw = input.value.trim().toLowerCase();
        const items = Array.from(document.querySelectorAll(itemSelector));
        jjFilter(items, kw, empty);
        if (extraFn) extraFn();
    };
    input.addEventListener('input', run);
    // ESC 清空
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { input.value = ''; run(); }
    });
}

/** 通用:批量选择 */
function jjBulk(cfg) {
    const form = document.getElementById(cfg.formId);
    if (!form) return null;
    const countEl = document.getElementById(cfg.countId);

    // 复选框靠 form="xxx" 属性关联,位于表单之外,必须用属性选择器全局查找
    const boxes = () => Array.from(
        document.querySelectorAll('input[name="ids[]"][form="' + cfg.formId + '"]')
    );

    const sync = () => {
        const n = boxes().filter((b) => b.checked).length;
        if (countEl) countEl.textContent = n;
        form.hidden = n === 0;
    };

    return {
        onCheck: sync,
        clearSel() {
            boxes().forEach((b) => { b.checked = false; });
            sync();
        },
        checkAll(master) {
            // 只作用于同表、当前可见的行
            const table = master.closest('table');
            const scope = table ? table.querySelectorAll('input[name="ids[]"]') : boxes();
            scope.forEach((b) => {
                const tr = b.closest('tr');
                if (tr && tr.hidden) { b.checked = false; return; }
                b.checked = master.checked;
            });
            sync();
        },
        sync
    };
}

/* ============================ 导航管理 ============================ */
const Nav = {
    filter: 'all',
    _bulk: null,

    init() {
        const search = document.getElementById('nav-search');
        if (search) {
            search.addEventListener('input', () => this.apply());
            search.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { search.value = ''; this.apply(); }
            });
        }
        document.querySelectorAll('.rail-item').forEach((a) => {
            a.addEventListener('click', () => {
                document.querySelectorAll('.rail-item').forEach((x) => x.classList.remove('active'));
                a.classList.add('active');
                this.filter = a.dataset.filter;
                this.apply();
            });
        });
        const mask = document.getElementById('nav-modal');
        if (mask) {
            mask.addEventListener('click', (e) => { if (e.target === mask) this.close(); });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.close();
            // "/" 聚焦搜索
            if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
                e.preventDefault();
                document.getElementById('nav-search')?.focus();
            }
        });
        this._bulk = jjBulk({ formId: 'nav-bulk-form', countId: 'nav-sel-count' });
    },

    /** 按分组筛选 + 关键字搜索 */
    apply() {
        const kw = (document.getElementById('nav-search')?.value || '').trim().toLowerCase();
        const noResult = document.getElementById('nav-no-result');
        let visible = 0;

        document.querySelectorAll('.nav-section').forEach((sec) => {
            const matchGroup = this.filter === 'all' || this.filter === sec.dataset.section;
            let secHas = false;
            sec.querySelectorAll('.nav-card').forEach((card) => {
                const text = [card.dataset.name, card.dataset.url, card.dataset.desc,
                              card.dataset.group, card.dataset.icon].join(' ').toLowerCase();
                const hit = matchGroup && (!kw || text.includes(kw));
                card.hidden = !hit;
                if (hit) { visible++; secHas = true; }
            });
            sec.hidden = !secHas;
        });

        if (noResult) noResult.hidden = visible > 0;
    },

    onCheck() { this._bulk?.sync(); },
    clearSel() { this._bulk?.clearSel(); },

    open(btn, presetType, presetGroup) {
        const edit = btn && btn.dataset ? btn.dataset : null;
        const form = document.querySelector('#nav-modal form');
        form.reset();
        document.getElementById('nm-action').value = edit ? 'update' : 'add';
        document.getElementById('nm-id').value = edit ? (edit.id || '') : '';
        document.getElementById('nm-name').value = edit ? (edit.name || '') : '';
        document.getElementById('nm-url').value = edit ? (edit.url || '') : '';
        document.getElementById('nm-icon').value = edit ? (edit.icon || '') : '';
        document.getElementById('nm-desc').value = edit ? (edit.desc || '') : '';
        document.getElementById('nm-type').value = edit ? (edit.type || 'featured') : (presetType || 'featured');
        document.getElementById('nm-group').value = edit ? (edit.group || '') : (presetGroup || '');
        document.getElementById('nav-modal-title').textContent = edit ? '编辑站点' : '添加站点';
        document.getElementById('nm-submit').textContent = edit ? '保存修改' : '添加';
        this.onTypeChange();
        document.getElementById('nav-modal').hidden = false;
        setTimeout(() => document.getElementById('nm-name')?.focus(), 40);
    },

    close() {
        const m = document.getElementById('nav-modal');
        if (m) m.hidden = true;
    },

    onTypeChange() {
        const t = document.getElementById('nm-type').value;
        const field = document.getElementById('nm-group-field');
        const input = document.getElementById('nm-group');
        field.style.display = t === 'group' ? '' : 'none';
        input.required = t === 'group';
    }
};

/* ============================ 友链管理 ============================ */
const Links = {
    cat: 'all',
    _bulk: null,

    init() {
        this._bulk = jjBulk({ formId: 'links-bulk-form', countId: 'links-sel-count' });

        const search = document.getElementById('links-search');
        if (search) search.addEventListener('input', () => this.apply());

        document.querySelectorAll('.chip[data-cat]').forEach((c) => {
            c.addEventListener('click', () => {
                document.querySelectorAll('.chip[data-cat]').forEach((x) => x.classList.remove('active'));
                c.classList.add('active');
                this.cat = c.dataset.cat;
                this.apply();
            });
        });
    },

    apply() {
        const kw = (document.getElementById('links-search')?.value || '').trim().toLowerCase();
        const noResult = document.getElementById('links-no-result');
        let visible = 0;
        document.querySelectorAll('#links-table tbody tr').forEach((tr) => {
            const matchCat = this.cat === 'all' || tr.dataset.cat === this.cat;
            const hit = matchCat && (!kw || (tr.dataset.search || '').includes(kw));
            tr.hidden = !hit;
            if (hit) visible++;
        });
        if (noResult) noResult.hidden = visible > 0;
    },

    onCheck() { this._bulk?.sync(); },
    clearSel() { this._bulk?.clearSel(); },
    checkAll(master) { this._bulk?.checkAll(master); },

    toggleForm() {
        const card = document.getElementById('link-form-card');
        if (!card) return;
        card.hidden = !card.hidden;
        if (!card.hidden) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
};

/* ============================ 友链申请 ============================ */
const Req = {
    _bulk: null,
    init() {
        this._bulk = jjBulk({ formId: 'req-bulk-form', countId: 'req-sel-count' });
        const search = document.getElementById('req-search');
        if (search) {
            search.addEventListener('input', () => {
                const kw = search.value.trim().toLowerCase();
                jjFilter(Array.from(document.querySelectorAll('table tbody tr[data-search]')), kw, null);
            });
        }
    },
    onCheck() { this._bulk?.sync(); },
    clearSel() { this._bulk?.clearSel(); },
    checkAll(master) { this._bulk?.checkAll(master); }
};

/* ============================ 站点巡检 ============================ */
const Health = {
    onlyBad: false,
    init() {
        jjBindSearch('health-search', '#health-table tbody tr', 'health-no-result', () => this.applyBad());
    },
    toggleBad(el) { this.onlyBad = el.checked; this.applyBad(); },
    applyBad() {
        if (!this.onlyBad) {
            document.querySelectorAll('#health-table tbody tr').forEach((tr) => {
                if (!tr.dataset.searchKwHidden) tr.hidden = false;
            });
            return;
        }
        document.querySelectorAll('#health-table tbody tr').forEach((tr) => {
            if (tr.dataset.bad === '1' && !tr.dataset.kwHidden) tr.hidden = false;
            else tr.hidden = true;
        });
    }
};

/* ============================ 日志搜索 ============================ */
function initLogs() {
    jjBindSearch('logs-search', '#logs-list li', 'logs-no-result');
}

/* ============================ 启动 ============================ */
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('nav-search')) Nav.init();
    if (document.getElementById('links-table')) Links.init();
    if (document.getElementById('req-bulk-form')) Req.init();
    if (document.getElementById('health-table')) Health.init();
    if (document.getElementById('logs-list')) initLogs();

    // 危险操作统一确认
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (e) => {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });
});
