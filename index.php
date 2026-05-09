<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>blockchain rumah sakit</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="app-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="sidebar-nav">
            <div class="logo-section">
                <div class="logo">SG 🛡️</div>
                <span style="font-size: 0.7rem; color: var(--text-secondary);">STUNTING GUARD</span>
            </div>
            <nav>
                <a href="#" class="nav-item active" onclick="switchTab('dashboard')">
                    <span class="icon">📊</span> Dashboard
                </a>
                <a href="#" class="nav-item" onclick="switchTab('wallets')">
                    <span class="icon">👛</span> Wallets
                </a>
                <a href="#" class="nav-item" onclick="switchTab('children')">
                    <span class="icon">👶</span> Data Balita
                </a>
                <a href="#" class="nav-item" onclick="switchTab('explorer')">
                    <span class="icon">⛓️</span> Explorer
                </a>
            </nav>
            <div class="sidebar-footer">
                <div id="chain-status-indicator">
                    <span class="badge badge-info">Verifying...</span>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header>
                <div id="tab-title"><h2>Dashboard Overview</h2></div>
                <div class="header-actions">
                    <button class="btn btn-outline btn-sm" id="import-btn" onclick="importDataset()">Import Dataset</button>
                    <button class="btn btn-outline btn-sm" onclick="checkIntegrity()">Verify Chain</button>
                </div>
            </header>

            <div class="scroll-content">
                <!-- Tab: Dashboard -->
                <div id="tab-dashboard" class="tab-pane active">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-value" id="stat-total-wallets">0</span>
                            <span class="stat-label">Wallets</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-value" id="stat-total-children">0</span>
                            <span class="stat-label">Total Data</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-value" id="stat-normal" style="color: var(--success);">0</span>
                            <span class="stat-label">Normal</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-value" id="stat-stunting" style="color: var(--danger);">0</span>
                            <span class="stat-label">Stunting</span>
                        </div>
                    </div>

                    <div class="dashboard-grid">
                        <div class="card">
                            <h3>Quick Actions</h3>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                                <button class="btn btn-primary" onclick="switchTab('wallets')">+ Create Wallet</button>
                                <button class="btn btn-outline" onclick="switchTab('children')">🔍 Access Data</button>
                            </div>
                        </div>
                        <div class="card">
                            <h3>System Status</h3>
                            <div style="margin-top: 1rem; font-size: 0.9rem; color: var(--text-secondary);">
                                <p>● Treasury: <strong id="treasury-balance" style="color: var(--success);">0 MED</strong></p>
                                <p>● Last Block: <strong id="last-block-index">#0</strong></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab: Wallets -->
                <div id="tab-wallets" class="tab-pane">
                    <div class="dashboard-grid">
                        <div class="card">
                            <h3>Register New Wallet</h3>
                            <form id="wallet-form">
                                <div class="form-group">
                                    <label>Owner Name</label>
                                    <input type="text" id="wallet-owner" required>
                                </div>
                                <div class="form-group">
                                    <label>Role</label>
                                    <select id="wallet-role" required>
                                        <option value="Dokter">Dokter</option>
                                        <option value="Ahli Gizi">Ahli Gizi</option>
                                        <option value="Kader Posyandu">Kader Posyandu</option>
                                        <option value="Admin">Admin</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width: 100%;">Create Wallet</button>
                            </form>
                        </div>
                        <div class="card">
                            <h3>Transfer MED</h3>
                            <form id="transfer-form">
                                <div class="form-group">
                                    <label>From Wallet</label>
                                    <select id="transfer-from" class="wallet-select" required>
                                        <option value="">Pilih Pengirim...</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>To Address (Full)</label>
                                    <input type="text" id="transfer-to" placeholder="Paste destination address..." required>
                                </div>
                                <div class="form-group">
                                    <label>Amount (MED)</label>
                                    <input type="number" id="transfer-amount" min="1" step="0.01" required>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width: 100%; background: var(--warning);">Send MED</button>
                            </form>
                        </div>
                    </div>
                    <div class="card" style="margin-top: 1.5rem;">
                        <h3>Wallet Directory</h3>
                        <div class="table-container">
                            <table id="wallets-table">
                                <thead>
                                    <tr>
                                        <th>Address</th>
                                        <th>Owner</th>
                                        <th>Role</th>
                                        <th>Balance</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tab: Children -->
                <div id="tab-children" class="tab-pane">
                    <section class="card">
                        <h3>Medical Records</h3>
                        <div class="table-container">
                            <table id="children-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Age</th>
                                        <th>Status</th>
                                        <th>Validation</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- Tab: Explorer -->
                <div id="tab-explorer" class="tab-pane">
                    <section class="card">
                        <h3>Blockchain Ledger</h3>
                        <div id="blockchain-explorer" class="explorer-grid">
                            <!-- Blocks will be populated here -->
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Data Modal -->
    <div id="data-modal">
        <div class="modal-content">
            <h2 id="modal-title">Akses Data Sensitif Balita</h2>
            <div id="modal-result" style="display: none;"></div>
            <form id="access-form">
                <input type="hidden" id="access-child-id">
                <div class="form-group">
                    <label>Pilih Wallet Anda (Role Medis)</label>
                    <select id="access-wallet-address" class="wallet-select" required>
                        <option value="">Memuat wallet...</option>
                    </select>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Melanjutkan berarti Anda setuju untuk membayar <strong>50 MED</strong> untuk melihat detail data ini.
                </p>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Pay 50 MED & Access Data</button>
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Validation Modal -->
    <div id="val-modal" class="modal-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.9); display: none; justify-content: center; align-items: center; z-index: 1000;">
        <div class="modal-content" style="background: var(--bg-color); border: 1px solid var(--border); padding: 2.5rem; border-radius: 1.5rem; max-width: 500px; width: 90%;">
            <h2>Validasi Data Gizi</h2>
            <form id="val-form">
                <input type="hidden" id="val-child-id">
                <div class="form-group">
                    <label>Wallet Verifikator</label>
                    <select id="val-wallet-address" class="wallet-select" required>
                        <option value="">Pilih Wallet...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Catatan/Diagnosis Medis</label>
                    <textarea id="val-notes" style="width: 100%; background: rgba(15, 23, 42, 0.5); border: 1px solid var(--border); padding: 0.75rem 1rem; border-radius: 0.5rem; color: white; min-height: 100px; font-family: inherit; resize: none;" placeholder="Berikan catatan singkat hasil pemeriksaan..."></textarea>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Dengan memverifikasi, Anda menyatakan data ini akurat dan Anda akan menerima **Reward MED** ke wallet Anda.
                </p>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; background: var(--success);">Konfirmasi & Klaim Reward</button>
                    <button type="button" class="btn btn-outline" onclick="closeValModal()">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.95); justify-content: center; align-items: center; z-index: 2000;">
        <div class="modal-content" style="text-align: center; max-width: 400px;">
            <div style="font-size: 3rem; margin-bottom: 1rem;">⚠️</div>
            <h2>Konfirmasi Hapus</h2>
            <p id="delete-modal-text" style="color: var(--text-secondary); margin: 1rem 0 2rem;">Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div style="display: flex; gap: 1rem;">
                <button id="confirm-delete-btn" class="btn btn-danger" style="flex: 1;">Ya, Hapus</button>
                <button onclick="closeDeleteModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
            </div>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toast-container" style="position: fixed; bottom: 2rem; right: 2rem; display: flex; flex-direction: column; gap: 0.5rem; z-index: 3000;"></div>

    <script src="assets/script.js"></script>
</body>
</html>
