document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    const categorySelect = document.querySelector('#category');
    const customCategory = document.querySelector('#custom-category');
    if (categorySelect && customCategory) {
        const updateCustomCategory = function () {
            const isCustom = categorySelect.value === '__new_category__';
            customCategory.hidden = !isCustom;
            customCategory.required = isCustom;
            if (isCustom) {
                customCategory.focus();
            }
        };
        categorySelect.addEventListener('change', updateCustomCategory);
        updateCustomCategory();
    }

    const search = document.querySelector('#search');
    const categoryFilter = document.querySelector('#category-filter');
    const categorySort = document.querySelector('#category-sort');
    const downloadLink = document.querySelector('#download-stock');
    const shareButton = document.querySelector('#share-stock');
    const shareStatus = document.querySelector('#share-status');
    const rows = document.querySelector('#stock-rows');
    const stockTable = document.querySelector('.stock-table');
    const itemCount = document.querySelector('#item-count');
    if (!search || !categoryFilter || !categorySort || !downloadLink || !shareButton || !shareStatus || !rows || !stockTable || !itemCount) {
        return;
    }

    let searchTimer;
    let requestNumber = 0;

    const makeCell = function (text, className) {
        const cell = document.createElement('td');
        if (className) {
            cell.className = className;
        }
        cell.textContent = text;
        return cell;
    };

    const renderItems = function (items) {
        rows.replaceChildren();
        if (items.length === 0) {
            const emptyRow = document.createElement('tr');
            const emptyCell = makeCell('No stock items found. Add an item to get started.', 'empty-state');
            emptyCell.colSpan = 4;
            emptyRow.appendChild(emptyCell);
            rows.appendChild(emptyRow);
            return;
        }

        let lastCategory = null;
        items.forEach(function (item) {
            const row = document.createElement('tr');
            const startsCategory = item.category !== lastCategory;
            if (Number(item.quantity) === 0) {
                row.classList.add('zero-quantity');
            }
            if (startsCategory && lastCategory !== null) {
                row.classList.add('category-start');
            }
            row.dataset.id = item.id;

            row.appendChild(makeCell(item.category));

            const itemCell = document.createElement('td');
            const itemWrap = document.createElement('div');
            itemWrap.className = 'item-cell';
            const name = document.createElement('strong');
            name.textContent = item.item_name;
            itemWrap.appendChild(name);

            const actions = document.createElement('div');
            actions.className = 'row-actions';
            const edit = document.createElement('a');
            edit.className = 'action-link';
            edit.href = 'edit_item.php?id=' + encodeURIComponent(item.id);
            edit.textContent = 'Edit';
            actions.appendChild(edit);

            const deleteForm = document.createElement('form');
            deleteForm.method = 'post';
            deleteForm.action = 'delete_item.php';
            deleteForm.className = 'inline-form';
            deleteForm.dataset.confirm = 'Delete ' + item.item_name + '? This action cannot be undone.';
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = 'csrf_token';
            csrf.value = stockTable.dataset.csrf;
            const itemId = document.createElement('input');
            itemId.type = 'hidden';
            itemId.name = 'id';
            itemId.value = item.id;
            const deleteButton = document.createElement('button');
            deleteButton.type = 'submit';
            deleteButton.className = 'action-link action-delete';
            deleteButton.textContent = 'Delete';
            deleteForm.append(csrf, itemId, deleteButton);
            actions.appendChild(deleteForm);

            itemWrap.appendChild(actions);
            itemCell.appendChild(itemWrap);
            row.appendChild(itemCell);
            row.appendChild(makeCell(item.quantity, 'center-cell'));
            row.appendChild(makeCell(item.unit, 'center-cell'));
            rows.appendChild(row);
            lastCategory = item.category;
        });
    };

    const refreshItems = async function () {
        const requestId = ++requestNumber;
        const params = new URLSearchParams({
            q: search.value.trim(),
            category: categoryFilter.value,
            sort: categorySort.value
        });
        const pageUrl = new URL(window.location.href);
        ['q', 'category', 'sort'].forEach(function (key) {
            const value = params.get(key);
            if (value) {
                pageUrl.searchParams.set(key, value);
            } else {
                pageUrl.searchParams.delete(key);
            }
        });
        window.history.replaceState({}, '', pageUrl);
        downloadLink.href = 'export_items.php?' + params.toString();

        itemCount.textContent = 'Loading stock items…';
        try {
            const response = await fetch('fetch_items.php?' + params.toString(), {
                headers: { Accept: 'application/json' }
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || 'Could not load stock items.');
            }
            if (requestId !== requestNumber) {
                return;
            }
            renderItems(result.items);
            itemCount.textContent = result.items.length + ' item' + (result.items.length === 1 ? '' : 's') + ' shown';
        } catch (error) {
            if (requestId === requestNumber) {
                itemCount.textContent = error.message;
            }
        }
    };

    search.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(refreshItems, 250);
    });
    categoryFilter.addEventListener('change', refreshItems);
    categorySort.addEventListener('change', refreshItems);

    shareButton.addEventListener('click', async function () {
        const shareData = {
            title: document.title,
            text: 'View the Stockwise stock list.',
            url: window.location.href
        };
        const copyLink = async function () {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(shareData.url);
                shareStatus.textContent = 'Stock list link copied.';
            } else {
                shareStatus.textContent = 'Sharing is unavailable here. Copy the page link from your address bar.';
            }
        };
        shareStatus.textContent = '';
        try {
            if (navigator.share) {
                await navigator.share(shareData);
                shareStatus.textContent = 'Stock list shared.';
            } else {
                await copyLink();
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            try {
                await copyLink();
            } catch (copyError) {
                shareStatus.textContent = 'Could not share or copy the stock list link.';
            }
        }
    });
});
