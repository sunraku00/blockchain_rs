// Custom UI Logic
window.showToast = function(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast';
    const colors = {
        'success': '#10b981',
        'error': '#ef4444',
        'info': '#38bdf8'
    };
    toast.style.borderLeft = `4px solid ${colors[type] || colors.info}`;
    toast.innerText = message;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
};

window.openDeleteModal = function(type, id) {
    const modal = document.getElementById('delete-modal');
    const text = document.getElementById('delete-modal-text');
    const confirmBtn = document.getElementById('confirm-delete-btn');
    
    text.innerText = `Apakah Anda yakin ingin menghapus ${type === 'wallet' ? 'wallet' : 'data balita'} ini?`;
    modal.style.display = 'flex';
    
    confirmBtn.onclick = async () => {
        modal.style.display = 'none';
        if (type === 'wallet') await performDeleteWallet(id);
        else await performDeleteChild(id);
    };
};

window.closeDeleteModal = function() {
    document.getElementById('delete-modal').style.display = 'none';
};

// Global Functions
window.switchTab = function(tabId) {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
        if (item.innerText.toLowerCase().includes(tabId)) item.classList.add('active');
    });
    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
    const target = document.getElementById('tab-' + tabId);
    if (target) target.classList.add('active');
    
    const titles = { 'dashboard': 'Dashboard Overview', 'wallets': 'Wallet Management', 'children': 'Medical Records', 'explorer': 'Blockchain Explorer' };
    const titleEl = document.querySelector('#tab-title h2');
    if (titleEl) titleEl.innerText = titles[tabId];
};

window.copyAddress = function(addr) {
    navigator.clipboard.writeText(addr);
    showToast('Alamat disalin ke clipboard', 'success');
};

async function performDeleteWallet(address) {
    try {
        const res = await fetch('api.php?action=delete_wallet', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ address })
        });
        const result = await res.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) loadData();
    } catch (e) { showToast('Error sistem: ' + e.message, 'error'); }
}

async function performDeleteChild(childId) {
    try {
        const res = await fetch('api.php?action=delete_child', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ child_id: childId })
        });
        const result = await res.json();
        showToast(result.message, result.success ? 'success' : 'error');
        if (result.success) loadData();
    } catch (e) { showToast('Error sistem: ' + e.message, 'error'); }
}

async function loadData() {
    try {
        const [wRes, cRes, sRes] = await Promise.all([
            fetch('api.php?action=list_wallets'),
            fetch('api.php?action=list_children'),
            fetch('api.php?action=validate_chain')
        ]);
        const wallets = await wRes.json();
        const children = await cRes.json();
        const status = await sRes.json();

        updateStats(wallets.data, children.data);
        renderWallets(wallets.data);
        renderChildren(children.data);
        
        if (wallets.data && wallets.data.TREASURY) {
            const tr = document.getElementById('treasury-balance');
            if (tr) tr.textContent = wallets.data.TREASURY.balance.toLocaleString('id-ID') + ' MED';
        }
        renderBlockchain();
        updateChainStatus(status.data.is_valid);
    } catch (e) { console.error(e); }
}

function renderWallets(wallets) {
    const tbody = document.querySelector('#wallets-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    Object.entries(wallets).forEach(([addr, w]) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><code onclick="copyAddress('${addr}')" style="cursor:pointer;">${addr.substring(0,8)}...📋</code></td>
            <td><strong>${w.owner}</strong></td>
            <td><span class="badge badge-info">${w.role}</span></td>
            <td><span style="color: var(--success); font-weight: bold;">${w.balance.toLocaleString()} MED</span></td>
            <td>
                ${addr !== 'TREASURY' ? `<button type="button" class="btn btn-danger btn-sm" onclick="openDeleteModal('wallet', '${addr}')">Hapus</button>` : ''}
            </td>
        `;
        tbody.appendChild(tr);
    });

    const selects = document.querySelectorAll('.wallet-select');
    selects.forEach(s => {
        const val = s.value;
        s.innerHTML = '<option value="">Pilih Wallet...</option>';
        Object.entries(wallets).forEach(([addr, w]) => {
            if (addr === 'TREASURY') return;
            const opt = document.createElement('option');
            opt.value = addr;
            opt.textContent = `${w.owner} (${w.role})`;
            s.appendChild(opt);
        });
        s.value = val;
    });
}

function renderChildren(children) {
    const tbody = document.querySelector('#children-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    children.forEach(c => {
        const tr = document.createElement('tr');
        const badgeClass = c.status_gizi === 'Stunting' ? 'badge-danger' : 'badge-success';
        const valBadgeClass = c.validation_status === 'Verified' ? 'badge-success' : 'badge-warning';
        tr.innerHTML = `
            <td><strong>${c.child_id}</strong></td>
            <td>${c.umur_bulan} bln</td>
            <td><span class="badge ${badgeClass}">${c.status_gizi}</span></td>
            <td><span class="badge ${valBadgeClass}">${c.validation_status}</span></td>
            <td>
                <button type="button" class="btn btn-primary btn-sm" onclick="showAccessModal('${c.child_id}')">Detail</button>
                ${c.validation_status !== 'Verified' ? `<button type="button" class="btn btn-outline btn-sm" onclick="validateRecord('${c.child_id}')">Validasi</button>` : ''}
                <button type="button" class="btn btn-danger btn-sm" onclick="openDeleteModal('child', '${c.child_id}')">Hapus</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

async function renderBlockchain() {
    const res = await fetch('api.php?action=list_blocks');
    const result = await res.json();
    const container = document.getElementById('blockchain-explorer');
    if (!container || !result.success) return;
    container.innerHTML = '';
    [...result.data].reverse().forEach(b => {
        const el = document.createElement('div');
        el.className = 'block-card';
        el.innerHTML = `
            <div class="block-header"><span class="block-index">Block #${b.index}</span><span class="block-time">${new Date(b.timestamp*1000).toLocaleString()}</span></div>
            <div class="block-body"><p><strong>Type:</strong> ${b.data.type}</p><div class="block-details"><pre>${JSON.stringify(b.data, null, 2)}</pre></div></div>
        `;
        container.appendChild(el);
    });
}

function updateStats(w, c) {
    if (!w || !c) return;
    document.getElementById('stat-total-wallets').textContent = Object.keys(w).length;
    document.getElementById('stat-total-children').textContent = c.length;
    document.getElementById('stat-normal').textContent = c.filter(x => x.status_gizi === 'Normal').length;
    document.getElementById('stat-stunting').textContent = c.filter(x => x.status_gizi === 'Stunting').length;
}

function updateChainStatus(v) {
    const el = document.getElementById('chain-status-indicator');
    if (el) el.innerHTML = v ? '<span class="badge badge-success">Secure ✓</span>' : '<span class="badge badge-danger">Corrupt ✗</span>';
}

window.createWallet = async function(e) {
    e.preventDefault();
    const owner = document.getElementById('wallet-owner').value;
    const role = document.getElementById('wallet-role').value;
    const res = await fetch('api.php?action=create_wallet', { method: 'POST', body: JSON.stringify({ owner, role }) });
    const result = await res.json();
    showToast(result.message, result.success ? 'success' : 'error');
    if (result.success) { document.getElementById('wallet-form').reset(); loadData(); }
};

window.importDataset = async function() {
    const res = await fetch('api.php?action=import_children', { method: 'POST' });
    const result = await res.json();
    showToast(result.message, result.success ? 'success' : 'error');
    loadData();
};

window.showAccessModal = function(id) {
    document.getElementById('access-child-id').value = id;
    document.getElementById('data-modal').style.display = 'flex';
};

window.closeModal = function() { document.getElementById('data-modal').style.display = 'none'; };

window.requestAccess = async function(e) {
    e.preventDefault();
    const wallet_address = document.getElementById('access-wallet-address').value;
    const child_id = document.getElementById('access-child-id').value;
    const res = await fetch('api.php?action=request_access', { method: 'POST', body: JSON.stringify({ wallet_address, child_id }) });
    const result = await res.json();
    if (result.success) {
        document.getElementById('access-form').style.display = 'none';
        const resEl = document.getElementById('modal-result');
        resEl.innerHTML = `<h3>Akses Berhasil</h3><pre>${JSON.stringify(result.data, null, 2)}</pre><button onclick="closeModal()" class="btn btn-outline btn-sm">Tutup</button>`;
        resEl.style.display = 'block';
        loadData();
    } else showToast(result.message, 'error');
};

window.validateRecord = function(id) {
    document.getElementById('val-child-id').value = id;
    document.getElementById('val-modal').style.display = 'flex';
};

window.closeValModal = function() { document.getElementById('val-modal').style.display = 'none'; };

window.submitValidation = async function(e) {
    e.preventDefault();
    const wallet_address = document.getElementById('val-wallet-address').value;
    const child_id = document.getElementById('val-child-id').value;
    const notes = document.getElementById('val-notes').value;
    const res = await fetch('api.php?action=validate_record', { method: 'POST', body: JSON.stringify({ wallet_address, child_id, notes }) });
    const result = await res.json();
    showToast(result.message, result.success ? 'success' : 'error');
    if (result.success) { closeValModal(); loadData(); }
};

window.checkIntegrity = async function() {
    const res = await fetch('api.php?action=validate_chain');
    const result = await res.json();
    showToast(result.message + (result.data.is_valid ? " (VALID)" : " (CORRUPT)"), result.data.is_valid ? 'success' : 'error');
    updateChainStatus(result.data.is_valid);
};

window.sendMed = async function(e) {
    e.preventDefault();
    const from_address = document.getElementById('transfer-from').value;
    const to_address = document.getElementById('transfer-to').value;
    const amount = document.getElementById('transfer-amount').value;
    const res = await fetch('api.php?action=transfer_med', { method: 'POST', body: JSON.stringify({ from_address, to_address, amount }) });
    const result = await res.json();
    showToast(result.message, result.success ? 'success' : 'error');
    if (result.success) { document.getElementById('transfer-form').reset(); loadData(); }
};

document.addEventListener('DOMContentLoaded', loadData);
if (document.getElementById('wallet-form')) document.getElementById('wallet-form').onsubmit = createWallet;
if (document.getElementById('access-form')) document.getElementById('access-form').onsubmit = requestAccess;
if (document.getElementById('transfer-form')) document.getElementById('transfer-form').onsubmit = sendMed;
