(function () {
    const PAGE_SIZES = [10, 20, 30, 50];
    const DEFAULT_PAGE_SIZE = 30;
    const instances = new Map();

    function createPager(tableEl, options = {}) {
        const tbody = tableEl.querySelector('tbody');
        if (!tbody) return null;

        let pageSize = PAGE_SIZES.includes(Number(options.pageSize))
            ? Number(options.pageSize)
            : DEFAULT_PAGE_SIZE;
        let currentPage = 1;
        let lastRowCount = -1;
        let isApplying = false;

        const bar = document.createElement('div');
        bar.className = 'tbl-pagination-bar';
        bar.innerHTML = `
            <div class="tbl-pagination-info" data-pg-info></div>
            <div class="tbl-pagination-center" data-pg-nav></div>
            <div class="tbl-pagination-size">
                <select class="tbl-pg-select" data-pg-size aria-label="Số dòng hiển thị">
                    ${PAGE_SIZES.map(sz => `<option value="${sz}"${sz === pageSize ? ' selected' : ''}>${sz}</option>`).join('')}
                </select>
            </div>
        `;

        const host = tableEl.closest('.table-responsive') || tableEl;
        host.insertAdjacentElement('afterend', bar);

        const infoEl = bar.querySelector('[data-pg-info]');
        const navEl = bar.querySelector('[data-pg-nav]');
        const sizeSelect = bar.querySelector('[data-pg-size]');

        sizeSelect.addEventListener('change', () => {
            pageSize = Number(sizeSelect.value) || DEFAULT_PAGE_SIZE;
            currentPage = 1;
            apply(false);
        });

        function getDataRows() {
            const rows = Array.from(tbody.querySelectorAll('tr'));
            if (rows.length === 1) {
                const cells = rows[0].querySelectorAll('td');
                if (cells.length === 1 && (cells[0].colSpan > 1 || rows[0].dataset.emptyRow === '1')) {
                    return [];
                }
            }
            return rows;
        }

        function buildPageItems(totalPages, page) {
            if (totalPages <= 6) {
                return Array.from({ length: totalPages }, (_, i) => i + 1);
            }
            if (page <= 3) {
                return [1, 2, 3, '...', totalPages];
            }
            if (page >= totalPages - 2) {
                return [1, '...', totalPages - 2, totalPages - 1, totalPages];
            }
            return [1, '...', page - 1, page, page + 1, '...', totalPages];
        }

        function renderNav(totalItems, totalPages, startIdx, endIdx) {
            if (totalItems === 0) {
                infoEl.innerHTML = 'Hiển thị <strong>0</strong> dòng';
                navEl.innerHTML = '';
                return;
            }

            infoEl.innerHTML = `Hiển thị <strong>${startIdx + 1}–${endIdx}</strong> / <strong>${totalItems}</strong> dòng`;
            navEl.innerHTML = '';

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'tbl-pg-btn tbl-pg-arrow';
            prevBtn.title = 'Trang trước';
            prevBtn.setAttribute('aria-label', 'Trang trước');
            prevBtn.innerHTML = '&lsaquo;';
            prevBtn.disabled = currentPage <= 1;
            prevBtn.addEventListener('click', () => goToPage(currentPage - 1));
            navEl.appendChild(prevBtn);

            buildPageItems(totalPages, currentPage).forEach(item => {
                if (item === '...') {
                    const dots = document.createElement('span');
                    dots.className = 'tbl-pg-dots';
                    dots.textContent = '...';
                    navEl.appendChild(dots);
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tbl-pg-btn' + (item === currentPage ? ' active' : '');
                btn.textContent = String(item);
                btn.addEventListener('click', () => goToPage(item));
                navEl.appendChild(btn);
            });

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'tbl-pg-btn tbl-pg-arrow';
            nextBtn.title = 'Trang sau';
            nextBtn.setAttribute('aria-label', 'Trang sau');
            nextBtn.innerHTML = '&rsaquo;';
            nextBtn.disabled = currentPage >= totalPages;
            nextBtn.addEventListener('click', () => goToPage(currentPage + 1));
            navEl.appendChild(nextBtn);
        }

        function apply(resetIfChanged = true) {
            if (isApplying) return;
            isApplying = true;

            try {
                const rows = getDataRows();
                const totalItems = rows.length;

                if (resetIfChanged && totalItems !== lastRowCount) {
                    currentPage = 1;
                }
                lastRowCount = totalItems;

                const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
                if (currentPage > totalPages) currentPage = totalPages;
                if (currentPage < 1) currentPage = 1;

                const startIdx = (currentPage - 1) * pageSize;
                const endIdx = Math.min(startIdx + pageSize, totalItems);

                rows.forEach((row, idx) => {
                    row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
                });

                renderNav(totalItems, totalPages, startIdx, endIdx);
            } finally {
                isApplying = false;
            }
        }

        function goToPage(page) {
            currentPage = page;
            apply(false);
        }

        const observer = new MutationObserver(() => apply(true));
        observer.observe(tbody, { childList: true });

        apply(true);

        return {
            refresh: (resetPage = false) => apply(resetPage),
            goToPage,
            setPageSize: (sz) => {
                if (PAGE_SIZES.includes(Number(sz))) {
                    pageSize = Number(sz);
                    sizeSelect.value = String(pageSize);
                    currentPage = 1;
                    apply(false);
                }
            }
        };
    }

    window.TablePaginator = {
        attach(selectorOrEl, options = {}) {
            const tableEl = typeof selectorOrEl === 'string'
                ? document.querySelector(selectorOrEl)
                : selectorOrEl;
            if (!tableEl) return null;

            if (instances.has(tableEl)) {
                const existing = instances.get(tableEl);
                if (options.pageSize) existing.setPageSize(options.pageSize);
                existing.refresh(Boolean(options.resetPage));
                return existing;
            }

            const inst = createPager(tableEl, options);
            if (inst) instances.set(tableEl, inst);
            return inst;
        },
        autoAttach(options = {}) {
            const tables = document.querySelectorAll('table.table');
            tables.forEach(tbl => {
                if (tbl.closest('.modal-overlay')) return;
                window.TablePaginator.attach(tbl, options);
            });
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        window.TablePaginator.autoAttach({ pageSize: DEFAULT_PAGE_SIZE });
    });
})();