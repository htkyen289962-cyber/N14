document.addEventListener('DOMContentLoaded', function () {
    var page = document.querySelector('.record-dashboard');
    var resource = page.dataset.resource;
    var errorBox = document.getElementById('recordError');
    var noticeBox = document.getElementById('recordNotice');
    var toast = document.getElementById('recordToast');
    var tableBody = document.getElementById('recordRows');
    var searchInput = document.getElementById('recordSearch');
    var statusFilter = document.getElementById('recordStatus');
    var monthFilter = document.getElementById('recordMonth');
    var warehouseFilter = document.getElementById('recordWarehouse');
    var detailModal = document.getElementById('recordDetailModal');
    var csrfToken = '';
    var records = [];
    var pagination = { page: 1, total_pages: 1, total: 0 };
    var currentPage = 1;
    var currentDocument = null;
    var searchTimer;
    var toastTimer;

    function formatDate(value) {
        if (!value) return '—';
        var match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : String(value).replace('T', ' ').slice(0, 16);
    }

    function formatNumber(value) {
        return (Number(value) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 3 });
    }

    function normalizedStatus(value) {
        return String(value || '').toLocaleLowerCase('vi').replace(/[\s_]/g, '');
    }

    function statusLabel(value) {
        var normalized = normalizedStatus(value);
        var labels = {
            choduyet: 'Chờ duyệt',
            'chờduyệt': 'Chờ duyệt',
            pending: 'Chờ duyệt',
            chuaduyet: 'Chưa duyệt',
            daduyet: 'Đã duyệt',
            approved: 'Đã duyệt',
            chothuchien: 'Chờ thực hiện',
            'chờthựchiện': 'Chờ thực hiện',
            dangthuchien: 'Đang thực hiện',
            'đangthựchiện': 'Đang thực hiện',
            inprogress: 'Đang thực hiện',
            hoanthanh: 'Hoàn thành',
            completed: 'Hoàn thành',
            tuchoi: 'Từ chối',
            rejected: 'Từ chối',
            huy: 'Đã hủy',
            canceled: 'Đã hủy',
            cancelled: 'Đã hủy'
        };
        return labels[normalized] || value || 'Chưa cập nhật';
    }

    function apiUrl(pageNumber) {
        var params = new URLSearchParams();
        params.set('resource', resource);
        params.set('page', String(pageNumber || 1));
        if (searchInput.value.trim()) params.set('q', searchInput.value.trim());
        if (statusFilter && statusFilter.value) params.set('status', statusFilter.value);
        if (monthFilter && monthFilter.value) params.set('month', monthFilter.value);
        if (warehouseFilter && warehouseFilter.value) params.set('warehouse', warehouseFilter.value);
        return 'records_api.php?' + params.toString();
    }

    function request(url, options) {
        return fetch(url, options || { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (response) {
                return response.text().then(function (body) {
                    var result;
                    try {
                        result = JSON.parse(body);
                    } catch (error) {
                        throw new Error('API không trả về JSON. Hãy kiểm tra nhật ký PHP/XAMPP.');
                    }
                    if (!response.ok) {
                        var apiError = new Error(result.error || 'Không thể xử lý yêu cầu.');
                        apiError.status = response.status;
                        throw apiError;
                    }
                    return result;
                });
            });
    }

    function appendCell(row, value, className) {
        var cell = document.createElement('td');
        if (className) cell.className = className;
        cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        row.appendChild(cell);
        return cell;
    }

    function statusCell(row, record) {
        var cell = document.createElement('td');
        var badge = document.createElement('span');
        var key = normalizedStatus(record.status);
        var className = record.can_review ? 'pending' :
            (['daduyet', 'approved', 'hoanthanh', 'completed'].indexOf(key) !== -1 ? 'approved' :
                (['tuchoi', 'rejected', 'huy', 'canceled', 'cancelled'].indexOf(key) !== -1 ? 'rejected' : 'active'));
        badge.className = 'record-status record-status-' + className;
        badge.textContent = statusLabel(record.status);
        cell.appendChild(badge);
        row.appendChild(cell);
    }

    function renderRow(record) {
        var row = document.createElement('tr');
        if (resource === 'requests') {
            appendCell(row, record.record_id, 'record-code');
            appendCell(row, formatDate(record.record_date));
            appendCell(row, formatDate(record.due_date));
            appendCell(row, record.creator_name);
            appendCell(row, record.purpose);
            statusCell(row, record);
        } else if (resource === 'plans') {
            appendCell(row, record.record_id, 'record-code');
            appendCell(row, record.products || 'Chưa có sản phẩm');
            appendCell(row, formatNumber(record.quantity));
            appendCell(row, formatDate(record.record_date));
            appendCell(row, formatDate(record.due_date));
            statusCell(row, record);
        } else if (resource === 'orders') {
            appendCell(row, record.record_id, 'record-code');
            appendCell(row, record.product_name || 'Chưa gắn sản phẩm');
            appendCell(row, formatNumber(record.quantity));
            appendCell(row, formatDate(record.start_date));
            appendCell(row, formatDate(record.due_date));
            var target = Number(record.quantity) || 0;
            var actual = (Number(record.good_units) || 0) + (Number(record.scrap_units) || 0);
            var progress = target > 0 ? Math.min(100, actual / target * 100) : 0;
            appendCell(row, formatNumber(progress) + '%');
            statusCell(row, record);
        } else {
            appendCell(row, record.item_id, 'record-code');
            appendCell(row, record.item_name);
            appendCell(row, record.category_name);
            appendCell(row, record.warehouse_name);
            appendCell(row, formatNumber(record.quantity) + ' ' + (record.unit || ''));
            appendCell(row, formatDate(record.updated_at));
        }

        var actionCell = document.createElement('td');
        var viewButton = document.createElement('button');
        viewButton.type = 'button';
        viewButton.className = 'button button-outline button-small';
        viewButton.textContent = 'Xem chi tiết';
        viewButton.dataset.viewRecord = record.record_id || record.item_id;
        if (resource === 'inventory') {
            viewButton.dataset.itemType = record.item_type;
            viewButton.dataset.warehouseId = record.warehouse_id;
        }
        actionCell.appendChild(viewButton);
        row.appendChild(actionCell);
        tableBody.appendChild(row);
    }

    function renderRows() {
        tableBody.replaceChildren();
        if (!records.length) {
            var row = document.createElement('tr');
            var cell = document.createElement('td');
            cell.colSpan = resource === 'orders' ? 8 : 7;
            cell.className = 'empty-state';
            cell.textContent = 'Không có dữ liệu phù hợp với bộ lọc.';
            row.appendChild(cell);
            tableBody.appendChild(row);
        } else {
            records.forEach(renderRow);
        }

        var start = pagination.total ? ((pagination.page - 1) * 10) + 1 : 0;
        var end = Math.min(pagination.page * 10, pagination.total);
        document.getElementById('recordTotal').textContent = formatNumber(pagination.total);
        document.getElementById('recordRange').textContent =
            'Hiển thị ' + start + '–' + end + ' / ' + formatNumber(pagination.total) + ' kết quả';
        renderPagination();
    }

    function renderPagination() {
        var nav = document.getElementById('recordPagination');
        nav.replaceChildren();
        if (pagination.total_pages <= 1) return;
        var previous = document.createElement('button');
        previous.type = 'button';
        previous.className = 'button button-outline button-small';
        previous.textContent = '‹';
        previous.setAttribute('aria-label', 'Trang trước');
        previous.disabled = pagination.page <= 1;
        previous.dataset.page = String(pagination.page - 1);
        nav.appendChild(previous);

        var current = document.createElement('span');
        current.textContent = pagination.page + ' / ' + pagination.total_pages;
        nav.appendChild(current);

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'button button-outline button-small';
        next.textContent = '›';
        next.setAttribute('aria-label', 'Trang sau');
        next.disabled = pagination.page >= pagination.total_pages;
        next.dataset.page = String(pagination.page + 1);
        nav.appendChild(next);
    }

    function renderWarehouses(warehouses) {
        if (!warehouseFilter) return;
        var selected = warehouseFilter.value;
        warehouseFilter.replaceChildren();
        var all = document.createElement('option');
        all.value = '';
        all.textContent = 'Tất cả kho';
        warehouseFilter.appendChild(all);
        warehouses.forEach(function (warehouse) {
            var option = document.createElement('option');
            option.value = warehouse.warehouse_id;
            option.textContent = warehouse.warehouse_name;
            warehouseFilter.appendChild(option);
        });
        warehouseFilter.value = selected;
    }

    function load(pageNumber) {
        errorBox.hidden = true;
        request(apiUrl(pageNumber || currentPage)).then(function (data) {
            csrfToken = data.csrf_token;
            records = data.records;
            pagination = data.pagination;
            currentPage = pagination.page;
            renderWarehouses(data.warehouses || []);
            renderRows();
        }).catch(showError);
    }

    function showError(error) {
        errorBox.hidden = false;
        errorBox.textContent = error.message || 'Không thể tải dữ liệu.';
        if (error.status === 401) {
            var link = document.createElement('a');
            link.href = '../auth/login.php';
            link.className = 'error-link';
            link.textContent = ' Đăng nhập lại';
            errorBox.appendChild(link);
        }
    }

    function renderDetail(data) {
        var documentInfo = data.document;
        currentDocument = documentInfo;
        document.getElementById('recordDetailTitle').textContent = documentInfo.title;
        document.getElementById('recordDetailSubtitle').textContent =
            resource === 'inventory' ? 'Thông tin tồn kho ở chế độ chỉ xem.' : 'Thông tin hồ sơ và các dòng chi tiết.';

        var fields = document.getElementById('recordDetailFields');
        fields.replaceChildren();
        data.fields.forEach(function (field) {
            var row = document.createElement('div');
            var label = document.createElement('span');
            var value = document.createElement('strong');
            row.className = 'record-detail-field';
            label.textContent = field.label;
            value.textContent = field.value === '—' ? '—' : formatDate(field.value);
            if (!/ngày|hạn|lúc/i.test(field.label)) value.textContent = field.value || '—';
            row.appendChild(label);
            row.appendChild(value);
            fields.appendChild(row);
        });

        var itemSection = document.querySelector('.record-detail-items-section');
        var itemRows = document.getElementById('recordDetailItems');
        var noItems = document.getElementById('recordNoItems');
        itemRows.replaceChildren();
        itemSection.hidden = resource === 'inventory';
        noItems.hidden = data.items.length > 0;
        data.items.forEach(function (item) {
            var row = document.createElement('tr');
            appendCell(row, item.item_id || item.item_type || '—');
            appendCell(row, item.item_name || '—');
            appendCell(row, formatNumber(item.quantity));
            appendCell(row, item.unit || '—');
            appendCell(row, item.note || '—');
            itemRows.appendChild(row);
        });

        var approveButton = document.getElementById('approveRecord');
        var rejectButton = document.getElementById('rejectRecord');
        var readonlyNote = document.getElementById('recordReadonlyNote');
        approveButton.hidden = !documentInfo.can_review;
        rejectButton.hidden = !documentInfo.can_review;
        readonlyNote.hidden = documentInfo.can_review;
        readonlyNote.textContent = resource === 'inventory'
            ? 'Admin chỉ có quyền xem dữ liệu này.'
            : 'Hồ sơ đã xử lý hoặc không thuộc trạng thái chờ duyệt.';
        detailModal.showModal();
    }

    function openDetail(button) {
        var params = new URLSearchParams();
        params.set('resource', resource);
        params.set('detail', button.dataset.viewRecord);
        if (resource === 'inventory') {
            params.set('item_type', button.dataset.itemType);
            params.set('warehouse_id', button.dataset.warehouseId);
        }
        request('records_api.php?' + params.toString()).then(renderDetail).catch(showError);
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function () {
            toast.classList.remove('visible');
        }, 3500);
    }

    function initializeRequestModal() {
        var openButton = document.getElementById('openRequestForm');
        var requestModal = document.getElementById('requestModal');
        var requestForm = document.getElementById('requestForm');
        var productSelect = document.getElementById('requestProduct');
        var cancelButton = document.getElementById('cancelRequestForm');
        var openProductButton = document.getElementById('openProductForm');
        var productModal = document.getElementById('newProductModal');
        var productForm = document.getElementById('newProductForm');
        var productCategorySelect = document.getElementById('newProductCategory');
        var openCategoryButton = document.getElementById('openCategoryForm');
        var categoryModal = document.getElementById('newCategoryModal');
        var categoryForm = document.getElementById('newCategoryForm');
        var productCategories = [];
        if (!openButton || !requestModal || !requestForm || !productSelect
            || !openProductButton || !productModal || !productForm || !productCategorySelect
            || !openCategoryButton || !categoryModal || !categoryForm) return;

        openButton.addEventListener('click', function () {
            request('api.php').then(function (data) {
                productSelect.replaceChildren();
                var placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = '-- Chọn sản phẩm --';
                productSelect.appendChild(placeholder);
                (data.products || []).forEach(function (product) {
                    var option = document.createElement('option');
                    option.value = product.ma_sp;
                    option.textContent = product.ma_sp + ' - ' + product.ten_sp +
                        (product.don_vi_tinh ? ' (' + product.don_vi_tinh + ')' : '');
                    productSelect.appendChild(option);
                });
                productCategories = data.product_categories || [];
                productCategorySelect.replaceChildren();
                var categoryPlaceholder = document.createElement('option');
                categoryPlaceholder.value = '';
                categoryPlaceholder.textContent = '-- Chọn loại sản phẩm --';
                productCategorySelect.appendChild(categoryPlaceholder);
                productCategories.forEach(function (category) {
                    var option = document.createElement('option');
                    option.value = category.ma_loai_sp;
                    option.textContent = category.ten_loai_sp;
                    productCategorySelect.appendChild(option);
                });
                requestForm.reset();
                requestModal.showModal();
            }).catch(showError);
        });

        cancelButton.addEventListener('click', function () {
            requestModal.close();
        });

        openProductButton.addEventListener('click', function () {
            productForm.reset();
            productModal.showModal();
        });

        document.getElementById('cancelNewProduct').addEventListener('click', function () {
            productModal.close();
        });

        openCategoryButton.addEventListener('click', function () {
            categoryForm.reset();
            categoryModal.showModal();
        });

        document.getElementById('cancelNewCategory').addEventListener('click', function () {
            categoryModal.close();
        });

        categoryForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var saveCategoryButton = document.getElementById('saveNewCategory');
            saveCategoryButton.disabled = true;
            request('api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: csrfToken,
                    action: 'create_product_category',
                    category_name: document.getElementById('newCategoryName').value.trim()
                })
            }).then(function (result) {
                var category = result.category;
                var option = document.createElement('option');
                option.value = category.ma_loai_sp;
                option.textContent = category.ten_loai_sp;
                productCategorySelect.appendChild(option);
                productCategorySelect.value = category.ma_loai_sp;
                productCategories.push(category);
                categoryModal.close();
                showToast(result.message);
            }).catch(function (error) {
                showToast(error.message || 'Không thể thêm loại sản phẩm.');
            }).finally(function () {
                saveCategoryButton.disabled = false;
            });
        });

        productForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var saveProductButton = document.getElementById('saveNewProduct');
            saveProductButton.disabled = true;
            request('api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: csrfToken,
                    action: 'create_product',
                    product_name: document.getElementById('newProductName').value.trim(),
                    unit: document.getElementById('newProductUnit').value.trim(),
                    category_id: productCategorySelect.value
                })
            }).then(function (result) {
                var product = result.product;
                var option = document.createElement('option');
                option.value = product.ma_sp;
                option.textContent = product.ma_sp + ' - ' + product.ten_sp +
                    (product.don_vi_tinh ? ' (' + product.don_vi_tinh + ')' : '');
                productSelect.appendChild(option);
                productSelect.value = product.ma_sp;
                productModal.close();
                showToast(result.message);
            }).catch(function (error) {
                showToast(error.message || 'Không thể thêm sản phẩm.');
            }).finally(function () {
                saveProductButton.disabled = false;
            });
        });

        requestForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var saveButton = document.getElementById('saveRequest');
            saveButton.disabled = true;
            request('api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: csrfToken,
                    action: 'create_request',
                    purpose: document.getElementById('requestPurpose').value.trim(),
                    due_date: document.getElementById('requestDueDate').value,
                    items: [{
                        product_id: productSelect.value,
                        quantity: document.getElementById('requestQuantity').value,
                        note: document.getElementById('requestItemNote').value.trim()
                    }]
                })
            }).then(function (result) {
                requestModal.close();
                noticeBox.textContent = result.message;
                noticeBox.hidden = false;
                load(1);
            }).catch(function (error) {
                showToast(error.message || 'Không thể gửi yêu cầu sản xuất.');
            }).finally(function () {
                saveButton.disabled = false;
            });
        });
    }

    async function review(decision) {
        if (!currentDocument || !currentDocument.can_review) return;
        var reason = '';
        if (decision === 'reject') {
            reason = await window.showRejectionDialog({
                title: 'Từ chối hồ sơ',
                description: 'Bạn đang xử lý ' + (currentDocument.title || 'hồ sơ này') +
                    '. Hãy nêu rõ lý do để người lập biết nội dung cần điều chỉnh.'
            });
            if (reason === null) return;
        }
        var approveButton = document.getElementById('approveRecord');
        var rejectButton = document.getElementById('rejectRecord');
        approveButton.disabled = true;
        rejectButton.disabled = true;
        request('api.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: csrfToken,
                action: 'review_document',
                document_type: currentDocument.review_type,
                document_id: currentDocument.review_id,
                decision: decision,
                reason: reason
            })
        }).then(function (result) {
            detailModal.close();
            noticeBox.textContent = result.message;
            noticeBox.hidden = false;
            load(currentPage);
        }).catch(function (error) {
            showToast(error.message || 'Không thể xử lý phê duyệt.');
        }).finally(function () {
            approveButton.disabled = false;
            rejectButton.disabled = false;
        });
    }

    document.getElementById('refreshRecords').addEventListener('click', function () {
        load(currentPage);
    });
    document.getElementById('closeRecordDetail').addEventListener('click', function () {
        detailModal.close();
    });
    document.getElementById('approveRecord').addEventListener('click', function () {
        review('approve');
    });
    document.getElementById('rejectRecord').addEventListener('click', function () {
        review('reject');
    });
    initializeRequestModal();

    [statusFilter, monthFilter, warehouseFilter].forEach(function (filter) {
        if (filter) filter.addEventListener('change', function () { load(1); });
    });
    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () { load(1); }, 250);
    });
    document.addEventListener('click', function (event) {
        var viewButton = event.target.closest('[data-view-record]');
        if (viewButton) {
            openDetail(viewButton);
            return;
        }
        var pageButton = event.target.closest('[data-page]');
        if (pageButton && !pageButton.disabled) load(Number(pageButton.dataset.page));
    });

    load(1);
});
