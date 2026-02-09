<?php
// Arquivo: app/controllers/quarto_process.php

require_once(__DIR__ . '/../models/quartoModel.php'); //

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => 'Método de requisição inválido.'
];

$action = $_GET['action'] ?? ''; //

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true);

    $model = new QuartoModel(); //

    // --- AÇÃO 1: LIMPEZA (Ajustada para os Cards) ---
    if ($action === 'limpar_quarto') {
        $id = $data['id'] ?? $data['quarto_id'] ?? null; //

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID do quarto não informado.']);
            exit;
        }

        try {
            $sucesso = $model->marcarComoLimpo($id); //
            if ($sucesso) {
                echo json_encode(['success' => true, 'message' => 'Quarto liberado e marcado como limpo!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status de limpeza.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
        }
        exit; // IMPORTANTE: Finaliza aqui para não tentar cadastrar um quarto abaixo
    }

    // --- AÇÃO 2: CADASTRO DE NOVO QUARTO ---
    $numero = $data['numero'] ?? null; //
    $room_type = $data['room_type'] ?? ''; //
    $bed_quantity = $data['bed_quantity'] ?? ''; //

    if (empty($numero) || empty($room_type) || empty($bed_quantity)) {
        echo json_encode(['success' => false, 'message' => 'O Número, Tipo e Capacidade do quarto são obrigatórios.']);
        exit;
    }

    try {
        $data['numero'] = (int)$numero; //
        $result = $model->insertQuarto($data); //

        if (is_numeric($result)) {
            echo json_encode([
                'success' => true, 
                'message' => 'Quarto ID ' . $result . ' cadastrado com sucesso!',
                'quarto_id' => $result
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $result]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erro interno ao processar: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode($response);