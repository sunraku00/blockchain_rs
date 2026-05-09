<?php

class Blockchain {
    private $filePath;
    private $chain;

    public function __construct($filePath = __DIR__ . '/../data/chain.json') {
        $this->filePath = $filePath;
        $this->loadChain();

        if (empty($this->chain)) {
            $this->createGenesisBlock();
        }
    }

    /**
     * Load the blockchain from the JSON file securely.
     */
    private function loadChain() {
        if (file_exists($this->filePath)) {
            $content = file_get_contents($this->filePath);
            $this->chain = json_decode($content, true) ?: [];
        } else {
            $this->chain = [];
        }
    }

    /**
     * Save the blockchain to the JSON file using atomic write and LOCK_EX.
     */
    private function saveChain() {
        $data = json_encode($this->chain, JSON_PRETTY_PRINT);
        
        // Use a temporary file for atomic write
        $tempFile = $this->filePath . '.tmp';
        
        if (file_put_contents($tempFile, $data, LOCK_EX) !== false) {
            if (rename($tempFile, $this->filePath)) {
                return true;
            }
        }
        
        // Fallback if rename fails
        return file_put_contents($this->filePath, $data, LOCK_EX) !== false;
    }

    /**
     * Calculate SHA256 hash for a block.
     */
    public function calculateHash($block) {
        $record = $block['index'] . $block['timestamp'] . json_encode($block['data']) . $block['previous_hash'];
        return hash('sha256', $record);
    }

    /**
     * Create the initial Genesis Block.
     */
    private function createGenesisBlock() {
        $genesisData = [
            "type" => "genesis",
            "wallet" => "TREASURY",
            "initial_supply" => 1000000,
            "currency" => "MED",
            "system" => "Blockchain Data Gizi Balita",
            "description" => "Genesis block untuk simulasi pengelolaan akses dan validasi data gizi balita/stunting"
        ];

        $genesisBlock = [
            "index" => 0,
            "timestamp" => time(),
            "data" => $genesisData,
            "previous_hash" => "0",
            "hash" => ""
        ];

        $genesisBlock['hash'] = $this->calculateHash($genesisBlock);
        
        $this->chain = [$genesisBlock];
        $this->saveChain();
    }

    /**
     * Add a new block to the chain.
     */
    public function addBlock($data) {
        $previousBlock = end($this->chain);
        
        $newBlock = [
            "index" => $previousBlock['index'] + 1,
            "timestamp" => time(),
            "data" => $data,
            "previous_hash" => $previousBlock['hash'],
            "hash" => ""
        ];

        $newBlock['hash'] = $this->calculateHash($newBlock);
        
        $this->chain[] = $newBlock;
        return $this->saveChain();
    }

    /**
     * Validate the entire blockchain integrity.
     */
    public function validateChain() {
        for ($i = 1; $i < count($this->chain); $i++) {
            $currentBlock = $this->chain[$i];
            $previousBlock = $this->chain[$i - 1];

            // Verify current block hash
            if ($currentBlock['hash'] !== $this->calculateHash($currentBlock)) {
                return false;
            }

            // Verify link to previous block
            if ($currentBlock['previous_hash'] !== $previousBlock['hash']) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get the full chain.
     */
    public function getChain() {
        return $this->chain;
    }

    /**
     * Get the latest block.
     */
    public function getLatestBlock() {
        return end($this->chain);
    }
}
