<?php

class Children {
    private $childPath;
    private $children;

    public function __construct($childPath = __DIR__ . '/../data/children.json') {
        $this->childPath = $childPath;
        $this->loadChildren();
    }

    private function loadChildren() {
        if (file_exists($this->childPath)) {
            $content = file_get_contents($this->childPath);
            $this->children = json_decode($content, true) ?: [];
        } else {
            $this->children = [];
        }
    }

    private function saveChildren() {
        $data = json_encode($this->children, JSON_PRETTY_PRINT);
        $tempFile = $this->childPath . '.tmp';
        if (file_put_contents($tempFile, $data, LOCK_EX) !== false) {
            if (rename($tempFile, $this->childPath)) {
                return true;
            }
        }
        return file_put_contents($this->childPath, $data, LOCK_EX) !== false;
    }

    /**
     * Import data from CSV.
     * @param string $csvPath
     * @param int $limit
     */
    public function importChildren($csvPath, $limit = 10) {
        if (!file_exists($csvPath)) {
            return ["success" => false, "message" => "File CSV tidak ditemukan."];
        }

        if (($handle = fopen($csvPath, "r")) !== FALSE) {
            // Skip header
            fgetcsv($handle, 1000, ";");

            $count = 0;
            while (($data = fgetcsv($handle, 1000, ";")) !== FALSE && $count < $limit) {
                // Column Map: id(0), nama(1), umur_bulan(2), berat_badan(3), tinggi_badan(4), status_gizi(5)
                $source_id = htmlspecialchars($data[0]);
                $nama = htmlspecialchars($data[1]);
                $umur_bulan = htmlspecialchars($data[2]);
                
                // Convert decimal comma to dot
                $berat_badan = str_replace(',', '.', $data[3]);
                $tinggi_badan = str_replace(',', '.', $data[4]);
                
                $status_gizi = htmlspecialchars($data[5]);

                // Generate unique child_id BAL-XXXXX based on highest ID
                $maxId = 0;
                foreach ($this->children as $id => $child) {
                    $num = (int)str_replace('BAL-', '', $id);
                    if ($num > $maxId) $maxId = $num;
                }
                $child_id = "BAL-" . str_pad($maxId + 1, 5, "0", STR_PAD_LEFT);

                // Check if already imported (by source_id)
                $alreadyExists = false;
                foreach ($this->children as $child) {
                    if ($child['source_id'] == $source_id) {
                        $alreadyExists = true;
                        break;
                    }
                }

                if (!$alreadyExists) {
                    $this->children[$child_id] = [
                        "child_id" => $child_id,
                        "source_id" => $source_id,
                        "nama" => $nama,
                        "umur_bulan" => $umur_bulan,
                        "berat_badan" => $berat_badan,
                        "tinggi_badan" => $tinggi_badan,
                        "status_gizi" => $status_gizi,
                        "validation_status" => "Unverified"
                    ];
                    $count++;
                }
            }
            fclose($handle);
            
            if ($count > 0) {
                $this->saveChildren();
                return ["success" => true, "message" => "$count data berhasil diimport."];
            }
            return ["success" => true, "message" => "Tidak ada data baru untuk diimport."];
        }
        return ["success" => false, "message" => "Gagal membuka file CSV."];
    }

    /**
     * List children with limited metadata for public display.
     */
    public function listChildren() {
        $publicList = [];
        foreach ($this->children as $id => $child) {
            $publicList[] = [
                "child_id" => $child['child_id'],
                "umur_bulan" => $child['umur_bulan'],
                "status_gizi" => $child['status_gizi'],
                "validation_status" => $child['validation_status']
            ];
        }
        return $publicList;
    }

    /**
     * Get full details (for internal use/smart contracts).
     */
    public function getChildDetails($child_id) {
        return $this->children[$child_id] ?? null;
    }

    public function validateChild($childId, $validatorAddress, $validatorName, $validatorRole, $notes = "") {
        if (!isset($this->children[$childId])) return false;

        $this->children[$childId]['validation_status'] = "Verified";
        $this->children[$childId]['validator'] = $validatorName;
        $this->children[$childId]['validator_address'] = $validatorAddress;
        $this->children[$childId]['validator_role'] = $validatorRole;
        $this->children[$childId]['validation_notes'] = $notes;
        $this->children[$childId]['validated_at'] = date('Y-m-d H:i:s');

        return $this->saveChildren();
    }

    public function deleteChild($childId) {
        if (isset($this->children[$childId])) {
            unset($this->children[$childId]);
            return $this->saveChildren();
        }
        return false;
    }
}
