document.addEventListener('DOMContentLoaded', function () {
    var errorBox = document.getElementById('loadError');
    var noticeBox = document.getElementById('loadNotice');
    var detailModal = document.getElementById('approvalDetailModal');
    var csrfToken = '';
    var pending = [];
    var history = [];
    var currentDocument = null;
    var detailResources = {
        request: 'requests',
        plan: 'plans',
        order: 'orders',
        bom: 'bom',
        receipt: 'receipts',
        issue: 'issues'
    };

    function api(payload) {
        var options = {
            method: payload ? 'POST' : 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        };
        if (payload) {
            payload.csrf_token = csrfToken;
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(payload);
        }

        return fetch('api.php', options).then(function (response) {
            return response.text().then(function (body) {
                var data;
                try {
                    data = JSON.parse(body);
                } catch (error) {
                    throw new Error('API không trả về JSON. Hãy kiểm tra nhật ký PHP/XAMPP.');
                }
                if (!response.ok) {
                    var apiError = new Error(data.error || 'Không thể xử lý yêu cầu.');
                    apiError.status = response.status;
                    throw apiError;
                }
                return data;
            });
        });
    }

    function formatDate(value) {
        var match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
        return match ? match[3] + '/' + match[2] + '/' + match[1] : '—';
    }

    function loadDocumentDetail(resource, documentId) {
        var params = new URLSearchParams();
        params.set('resource', resource);
        params.set('detail', documentId);
        return fetch('records_api.php?' + params.toString(), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        }).then(function (response) {
            return response.text().then(function (body) {
                var result;
                try {
                    result = JSON.parse(body);
                } catch (error) {
                    throw new Error('API chi tiết không trả về JSON. Hãy kiểm tra nhật ký PHP.');
                }
                if (!response.ok) {
                    var apiError = new Error(result.error || 'Không thể tải chi tiết hồ sơ.');
                    apiError.status = response.status;
                    throw apiError;
                }
                return result;
            });
        });
    }

    function statusKey(value) {
        var normalized = String(value || '').toLocaleLowerCase('vi').replace(/[\s_]/g, '');
        if (['tuchoi', 'từchối', 'rejected'].indexOf(normalized) !== -1) return 'rejected';
        if (['daduyet', 'đãduyệt', 'approved', 'datiepnhan', 'đãtiếpnhận', 'chothuchien', 'chờthựchiện'].indexOf(normalized) !== -1) return 'approved';
        if (['chuaduyet', 'chưaduyệt', 'notreviewed'].indexOf(normalized) !== -1) return 'not_reviewed';
        if (['choduyet', 'chờduyệt', 'pending'].indexOf(normalized) !== -1) return 'pending';
        return normalized;
    }

    function statusLabel(value) {
        var key = statusKey(value);
        if (key === 'approved') return 'Đã duyệt';
        if (key === 'rejected') return 'Từ chối';
        if (key === 'not_reviewed') return 'Chưa duyệt';
        if (key === 'pending') return 'Chờ duyệt';
        return value || 'Chưa cập nhật';
    }

    function renderApprovalItem(item, isHistory) {
        var article = document.createElement('article');
        var copy = document.createElement('div');
        var meta = document.createElement('div');
        var code = document.createElement('strong');
        var typeLabel = document.createElement('span');
        var date = document.createElement('time');
        var status = document.createElement('span');
        var description = document.createElement('p');
        var creator = document.createElement('small');
        var actions = document.createElement('div');
        var view = document.createElement('button');

        article.className = 'approval-item';
        article.dataset.documentId = item.document_id;
        article.dataset.documentType = item.document_type;
        copy.className = 'approval-copy';
        meta.className = 'document-meta';
        code.textContent = item.document_id;
        typeLabel.textContent = item.document_type_name;
        date.textContent = formatDate(item.created_at);
        date.dateTime = item.created_at || '';
        status.className = 'approval-status approval-status-' + statusKey(item.status);
        status.textContent = statusLabel(item.status);
        meta.appendChild(code);
        meta.appendChild(typeLabel);
        meta.appendChild(date);
        meta.appendChild(status);
        description.className = 'approval-description';
        description.textContent = item.description || 'Không có mô tả';
        creator.className = 'approval-creator';
        if (isHistory) {
            creator.textContent = (item.reviewer_name ? 'Người xử lý: ' + item.reviewer_name : 'Người lập: ' + (item.creator_name || 'Không xác định'));
        } else {
            creator.textContent = 'Người lập: ' + (item.creator_name || 'Không xác định');
        }
        copy.appendChild(meta);
        copy.appendChild(description);
        copy.appendChild(creator);

        actions.className = 'approval-actions';
        view.type = 'button';
        view.className = 'button button-outline button-small';
        view.dataset.viewApproval = item.document_id;
        view.dataset.detailResource = detailResources[item.document_type] || '';
        view.textContent = 'Xem chi tiết';
        actions.appendChild(view);
        article.appendChild(copy);
        article.appendChild(actions);
        return article;
    }

    function filterItems(items, prefix) {
        var term = document.getElementById('approvalSearch' + prefix).value.trim().toLocaleLowerCase('vi');
        var type = document.getElementById('approvalType' + prefix).value;
        var statusControl = document.getElementById('approvalStatus' + prefix);
        var status = statusControl ? statusControl.value : '';
        var date = document.getElementById('approvalDate' + prefix).value;

        return items.filter(function (item) {
            if (type && item.document_type !== type) return false;
            if (status && statusKey(item.status) !== status) return false;
            if (date && String(item.created_at || '').slice(0, 10) !== date) return false;
            var searchable = [
                item.document_id,
                item.document_type_name,
                item.status,
                item.description,
                item.creator_name,
                item.reviewer_name
            ].join(' ').toLocaleLowerCase('vi');
            return searchable.indexOf(term) !== -1;
        });
    }

    function renderList(key, prefix, items, isHistory) {
        var list = document.getElementById('approvalList-' + key);
        var empty = document.getElementById('approvalEmpty-' + key);
        var count = document.getElementById('approvalCount-' + key);
        var filteredItems = filterItems(items, prefix);

        list.replaceChildren();
        count.textContent = String(filteredItems.length);
        empty.hidden = filteredItems.length > 0;
        empty.textContent = items.length
            ? 'Không có hồ sơ nào khớp bộ lọc.'
            : (isHistory ? 'Chưa có lịch sử phê duyệt.' : 'Chưa có yêu cầu nào cần xử lý.');
        filteredItems.forEach(function (item) {
            list.appendChild(renderApprovalItem(item, isHistory));
        });
    }

    function render() {
        renderList('pending', 'Pending', pending, false);
        renderList('history', 'History', history, true);
    }

    function renderDocumentDetail(data) {
        currentDocument = data.document;
        document.getElementById('approvalDetailTitle').textContent = data.document.title;
        document.getElementById('approvalDetailSubtitle').textContent =
            'Kiểm tra nội dung và các dòng hàng trước khi quyết định.';

        var fields = document.getElementById('approvalDetailFields');
        fields.replaceChildren();
        data.fields.forEach(function (field) {
            var row = document.createElement('div');
            var label = document.createElement('span');
            var value = document.createElement('strong');
            row.className = 'record-detail-field';
            label.textContent = field.label;
            value.textContent = /ngày|hạn|lúc/i.test(field.label) && field.value !== '—'
                ? formatDate(field.value)
                : field.value;
            row.appendChild(label);
            row.appendChild(value);
            fields.appendChild(row);
        });

        var itemRows = document.getElementById('approvalDetailItems');
        var noItems = document.getElementById('approvalNoItems');
        itemRows.replaceChildren();
        noItems.hidden = data.items.length > 0;
        data.items.forEach(function (item) {
            var row = document.createElement('tr');
            [
                item.item_id || item.item_type || '—',
                item.item_name || '—',
                (Number(item.quantity) || 0).toLocaleString('vi-VN', { maximumFractionDigits: 3 }),
                item.unit || '—',
                item.note || '—'
            ].forEach(function (text) {
                var cell = document.createElement('td');
                cell.textContent = String(text);
                row.appendChild(cell);
            });
            itemRows.appendChild(row);
        });

        document.getElementById('approveApproval').hidden = !data.document.can_review;
        document.getElementById('rejectApproval').hidden = !data.document.can_review;
        document.getElementById('approvalReadOnlyNote').hidden = data.document.can_review;
        detailModal.showModal();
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
        var approveButton = document.getElementById('approveApproval');
        var rejectButton = document.getElementById('rejectApproval');
        approveButton.disabled = true;
        rejectButton.disabled = true;
        api({
            action: 'review_document',
            document_id: currentDocument.review_id,
            document_type: currentDocument.review_type,
            decision: decision,
            reason: reason
        }).then(function (result) {
            detailModal.close();
            noticeBox.textContent = result.message;
            noticeBox.hidden = false;
            load();
        }).catch(showError).finally(function () {
            approveButton.disabled = false;
            rejectButton.disabled = false;
        });
    }

    function showError(error) {
        errorBox.hidden = false;
        errorBox.textContent = error.message || 'Không thể tải hàng đợi phê duyệt.';
        if (error.status === 401) {
            var loginLink = document.createElement('a');
            loginLink.href = '../auth/login.php';
            loginLink.className = 'error-link';
            loginLink.textContent = ' Đăng nhập lại';
            errorBox.appendChild(loginLink);
        }
    }

    function load() {
        errorBox.hidden = true;
        api(null).then(function (data) {
            csrfToken = data.csrf_token;
            pending = data.pending;
            history = data.approval_history || [];
            render();
        }).catch(showError);
    }

    [
        'approvalSearchPending',
        'approvalTypePending',
        'approvalDatePending',
        'approvalSearchHistory',
        'approvalTypeHistory',
        'approvalStatusHistory',
        'approvalDateHistory'
    ].forEach(function (id) {
        var control = document.getElementById(id);
        control.addEventListener(control.tagName === 'INPUT' && control.type === 'search' ? 'input' : 'change', render);
    });
    document.getElementById('refreshApprovals').addEventListener('click', load);
    document.getElementById('closeApprovalDetail').addEventListener('click', function () {
        detailModal.close();
    });
    document.getElementById('approveApproval').addEventListener('click', function () {
        review('approve');
    });
    document.getElementById('rejectApproval').addEventListener('click', function () {
        review('reject');
    });

    document.addEventListener('click', function (event) {
        var viewButton = event.target.closest('[data-view-approval]');
        if (viewButton) {
            if (!viewButton.dataset.detailResource) {
                showError(new Error('Không hỗ trợ xem chi tiết loại hồ sơ này.'));
                return;
            }
            loadDocumentDetail(viewButton.dataset.detailResource, viewButton.dataset.viewApproval)
                .then(renderDocumentDetail)
                .catch(showError);
            return;
        }
    });

    load();
});