<?php
// Arquivo: app/models/reservaModel.php

require_once('../config/DBConnection.php');

class ReservaModel {
    private $conn;

    public function __construct() {
        $this->conn = Connect();
        if ($this->conn->connect_error) {
            throw new Exception("Falha na conexão com o banco de dados: " . $this->conn->connect_error);
        }
    }

    /**
     * Busca apenas quartos LIVRES para o Select da Reserva Rápida.
     */
    public function getQuartosDisponiveis(): array {
        // Filtra apenas quartos com status 'livre' para evitar sobreposição
        $sql = "SELECT quarto_id, numero, room_type FROM quarto WHERE room_status = 'livre' ORDER BY numero ASC";
        
        $result = $this->conn->query($sql);
        $quartos = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $quartos[] = $row;
            }
        }
        return $quartos;
    }

    /**
     * Insere uma reserva e seus múltiplos acompanhantes (hóspedes).
     */
    public function insertReservaRapida(array $data): int|string {
        $this->conn->begin_transaction();
        
        try {
            // 1. Inserir a Reserva Principal
            // Nota: Como a reserva é 'livre', os campos de cadastro podem ser nulos ou conter o contato principal
            $sqlReserva = "INSERT INTO reserva (quarto, data_checkin, data_checkout, email, phone, situacao) 
                           VALUES (?, ?, ?, ?, ?, 'pendente')";
            
            $stmtReserva = $this->conn->prepare($sqlReserva);
            $stmtReserva->bind_param("issss",
                $data['quarto_id'],
                $data['data_checkin'],
                $data['data_checkout'],
                $data['contato_email'],
                $data['contato_phone']
            );

            if (!$stmtReserva->execute()) {
                throw new Exception("Erro ao criar reserva: " . $stmtReserva->error);
            }
            $reservaId = $this->conn->insert_id;
            $stmtReserva->close();

            // 2. Inserir os Acompanhantes/Hóspedes na nova tabela
            if (!empty($data['hospedes']) && is_array($data['hospedes'])) {
                $sqlHospede = "INSERT INTO acompanhante_reserva (reserva_id, nome_completo, cpf_cnpj) VALUES (?, ?, ?)";
                $stmtHospede = $this->conn->prepare($sqlHospede);

                foreach ($data['hospedes'] as $hospede) {
                    $stmtHospede->bind_param("iss", 
                        $reservaId, 
                        $hospede['nome_completo'], 
                        $hospede['cpf_cnpj']
                    );
                    
                    if (!$stmtHospede->execute()) {
                        throw new Exception("Erro ao inserir hóspede: " . $stmtHospede->error);
                    }
                }
                $stmtHospede->close();
            }

            // 3. Opcional: Atualizar status do quarto para 'ocupado' (ou manter livre até o check-in)
            // Dependendo da sua regra de negócio, você pode mudar o status aqui ou no check-in.

            $this->conn->commit();
            return $reservaId;

        } catch (Exception $e) {
            $this->conn->rollback();
            return "Erro no banco: " . $e->getMessage();
        }
    }

    // Mantém as outras funções de cancelamento e busca por ID...
}