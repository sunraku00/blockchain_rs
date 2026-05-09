<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'includes/Blockchain.php';
require_once 'includes/Wallet.php';
require_once 'includes/Children.php';
require_once 'includes/SmartContract.php';

$blockchain = new Blockchain();
$walletSystem = new Wallet($blockchain);
$childrenSystem = new Children();
$smartContract = new SmartContract($blockchain, $walletSystem, $childrenSystem);

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function response($success, $message, $data = null) {
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ], JSON_PRETTY_PRINT);
    exit;
}

// Routing
switch ($action) {
    case 'validate_chain':
        if ($method !== 'GET') response(false, "Method must be GET");
        response(true, "Integritas Blockchain", ["is_valid" => $blockchain->validateChain()]);
        break;

    case 'list_wallets':
        if ($method !== 'GET') response(false, "Method must be GET");
        response(true, "Daftar Wallet", $walletSystem->getWallets());
        break;

    case 'list_children':
        if ($method !== 'GET') response(false, "Method must be GET");
        response(true, "Daftar Balita (Public Metadata)", $childrenSystem->listChildren());
        break;

    case 'create_wallet':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['owner']) || !isset($input['role'])) {
            response(false, "Parameter 'owner' dan 'role' wajib diisi.");
        }
        $result = $walletSystem->createWallet($input['owner'], $input['role']);
        response($result['success'], $result['message'] ?? "Wallet berhasil dibuat", $result['data'] ?? null);
        break;

    case 'import_children':
        if ($method !== 'POST') response(false, "Method must be POST");
        $result = $childrenSystem->importChildren('dataset_status_gizi_balita.csv', 50);
        response($result['success'], $result['message']);
        break;

    case 'request_access':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['wallet_address']) || !isset($input['child_id'])) {
            response(false, "Parameter 'wallet_address' dan 'child_id' wajib diisi.");
        }
        $result = $smartContract->requestAccess($input['wallet_address'], $input['child_id']);
        response($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'validate_record':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['wallet_address']) || !isset($input['child_id'])) {
            response(false, "Parameter 'wallet_address' dan 'child_id' wajib diisi.");
        }
        $notes = $input['notes'] ?? '';
        $result = $smartContract->validateRecord($input['wallet_address'], $input['child_id'], $notes);
        response($result['success'], $result['message'], $result['data'] ?? null);
        break;

    case 'transfer_med':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        
        $from = $input['from_address'] ?? '';
        $to = $input['to_address'] ?? '';
        $amount = (float)($input['amount'] ?? 0);

        if (!$from || !$to || $amount <= 0) {
            response(false, "Parameter pengirim, penerima, dan jumlah (positif) wajib diisi.");
        }

        if ($walletSystem->transfer($from, $to, $amount)) {
            $blockchain->addBlock([
                "type" => "p2p_transfer",
                "from" => $from,
                "to" => $to,
                "amount" => $amount,
                "timestamp" => time()
            ]);
            response(true, "Transfer berhasil dikirim.");
        }
        response(false, "Transfer gagal. Cek saldo atau address tujuan.");
        break;

    case 'list_blocks':
        if ($method !== 'GET') response(false, "Method must be GET");
        response(true, "Ledger Blockchain", $blockchain->getChain());
        break;

    case 'delete_wallet':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        $address = $input['address'] ?? '';
        if ($walletSystem->deleteWallet($address)) {
            response(true, "Wallet berhasil dihapus.");
        }
        response(false, "Gagal menghapus wallet. Address tidak ditemukan atau sistem proteksi aktif.", ["received_address" => $address]);
        break;

    case 'delete_child':
        if ($method !== 'POST') response(false, "Method must be POST");
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['child_id'] ?? '';
        if ($childrenSystem->deleteChild($id)) {
            response(true, "Data balita berhasil dihapus.");
        }
        response(false, "Gagal menghapus data.");
        break;

    default:
        response(false, "Action '" . htmlspecialchars($action) . "' tidak ditemukan.");
        break;
}
