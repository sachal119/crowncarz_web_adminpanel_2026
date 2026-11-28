(function () {
    const collator = new Intl.Collator('en', { numeric: true, sensitivity: 'base' });
    function compare(a, b, type, direction) {
        a = String(a ?? '').trim();
        b = String(b ?? '').trim();
        if (!a || !b) return !a === !b ? 0 : (!a ? 1 : -1);
        const result = type === 'number'
            ? Number(a.replace(/[^\d.+-]/g, '')) - Number(b.replace(/[^\d.+-]/g, ''))
            : collator.compare(a, b);
        return result * direction;
    }
    function controls(target, columns, apply, defaultKey) {
        const toolbar = document.createElement('div');
        toolbar.className = 'd-flex flex-wrap align-items-center gap-2 p-3 d-print-none';
        const label = document.createElement('label');
        label.textContent = 'Sort by';
        label.className = 'mb-0 fw-semibold';
        const field = document.createElement('select');
        field.className = 'form-select form-select-sm w-auto';
        field.id = 'list-sort-' + document.querySelectorAll('[data-sort-controls]').length;
        label.htmlFor = field.id;
        field.add(new Option('Original order', ''));
        columns.forEach((column, index) => field.add(new Option(column.label, String(index))));
        const order = document.createElement('select');
        order.className = 'form-select form-select-sm w-auto';
        order.setAttribute('aria-label', 'Sort direction');
        order.add(new Option('Ascending (0–9, A–Z)', '1'));
        order.add(new Option('Descending (Z–A, 9–0)', '-1'));
        const update = () => {
            order.disabled = field.value === '';
            apply(field.value === '' ? null : columns[Number(field.value)], Number(order.value));
        };
        field.addEventListener('change', update);
        order.addEventListener('change', update);
        order.disabled = true;
        toolbar.dataset.sortControls = '';
        toolbar.append(label, field, order);
        target.before(toolbar);
        const defaultIndex = columns.findIndex(column => column.key === defaultKey);
        if (defaultKey && defaultIndex !== -1) {
            field.value = String(defaultIndex);
            update();
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('table[data-user-sort]').forEach(table => {
            const body = table.tBodies[0];
            if (!body || !table.tHead) return;
            const headers = Array.from(table.tHead.rows[0].cells);
            const rows = Array.from(body.rows).filter(row => row.cells.length === headers.length);
            const columns = headers.flatMap((header, index) => header.hasAttribute('data-no-sort') ? [] : [{
                label: header.textContent.trim(), index,
                key: header.dataset.sortKey, type: header.dataset.sortType
            }]);
            controls(table.closest('.table-responsive') || table, columns, (column, direction) => {
                const value = row => column.key ? row.dataset[column.key] :
                    (row.cells[column.index].dataset.sortValue ?? row.cells[column.index].textContent);
                const sorted = rows.slice();
                if (column) sorted.sort((a, b) => compare(value(a), value(b), column.type, direction));
                sorted.forEach(row => body.appendChild(row));
            });
        });
        document.querySelectorAll('select[data-user-sort]').forEach(select => {
            const options = Array.from(select.options).filter(option => option.value !== '');
            controls(select, [{ label: 'Call Sign', key: 'callsign' }, { label: 'Driver Name', key: 'name' }], (column, direction) => {
                const selected = select.value;
                const sorted = options.slice();
                if (column) sorted.sort((a, b) => compare(a.dataset[column.key], b.dataset[column.key], 'text', direction));
                sorted.forEach(option => select.appendChild(option));
                select.value = selected;
                if (window.jQuery && window.jQuery(select).data('select2')) window.jQuery(select).trigger('change.select2');
            }, select.dataset.sortDefault);
        });
    });
})();
