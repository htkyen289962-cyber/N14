(function () {
    'use strict';

    var maxLength = 2000;
    var dialog;
    var textarea;
    var title;
    var description;
    var counter;
    var errorMessage;
    var submitButton;
    var pendingResolve = null;
    var result = null;
    var previousFocus = null;

    function updateInputState() {
        var value = textarea.value.trim();
        var length = Array.from(textarea.value).length;
        var tooLong = length > maxLength;

        counter.textContent = length.toLocaleString('vi-VN') + ' / 2.000';
        counter.classList.toggle('is-over-limit', tooLong);
        submitButton.disabled = value.length === 0 || tooLong;

        if (tooLong) {
            errorMessage.textContent = 'Lý do không được vượt quá 2.000 ký tự.';
            errorMessage.hidden = false;
        } else {
            errorMessage.hidden = true;
        }
    }

    function closeDialog(value) {
        if (!dialog || !dialog.open) return;
        result = value;
        dialog.close();
    }

    function createDialog() {
        dialog = document.createElement('dialog');
        dialog.className = 'rejection-dialog';
        dialog.setAttribute('aria-labelledby', 'rejectionDialogTitle');
        dialog.setAttribute('aria-describedby', 'rejectionDialogDescription');
        dialog.innerHTML = [
            '<form class="rejection-dialog__form">',
            '  <div class="rejection-dialog__header">',
        
            '    <div class="rejection-dialog__heading">',
            '      <h2 id="rejectionDialogTitle"></h2>',
            '      <p id="rejectionDialogDescription"></p>',
            '    </div>',
            '    <button class="rejection-dialog__close" type="button" aria-label="Đóng">×</button>',
            '  </div>',
            '  <label class="rejection-dialog__label" for="rejectionDialogReason">',
            '    Lý do từ chối',
            '  </label>',
            '  <textarea id="rejectionDialogReason" rows="5" required placeholder="Nêu rõ lý do để người lập biết nội dung cần điều chỉnh." aria-describedby="rejectionDialogHint rejectionDialogError"></textarea>',
            '  <div class="rejection-dialog__meta">',
            '    <span id="rejectionDialogHint">Tối đa 2.000 ký tự</span>',
            '    <span class="rejection-dialog__counter" id="rejectionDialogCount">0 / 2.000</span>',
            '  </div>',
            '  <p class="rejection-dialog__error" id="rejectionDialogError" role="alert" hidden></p>',
            '  <div class="rejection-dialog__actions">',
            '    <button class="rejection-dialog__button rejection-dialog__cancel" type="button">Hủy</button>',
            '    <button class="rejection-dialog__button rejection-dialog__submit" type="submit" disabled>Xác nhận từ chối</button>',
            '  </div>',
            '</form>'
        ].join('');
        document.body.appendChild(dialog);

        var form = dialog.querySelector('.rejection-dialog__form');
        textarea = dialog.querySelector('#rejectionDialogReason');
        title = dialog.querySelector('#rejectionDialogTitle');
        description = dialog.querySelector('#rejectionDialogDescription');
        counter = dialog.querySelector('#rejectionDialogCount');
        errorMessage = dialog.querySelector('#rejectionDialogError');
        submitButton = dialog.querySelector('.rejection-dialog__submit');

        textarea.addEventListener('input', updateInputState);
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var value = textarea.value.trim();
            if (!value) {
                errorMessage.textContent = 'Vui lòng nhập lý do từ chối.';
                errorMessage.hidden = false;
                textarea.focus();
                return;
            }
            if (Array.from(value).length > maxLength) {
                updateInputState();
                textarea.focus();
                return;
            }
            closeDialog(value);
        });
        dialog.querySelector('.rejection-dialog__cancel').addEventListener('click', function () {
            closeDialog(null);
        });
        dialog.querySelector('.rejection-dialog__close').addEventListener('click', function () {
            closeDialog(null);
        });
        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeDialog(null);
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) closeDialog(null);
        });
        dialog.addEventListener('close', function () {
            var resolve = pendingResolve;
            pendingResolve = null;
            if (resolve) resolve(result);
            result = null;
            if (previousFocus && previousFocus.isConnected) previousFocus.focus();
            previousFocus = null;
        });
    }

    window.showRejectionDialog = function (options) {
        if (!dialog) createDialog();
        if (dialog.open) return Promise.resolve(null);

        options = options || {};
        previousFocus = document.activeElement;
        title.textContent = options.title || 'Từ chối hồ sơ';
        description.textContent = options.description ||
            'Vui lòng nhập lý do. Nội dung này sẽ được lưu và người lập có thể xem lại.';
        textarea.value = '';
        errorMessage.hidden = true;
        updateInputState();

        return new Promise(function (resolve) {
            pendingResolve = resolve;
            dialog.showModal();
            textarea.focus();
        });
    };
}());
