<?php

class Wallet {
    private $walletPath;
    private $wallets;
    private $blockchain;

    private $roles = [
        "Admin" => 1000,
        "Dokter" => 700,
        "Ahli Gizi" => 600,
        "Kader Posyandu" => 300,
        "Guest" => 50
    ];

    public function __construct($blockchain, $walletPath = __DIR__ . '/../data/wallets.json') {
        $this->blockchain = $blockchain;
        $this->walletPath = $walletPath;
        $this->loadWallets();

        if (empty($this->wallets)) {
            $this->initTreasury();
        }
    }

    private function loadWallets() {
        if (file_exists($this->walletPath)) {
            $content = file_get_contents($this->walletPath);
            $this->wallets = json_decode($content, true) ?: [];
        } else {
            $this->wallets = [];
        }
    }

    private function saveWallets() {
        $data = json_encode($this->wallets, JSON_PRETTY_PRINT);
        
        $tempFile = $this->walletPath . '.tmp';
        if (file_put_contents($tempFile, $data, LOCK_EX) !== false) {
            if (rename($tempFile, $this->walletPath)) {
                return true;
            }
        }
        return file_put_contents($this->walletPath, $data, LOCK_EX) !== false;
    }

    private function initTreasury() {
        $this->wallets["TREASURY"] = [
            "address" => "TREASURY",
            "owner" => "System Treasury",
            "role" => "SYSTEM",
            "balance" => 1000000
        ];
        $this->saveWallets();
    }

    public function generateAddress($owner, $role) {
        return hash('sha256', $owner . $role . microtime() . uniqid());
    }

    public function createWallet($owner, $role) {
        // Sanitize input
        $owner = htmlspecialchars(strip_tags($owner));
        $role = htmlspecialchars(strip_tags($role));

        // Validation
        if (!isset($this->roles[$role])) {
            return ["success" => false, "message" => "Role tidak valid."];
        }

        $distributionAmount = $this->roles[$role];

        // Check Treasury balance
        if ($this->wallets["TREASURY"]["balance"] < $distributionAmount) {
            return ["success" => false, "message" => "Saldo Treasury tidak mencukupi."];
        }

        $address = $this->generateAddress($owner, $role);

        // Deduct from Treasury
        $this->wallets["TREASURY"]["balance"] -= $distributionAmount;

        // Create New Wallet
        $newWallet = [
            "address" => $address,
            "owner" => $owner,
            "role" => $role,
            "balance" => $distributionAmount
        ];

        $this->wallets[$address] = $newWallet;

        // Save wallets state
        if ($this->saveWallets()) {
            // Record to Blockchain
            $transaction = [
                "type" => "treasury_distribution",
                "from" => "TREASURY",
                "to" => $address,
                "to_owner" => $owner,
                "amount" => $distributionAmount,
                "role" => $role,
                "timestamp" => time()
            ];
            
            $this->blockchain->addBlock($transaction);
            
            return ["success" => true, "data" => $newWallet];
        }

        return ["success" => false, "message" => "Gagal menyimpan wallet."];
    }

    public function getWallets() {
        return $this->wallets;
    }

    public function getWallet($address) {
        return $this->wallets[$address] ?? null;
    }

    public function transfer($from, $to, $amount) {
        if (!isset($this->wallets[$from]) || !isset($this->wallets[$to])) {
            return false;
        }

        if ($this->wallets[$from]['balance'] < $amount) {
            return false;
        }

        $this->wallets[$from]['balance'] -= $amount;
        $this->wallets[$to]['balance'] += $amount;

        return $this->saveWallets();
    }

    public function deleteWallet($address) {
        if ($address === "TREASURY") return false; // Treasury cannot be deleted
        if (isset($this->wallets[$address])) {
            unset($this->wallets[$address]);
            return $this->saveWallets();
        }
        return false;
    }
}
