<?php
// Arquivo: app/models/lobbyModel.php

header('Content-Type: application/json');
require_once('../config/DBConnection.php');

$response = [
    'success' => false,
    'message' => 'Erro desconhecido.',
    'cadastros' => [],
    'quartos' => [],
    'reservas' => [],
    'hospedagens' => [] 
];

try {
    $conn = Connect();
    if ($conn->connect_error) {
        throw new Exception("Falha na conexão com o DB.");
    }

    $searchTerm = $_GET['search'] ?? '';
    $statusFilter = $_GET['status'] ?? 'todas';
    $reservaStatus = $_GET['reservaStatus'] ?? 'pendente'; 
    $searchParam = !empty($searchTerm) ? "%" . $searchTerm . "%" : null;

    // 1. CONSULTA DE CADASTROS
    $sqlCadastros = "SELECT cadastro_id, full_name, cpf_cnpj, email FROM cadastro";
    if ($searchParam) {
        $sqlCadastros .= " WHERE full_name LIKE ? OR cpf_cnpj LIKE ?";
    }
    $sqlCadastros .= " ORDER BY full_name ASC";
    $stmtC = $conn->prepare($sqlCadastros);
    if ($searchParam) $stmtC->bind_param("ss", $searchParam, $searchParam);
    $stmtC->execute();
    $response['cadastros'] = $stmtC->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtC->close();

    // 2. CONSULTA DE QUARTOS (CORRIGIDA PARA OS CARDS)
    $sqlQuartos = "
        SELECT 
            q.quarto_id, q.numero, q.room_type, q.room_status, q.clean_status,
            c.full_name AS hospede_nome, 
            c.cpf_cnpj AS hospede_doc,
            h.hospedagem_id
        FROM quarto q
        LEFT JOIN hospedagem h ON q.quarto_id = h.quarto AND h.situacao = 'ativa'
        LEFT JOIN cadastro c ON h.hospedes = c.cadastro_id
    ";
    if ($searchParam) {
        $sqlQuartos .= " WHERE q.numero LIKE ? OR q.room_type LIKE ?";
    }
    $sqlQuartos .= " ORDER BY q.numero ASC";
    $stmtQ = $conn->prepare($sqlQuartos);
    if ($searchParam) $stmtQ->bind_param("ss", $searchParam, $searchParam);
    $stmtQ->execute();
    $response['quartos'] = $stmtQ->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtQ->close();

    // 3. CONSULTA DE RESERVAS (AGREGAÇÃO DE ACOMPANHANTES)
    $sqlReservas = "
        SELECT 
            r.reserva_id, r.data_checkin, r.data_checkout, r.email, r.phone, r.situacao,
            q.numero AS quarto_numero,
            (SELECT nome_completo FROM acompanhante_reserva WHERE reserva_id = r.reserva_id LIMIT 1) AS hospede_principal,
            (SELECT COUNT(*) FROM acompanhante_reserva WHERE reserva_id = r.reserva_id) AS total_hospedes
        FROM reserva r
        LEFT JOIN quarto q ON r.quarto = q.quarto_id
        WHERE 1=1
    ";
    $paramsR = []; $typesR = "";
    if ($reservaStatus !== 'todas') {
        $sqlReservas .= " AND r.situacao = ?";
        $paramsR[] = $reservaStatus; $typesR .= "s";
    }
    if ($searchParam) {
        $sqlReservas .= " AND (r.email LIKE ? OR r.phone LIKE ?)";
        $paramsR[] = $searchParam; $paramsR[] = $searchParam; $typesR .= "ss";
    }
    $sqlReservas .= " ORDER BY r.data_checkin ASC";
    $stmtR = $conn->prepare($sqlReservas);
    if (!empty($paramsR)) $stmtR->bind_param($typesR, ...$paramsR);
    $stmtR->execute();
    $response['reservas'] = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtR->close();

    // 4. CONSULTA DE HOSPEDAGENS (CORREÇÃO DO -> AQUI)
    $sqlHosp = "
        SELECT h.hospedagem_id, h.data_checkin, h.data_checkout, h.total, h.situacao,
               c.full_name, c.cpf_cnpj, q.numero
        FROM hospedagem h
        JOIN cadastro c ON h.hospedes = c.cadastro_id
        JOIN quarto q ON h.quarto = q.quarto_id
    ";
    $whereH = []; $paramsH = []; $typesH = "";
    if ($statusFilter !== 'todas') {
        $whereH[] = "h.situacao = ?";
        $paramsH[] = $statusFilter; $typesH .= "s";
    }
    if ($searchParam) {
        $whereH[] = "(c.full_name LIKE ? OR q.numero LIKE ?)";
        $paramsH[] = $searchParam; $paramsH[] = $searchParam; $typesH .= "ss";
    }
    if ($whereH) $sqlHosp .= " WHERE " . implode(" AND ", $whereH);
    $sqlHosp .= " ORDER BY h.hospedagem_id DESC";

    $stmtH = $conn->prepare($sqlHosp);
    if (!empty($paramsH)) {
        $stmtH->bind_param($typesH, ...$paramsH); // CORRIGIDO: de . para ->
    }
    $stmtH->execute();
    $response['hospedagens'] = $stmtH->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtH->close();

    $response['success'] = true;
    $response['message'] = 'Dados sincronizados.';
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
} finally {
    if (isset($conn)) $conn->close();
}
echo json_encode($response);