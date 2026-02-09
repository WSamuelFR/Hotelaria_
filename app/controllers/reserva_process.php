<?php
// Arquivo: app/controllers/reserva_process.php

require_once(__DIR__ . '/../models/reservaModel.php');
require_once(__DIR__ . '/../models/loggerModel.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => 'Método de requisição inválido.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Captura o JSON enviado pelo reserva_rapida.js
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true);

    // 1. Validação dos dados da reserva principal
    if (empty($data['quarto_id']) || empty($data['data_checkin']) || empty($data['data_checkout'])) {
        echo json_encode(['success' => false, 'message' => 'Período e quarto são obrigatórios.']);
        exit;
    }

    // 2. Validação da lista de hóspedes
    if (empty($data['hospedes']) || !is_array($data['hospedes'])) {
        echo json_encode(['success' => false, 'message' => 'Adicione pelo menos um hóspede à reserva.']);
        exit;
    }

    try {
        $model = new ReservaModel();
        
        // Chama a nova função de inserção múltipla
        $result = $model->insertReservaRapida($data);

        if (is_numeric($result)) {
            $response['success'] = true;
            $response['message'] = 'Reserva criada com sucesso!';
            $response['reserva_id'] = $result;

            // --- REGISTRO DE AUDITORIA ---
            $usuario_id = $_SESSION['user_id'] ?? 0;
            $qtd = count($data['hospedes']);
            loggerModel::registrar($usuario_id, 'NOVA_RESERVA_RAPIDA', "Reserva #$result criada para $qtd hóspede(s).");
        } else {
            $response['message'] = $result;
        }

    } catch (Exception $e) {
        $response['message'] = 'Erro interno: ' . $e->getMessage();
    }
}

echo json_encode($response);