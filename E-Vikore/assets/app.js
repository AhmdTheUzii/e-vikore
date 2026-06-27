document.addEventListener('DOMContentLoaded', function () {
    const tables = document.querySelectorAll('.datatable');
    tables.forEach(initDataTable);
    initSidebarToggle();
    initThemeToggle();
});

function initSidebarToggle() {
    const storageKey = 'evikoreSidebarCollapsed';
    const toggleButton = document.getElementById('sidebarToggle');
    const body = document.body;

    function setCollapsed(collapsed) {
        body.classList.toggle('sidebar-collapsed', collapsed);
        localStorage.setItem(storageKey, collapsed ? '1' : '0');
    }

    const storedValue = localStorage.getItem(storageKey);
    if (storedValue === '1') {
        setCollapsed(true);
    }

    if (!toggleButton) {
        return;
    }

    toggleButton.addEventListener('click', function () {
        setCollapsed(!body.classList.contains('sidebar-collapsed'));
    });
}

function initThemeToggle() {
    const storageKey = 'evikoreTheme';
    const toggleButtons = document.querySelectorAll('[data-theme-toggle]');
    const body = document.body;

    function updateButtonText() {
        const isDark = body.classList.contains('dark-mode');
        const iconClass = isDark ? 'bi-sun-fill' : 'bi-moon-stars-fill';
        const label = isDark ? 'Light Mode' : 'Dark Mode';
        toggleButtons.forEach(button => {
            button.innerHTML = `<i class="bi ${iconClass} me-2"></i><span class="label-text">${label}</span>`;
        });
    }

    function setTheme(theme) {
        const useDark = theme === 'dark';
        body.classList.toggle('dark-mode', useDark);
        localStorage.setItem(storageKey, useDark ? 'dark' : 'light');
        updateButtonText();
    }

    const storedTheme = localStorage.getItem(storageKey);
    if (storedTheme === 'dark' || storedTheme === 'light') {
        setTheme(storedTheme);
    } else {
        setTheme('light');
    }

    toggleButtons.forEach(button => {
        button.addEventListener('click', function () {
            setTheme(body.classList.contains('dark-mode') ? 'light' : 'dark');
        });
    });
}

function initDataTable(table) {
    const rows = Array.from(table.tBodies[0].rows);
    const perPage = parseInt(table.dataset.pagesize, 10) || 8;
    const tableWrapper = document.createElement('div');
    tableWrapper.className = 'table-actions';

    const searchInput = document.createElement('input');
    searchInput.type = 'search';
    searchInput.placeholder = 'Cari data...';
    searchInput.className = 'form-control';
    searchInput.addEventListener('input', () => { currentPage = 1; update(); });

    const infoBox = document.createElement('div');
    infoBox.className = 'text-muted small';
    infoBox.textContent = 'Menampilkan data...';

    const pagination = document.createElement('nav');
    pagination.className = 'pagination';
    pagination.setAttribute('aria-label', 'Pagination');

    tableWrapper.append(searchInput, infoBox);
    table.parentNode.insertBefore(tableWrapper, table);
    table.parentNode.insertBefore(pagination, table.nextSibling);

    const headers = Array.from(table.querySelectorAll('thead th'));
    let currentPage = 1;
    let currentSort = { index: null, direction: 1 };
    let filteredRows = rows.slice();

    headers.forEach((th, index) => {
        th.classList.add('sortable');
        th.addEventListener('click', function () {
            if (currentSort.index === index) {
                currentSort.direction = -currentSort.direction;
            } else {
                currentSort.index = index;
                currentSort.direction = 1;
            }
            headers.forEach(header => header.classList.remove('sorted-asc', 'sorted-desc'));
            th.classList.add(currentSort.direction === 1 ? 'sorted-asc' : 'sorted-desc');
            sortRows();
            render();
        });
    });

    function update() {
        filterRows();
        render();
    }

    function filterRows() {
        const query = searchInput.value.trim().toLowerCase();
        filteredRows = rows.filter(row => row.textContent.toLowerCase().includes(query));
        if (currentSort.index !== null) {
            sortRows();
        }
    }

    function sortRows() {
        const index = currentSort.index;
        if (index === null) {
            return;
        }
        filteredRows.sort((a, b) => {
            const cellA = a.cells[index]?.textContent.trim() || '';
            const cellB = b.cells[index]?.textContent.trim() || '';
            const numA = parseFloat(cellA.replace(/[,\s]/g, ''));
            const numB = parseFloat(cellB.replace(/[,\s]/g, ''));
            if (!isNaN(numA) && !isNaN(numB)) {
                return currentSort.direction * (numA - numB);
            }
            return currentSort.direction * cellA.localeCompare(cellB, 'id', { numeric: true });
        });
    }

    function render() {
        const total = filteredRows.length;
        const pageCount = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > pageCount) {
            currentPage = pageCount;
        }
        rows.forEach(row => row.style.display = 'none');
        const start = (currentPage - 1) * perPage;
        const end = start + perPage;
        filteredRows.slice(start, end).forEach(row => row.style.display = 'table-row');

        infoBox.textContent = total === 0 ? 'Tidak ada data yang cocok.' : `Menampilkan ${Math.min(start + 1, total)}–${Math.min(end, total)} dari ${total} data`;
        renderPagination(pageCount);
    }

    function renderPagination(pageCount) {
        pagination.innerHTML = '';
        if (pageCount <= 1) {
            return;
        }
        const prevLi = createPageItem('Prev', currentPage > 1, () => { currentPage--; render(); });
        pagination.appendChild(prevLi);
        for (let i = 1; i <= pageCount; i++) {
            pagination.appendChild(createPageItem(i, true, () => { currentPage = i; render(); }, currentPage === i));
        }
        const nextLi = createPageItem('Next', currentPage < pageCount, () => { currentPage++; render(); });
        pagination.appendChild(nextLi);
    }

    function createPageItem(label, enabled, action, active = false) {
        const li = document.createElement('li');
        li.className = 'page-item' + (enabled ? '' : ' disabled') + (active ? ' active' : '');
        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.textContent = label;
        a.addEventListener('click', function (event) {
            event.preventDefault();
            if (enabled) {
                action();
            }
        });
        li.appendChild(a);
        return li;
    }

    update();
}
