let bomList = [], spList = [], vtList = [], vtTypeList = [], activeMaterialSelect = null, activeTypeSelect = null;

document.addEventListener('DOMContentLoaded', () => {
    loadData(); loadCreateInfo();
    document.getElementById('searchInput').addEventListener('input', renderTable);
    document.getElementById('statusFilter').addEventListener('change', renderTable);
    document.getElementById('fm_ngay_tao').value = new Date().toISOString().split('T')[0];
    document.getElementById('materialForm').addEventListener('submit', saveMaterial);
    document.getElementById('newMaterialType').addEventListener('change', handleMaterialTypeChange);
    document.getElementById('materialTypeForm').addEventListener('submit', saveMaterialType);
});

function loadData() {
    fetch('../api/bom_kehoach/get_data.php?action=list').then(r=>r.json()).then(d => {
        if(d.success) { bomList = d.data; renderTable(); }
    });
}

function loadCreateInfo() {
    fetch('../api/bom_kehoach/get_data.php?action=create_info').then(r=>r.json()).then(d => {
        if(d.success) {
            spList = d.san_pham; vtList = d.vat_tu;
            vtTypeList = d.loai_vat_tu || [];
            document.getElementById('fm_sp').innerHTML = '<option value="">-- Chọn Sản phẩm --</option>' + spList.map(s => `<option value="${s.ma_sp}">${s.ma_sp} - ${s.ten_sp}</option>`).join('');
            const typeSelect = document.getElementById('newMaterialType');
            typeSelect.replaceChildren(new Option('-- Chọn loại vật tư --', ''));
            vtTypeList.forEach(type => {
                typeSelect.appendChild(new Option(type.ma_loai_vt + ' - ' + type.ten_loai_vt, type.ma_loai_vt));
            });
            const addTypeOption = new Option('+ Thêm loại vật tư mới', '');
            addTypeOption.dataset.action = 'add-type';
            typeSelect.appendChild(addTypeOption);
            typeSelect.dataset.previousValue = '';

            const params = new URLSearchParams(window.location.search);
            const requestedProductId = params.get('ma_sp');
            if (params.get('create') === '1' && requestedProductId) {
                if (spList.some(product => product.ma_sp === requestedProductId)) {
                    openCreateModal(requestedProductId);
                } else {
                    alert('Không tìm thấy sản phẩm để tạo BOM.');
                }
            }
        }
    });
}

function renderTable() {
    const s = document.getElementById('searchInput').value.toLowerCase();
    const st = document.getElementById('statusFilter').value;
    const tb = document.querySelector('#dataTable tbody'); tb.innerHTML = '';
    
    bomList.filter(x => (x.ma_bom.toLowerCase().includes(s) || x.ten_sp.toLowerCase().includes(s)) && (st === '' || x.trang_thai === st))
        .forEach(x => {
            tb.innerHTML += `<tr><td><strong>${x.ma_bom}</strong></td><td>${x.ten_sp}</td><td>${x.version}</td><td>${x.trang_thai}</td><td>${x.ngay_tao}</td><td>${x.nguoi_lap}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${x.ma_bom}')">Chi tiết</button></td></tr>`;
        });
}

function openCreateModal(preselectedProductId = '') {
    document.getElementById('fm_ma_bom').value = '';
    const productSelect = document.getElementById('fm_sp');
    productSelect.disabled = false;
    productSelect.value = preselectedProductId;
    document.getElementById('fm_version').value = '1.0';
    document.getElementById('fm_hsd').value = '';
    document.getElementById('fm_ghi_chu').value = '';
    document.getElementById('fm_materials').innerHTML = '';
    document.getElementById('formTitle').textContent = 'Tạo Định mức BOM mới';
    addMaterialRow();
    document.getElementById('formModal').classList.add('show');
}

function addMaterialRow(vt_id = '', qty = '') {
    const tbody = document.getElementById('fm_materials');
    const tr = document.createElement('tr');
    const materialCell = document.createElement('td');
    const select = document.createElement('select');
    select.className = 'form-input mat-sel';
    select.addEventListener('change', () => {
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption.dataset.action === 'add-material') {
            select.value = select.dataset.previousValue || '';
            openMaterialModal(select);
            return;
        }
        select.dataset.previousValue = select.value;
        updateDvt(select);
    });
    select.appendChild(new Option('- Chọn vật tư -', ''));
    vtList.forEach(material => {
        const option = new Option(material.ma_vat_tu + ' - ' + material.ten_vat_tu, material.ma_vat_tu);
        option.dataset.dvt = material.don_vi_tinh || '';
        select.appendChild(option);
    });
    select.value = vt_id;
    select.dataset.previousValue = vt_id;
    const addMaterialOption = new Option('+ Thêm vật tư mới', '');
    addMaterialOption.dataset.action = 'add-material';
    select.appendChild(addMaterialOption);
    materialCell.appendChild(select);

    const unitCell = document.createElement('td');
    unitCell.className = 'mat-dvt';
    unitCell.textContent = '-';
    const quantityCell = document.createElement('td');
    const quantityInput = document.createElement('input');
    quantityInput.type = 'number';
    quantityInput.className = 'form-input mat-qty';
    quantityInput.min = '0.001';
    quantityInput.step = '0.001';
    quantityInput.value = qty;
    quantityCell.appendChild(quantityInput);
    const removeCell = document.createElement('td');
    removeCell.style.textAlign = 'center';
    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'btn btn-white';
    removeButton.textContent = 'X';
    removeButton.style.cssText = 'color:red; border:none; padding:5px 10px;';
    removeButton.addEventListener('click', () => tr.remove());
    removeCell.appendChild(removeButton);

    tr.append(materialCell, unitCell, quantityCell, removeCell);
    tbody.appendChild(tr);
    if (vt_id) updateDvt(select);
}

function openMaterialModal(select) {
    activeMaterialSelect = select;
    document.getElementById('materialForm').reset();
    document.getElementById('materialModal').classList.add('show');
}

function handleMaterialTypeChange(event) {
    const select = event.currentTarget;
    const selectedOption = select.options[select.selectedIndex];
    if (selectedOption.dataset.action === 'add-type') {
        select.value = select.dataset.previousValue || '';
        openMaterialTypeModal(select);
        return;
    }
    select.dataset.previousValue = select.value;
}

function openMaterialTypeModal(select) {
    activeTypeSelect = select;
    document.getElementById('materialTypeForm').reset();
    document.getElementById('materialTypeModal').classList.add('show');
}

function saveMaterialType(event) {
    event.preventDefault();
    if (!activeTypeSelect) return;

    const saveButton = document.getElementById('saveMaterialTypeButton');
    saveButton.disabled = true;
    const payload = {
        action: 'add_material_type',
        ten_loai_vt: document.getElementById('newMaterialTypeName').value.trim()
    };

    fetch('../api/bom_kehoach/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    }).then(response => response.json().then(data => {
        if (!response.ok || !data.success) throw new Error(data.message || 'Không thể thêm loại vật tư.');
        return data;
    })).then(data => {
        const type = data.material_type;
        vtTypeList.push(type);
        const option = new Option(type.ma_loai_vt + ' - ' + type.ten_loai_vt, type.ma_loai_vt);
        const addTypeOption = activeTypeSelect.querySelector('[data-action="add-type"]');
        activeTypeSelect.insertBefore(option, addTypeOption);
        activeTypeSelect.value = type.ma_loai_vt;
        activeTypeSelect.dataset.previousValue = type.ma_loai_vt;
        closeModal('materialTypeModal');
        alert(data.message);
    }).catch(error => {
        alert(error.message || 'Không thể thêm loại vật tư.');
    }).finally(() => {
        saveButton.disabled = false;
    });
}

function saveMaterial(event) {
    event.preventDefault();
    if (!activeMaterialSelect) return;

    const saveButton = document.getElementById('saveMaterialButton');
    saveButton.disabled = true;
    const payload = {
        action: 'add_material',
        ten_vat_tu: document.getElementById('newMaterialName').value.trim(),
        don_vi_tinh: document.getElementById('newMaterialUnit').value.trim(),
        quy_cach: document.getElementById('newMaterialSpec').value.trim(),
        ma_loai_vt: document.getElementById('newMaterialType').value
    };

    fetch('../api/bom_kehoach/process.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    }).then(response => response.json().then(data => {
        if (!response.ok || !data.success) throw new Error(data.message || 'Không thể thêm vật tư.');
        return data;
    })).then(data => {
        const material = data.material;
        vtList.push(material);
        const option = new Option(material.ma_vat_tu + ' - ' + material.ten_vat_tu, material.ma_vat_tu);
        option.dataset.dvt = material.don_vi_tinh || '';
        const addMaterialOption = activeMaterialSelect.querySelector('[data-action="add-material"]');
        activeMaterialSelect.insertBefore(option, addMaterialOption);
        activeMaterialSelect.value = material.ma_vat_tu;
        activeMaterialSelect.dataset.previousValue = material.ma_vat_tu;
        updateDvt(activeMaterialSelect);
        closeModal('materialModal');
        alert(data.message);
    }).catch(error => {
        alert(error.message || 'Không thể thêm vật tư.');
    }).finally(() => {
        saveButton.disabled = false;
    });
}

function updateDvt(selectEl) {
    const dvt = selectEl.options[selectEl.selectedIndex].dataset.dvt || '-';
    selectEl.parentElement.nextElementSibling.textContent = dvt;
}

function saveBOM() {
    const payload = {
        action: 'save', ma_bom: document.getElementById('fm_ma_bom').value, ma_sp: document.getElementById('fm_sp').value,
        version: document.getElementById('fm_version').value, ngay_tao: document.getElementById('fm_ngay_tao').value,
        ngay_het_hieu_luc: document.getElementById('fm_hsd').value, ghi_chu: document.getElementById('fm_ghi_chu').value, items: []
    };
    
    if(!payload.ma_sp || !payload.version || !payload.ngay_tao) return alert('Nhập đủ thông tin có dấu *');
    if(payload.ngay_het_hieu_luc && payload.ngay_het_hieu_luc < payload.ngay_tao) return alert('Ngày hết hiệu lực phải sau ngày tạo');

    let valid = true, dupCheck = new Set();
    document.querySelectorAll('#fm_materials tr').forEach(tr => {
        const vt = tr.querySelector('.mat-sel').value, qty = parseFloat(tr.querySelector('.mat-qty').value);
        if(!vt || !qty || qty <= 0) valid = false;
        if(dupCheck.has(vt)) { valid = false; alert('Trùng vật tư: ' + vt); }
        dupCheck.add(vt);
        payload.items.push({ma_vat_tu: vt, dinh_luong: qty});
    });

    if(!valid || payload.items.length === 0) return alert('Kiểm tra lại danh sách vật tư (Không để trống, không trùng lặp, SL > 0)');

    fetch('../api/bom_kehoach/process.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) })
        .then(r=>r.json()).then(d => { alert(d.message); if(d.success) { closeModal('formModal'); loadData(); } });
}

function viewDetail(ma) {
    fetch(`../api/bom_kehoach/get_data.php?action=detail&ma_bom=${ma}`).then(r=>r.json()).then(d => {
        if(d.success) {
            const i = d.info;
            document.getElementById('v_ma').textContent = i.ma_bom; document.getElementById('v_sp').textContent = i.ten_sp;
            document.getElementById('v_ver').textContent = i.version; document.getElementById('v_tt').textContent = i.trang_thai;
            document.getElementById('v_date').textContent = i.ngay_tao + ' đến ' + (i.ngay_het_hieu_luc||'Vô thời hạn');
            document.getElementById('v_ghi_chu').textContent = i.ghi_chu || '-';
            document.getElementById('v_ly_do_tu_choi').textContent = i.ly_do_tu_choi || '';
            document.getElementById('rejectionReasonField').style.display = i.ly_do_tu_choi ? '' : 'none';
            
            document.getElementById('v_items').innerHTML = d.items.map(it => `<tr><td>${it.ma_vat_tu}</td><td>${it.ten_vat_tu}</td><td>${it.don_vi_tinh}</td><td style="text-align:right">${parseFloat(it.dinh_luong)}</td></tr>`).join('');
            
            if(d.history.length > 0) {
                document.getElementById('box_history').style.display = 'block';
                document.getElementById('v_history').innerHTML = d.history.map(h => `<tr><td>${h.ma_bom}</td><td>${h.version}</td><td>${h.ngay_tao}</td><td>${h.trang_thai}</td><td style="text-align:right"><button class="btn btn-white" onclick="viewDetail('${h.ma_bom}')">Xem</button></td></tr>`).join('');
            } else { document.getElementById('box_history').style.display = 'none'; }

            let actions = `<button class="btn btn-white" onclick="closeModal('detailModal')">Đóng</button>`;
            if(['Chưa duyệt', 'Từ chối'].includes(i.trang_thai)) {
                actions += `<button class="btn btn-outlined" onclick='editBOM(${JSON.stringify(i)}, ${JSON.stringify(d.items)})'>Sửa BOM</button>`;
            } else if (i.trang_thai === 'Đã duyệt') {
                actions += `<button class="btn btn-dark-blue" onclick='cloneBOM(${JSON.stringify(i)}, ${JSON.stringify(d.items)})'>+ Tạo phiên bản mới</button>`;
            }
            document.getElementById('v_actions').innerHTML = actions;
            document.getElementById('detailModal').classList.add('show');
        }
    });
}

function editBOM(info, items) {
    closeModal('detailModal');
    document.getElementById('formTitle').textContent = 'Sửa Định mức BOM: ' + info.ma_bom;
    document.getElementById('fm_ma_bom').value = info.ma_bom;
    document.getElementById('fm_sp').value = info.ma_sp; document.getElementById('fm_sp').disabled = true;
    document.getElementById('fm_version').value = info.version;
    document.getElementById('fm_ngay_tao').value = info.ngay_tao;
    document.getElementById('fm_hsd').value = info.ngay_het_hieu_luc || '';
    document.getElementById('fm_ghi_chu').value = info.ghi_chu || '';
    
    document.getElementById('fm_materials').innerHTML = '';
    items.forEach(it => addMaterialRow(it.ma_vat_tu, parseFloat(it.dinh_luong)));
    document.getElementById('formModal').classList.add('show');
}

function cloneBOM(info, items) {
    closeModal('detailModal');
    document.getElementById('formTitle').textContent = 'Tạo Phiên bản mới từ ' + info.ma_bom;
    document.getElementById('fm_ma_bom').value = ''; // Rỗng để API tự tạo mã mới
    document.getElementById('fm_sp').value = info.ma_sp; document.getElementById('fm_sp').disabled = true;
    
    // Tự động gợi ý tăng version
    let oldVer = parseFloat(info.version);
    document.getElementById('fm_version').value = isNaN(oldVer) ? info.version + '_new' : (oldVer + 1).toFixed(1);
    
    document.getElementById('fm_ngay_tao').value = new Date().toISOString().split('T')[0];
    document.getElementById('fm_hsd').value = '';
    document.getElementById('fm_ghi_chu').value = 'Nâng cấp từ ' + info.version;
    
    document.getElementById('fm_materials').innerHTML = '';
    items.forEach(it => addMaterialRow(it.ma_vat_tu, parseFloat(it.dinh_luong)));
    document.getElementById('formModal').classList.add('show');
}

function closeModal(id) { document.getElementById(id).classList.remove('show'); }