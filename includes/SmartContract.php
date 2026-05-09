<?php

class SmartContract {
    private $blockchain;
    private $walletSystem;
    private $childrenSystem;

    private $allowedRoles = ["Admin", "Dokter", "Ahli Gizi"];
    private $accessFee = 50;

    public function __construct($blockchain, $walletSystem, $childrenSystem) {
        $this->blockchain = $blockchain;
        $this->walletSystem = $walletSystem;
        $this->childrenSystem = $childrenSystem;
    }

    /**
     * Request access to sensitive toddler data.
     */
    public function requestAccess($walletAddress, $childId) {
        // 1. Sanitize Inputs
        $walletAddress = htmlspecialchars(strip_tags($walletAddress));
        $childId = htmlspecialchars(strip_tags($childId));

        // 2. Validate Wallet Existence & Role (Server-side)
        $wallet = $this->walletSystem->getWallet($walletAddress);
        if (!$wallet) {
            return ["success" => false, "message" => "Wallet tidak ditemukan."];
        }

        if (!in_array($wallet['role'], $this->allowedRoles)) {
            return ["success" => false, "message" => "Akses DITOLAK: Role '" . $wallet['role'] . "' tidak diizinkan melihat data sensitif."];
        }

        // 3. Validate Balance
        if ($wallet['balance'] < $this->accessFee) {
            return ["success" => false, "message" => "Saldo tidak mencukupi. Dibutuhkan " . $this->accessFee . " MED."];
        }

        // 4. Validate Child ID
        $child = $this->childrenSystem->getChildDetails($childId);
        if (!$child) {
            return ["success" => false, "message" => "Data Balita tidak ditemukan."];
        }

        // 5. Execute Transaction (Transfer to Treasury)
        if ($this->walletSystem->transfer($walletAddress, "TREASURY", $this->accessFee)) {
            
            // 6. Record to Blockchain
            $txData = [
                "type" => "nutrition_data_access",
                "wallet_address" => $walletAddress,
                "owner" => $wallet['owner'],
                "role" => $wallet['role'],
                "child_id" => $childId,
                "fee" => $this->accessFee,
                "timestamp" => time()
            ];
            
            $this->blockchain->addBlock($txData);

            // 7. Return Full Details
            return [
                "success" => true,
                "message" => "Akses diberikan. Saldo dipotong " . $this->accessFee . " MED.",
                "data" => $child
            ];
        }

        return ["success" => false, "message" => "Gagal memproses transaksi smart contract."];
    }

    /**
     * Validate a record and distribute reward.
     */
    public function validateRecord($walletAddress, $childId, $notes = "") {
        $walletAddress = htmlspecialchars(strip_tags($walletAddress));
        $childId = htmlspecialchars(strip_tags($childId));
        $notes = htmlspecialchars(strip_tags($notes));

        // 1. Validate Wallet & Role
        $wallet = $this->walletSystem->getWallet($walletAddress);
        if (!$wallet) return ["success" => false, "message" => "Wallet tidak ditemukan."];

        $rewards = ["Admin" => 10, "Dokter" => 20, "Ahli Gizi" => 20];
        if (!isset($rewards[$wallet['role']])) {
            return ["success" => false, "message" => "Akses DITOLAK: Role '" . $wallet['role'] . "' tidak memiliki wewenang validasi."];
        }

        // 2. Validate Child Record Status
        $child = $this->childrenSystem->getChildDetails($childId);
        if (!$child) return ["success" => false, "message" => "Data Balita tidak ditemukan."];
        if ($child['validation_status'] === "Verified") {
            return ["success" => false, "message" => "Peringatan: Data ini sudah terverifikasi sebelumnya."];
        }

        // 3. Medical Consistency Logic (Simulasi)
        // Jika status gizi Stunting tapi tinggi badan > 100cm di umur < 24 bulan, beri peringatan (contoh logika)
        if ($child['status_gizi'] === "Stunting" && $child['tinggi_badan'] > 100 && $child['umur_bulan'] < 24) {
            return ["success" => false, "message" => "Validasi Gagal: Data medis tidak konsisten (Tinggi badan terlalu besar untuk status Stunting di umur ini)."];
        }

        // 4. Check Treasury Balance for Reward
        $rewardAmount = $rewards[$wallet['role']];
        $treasury = $this->walletSystem->getWallet("TREASURY");
        if ($treasury['balance'] < $rewardAmount) {
            return ["success" => false, "message" => "Saldo Treasury tidak mencukupi untuk memberi reward."];
        }

        // 5. Process Reward (Treasury -> Validator)
        if ($this->walletSystem->transfer("TREASURY", $walletAddress, $rewardAmount)) {
            
            // 6. Update Record Status
            $this->childrenSystem->validateChild($childId, $walletAddress, $wallet['owner'], $wallet['role'], $notes);

            // 7. Record to Blockchain
            $txData = [
                "type" => "nutrition_validation_reward",
                "validator" => $wallet['owner'],
                "role" => $wallet['role'],
                "reward" => $rewardAmount,
                "child_id" => $childId,
                "notes" => $notes,
                "timestamp" => time()
            ];
            $this->blockchain->addBlock($txData);

            return [
                "success" => true,
                "message" => "Validasi Berhasil! Reward sebesar $rewardAmount MED telah dikirim ke wallet Anda.",
                "child_id" => $childId
            ];
        }

        return ["success" => false, "message" => "Gagal memproses reward validasi."];
    }
}
