<?php
// Arquivo: app/Views/lobby.php
require_once __DIR__ . '/../config/auth.php';

$pageTitle = "Painel de Controle (Lobby)";
require_once('layout/header.php');
require_once('layout/sidebar.php');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root {
            --hotel-primary: #0d6efd;
            --hotel-success: #198754;
            --hotel-danger: #dc3545;
            --hotel-warning: #ffc107;
            --hotel-bg: #f8f9fa;
        }

        body {
            background-color: var(--hotel-bg);
        }

        /* Estilização das Nav Pills (Abas) */
        .nav-pills .nav-link {
            color: #555;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            margin-right: 5px;
        }

        .nav-pills .nav-link.active {
            background-color: white !important;
            color: var(--hotel-primary) !important;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.15);
            border-color: rgba(13, 110, 253, 0.2);
        }

        .nav-pills .nav-link:hover:not(.active) {
            background-color: rgba(0, 0, 0, 0.05);
        }

        /* Cards dos Quartos - Design Moderno */
        .card-quarto {
            border: none;
            border-radius: 16px;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s ease;
            overflow: hidden;
        }

        .card-quarto:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12) !important;
        }

        /* Indicadores Laterais de Status */
        .status-livre {
            border-top: 5px solid var(--hotel-success) !important;
        }

        .status-ocupado {
            border-top: 5px solid var(--hotel-primary) !important;
        }

        .status-sujo {
            border-top: 5px solid var(--hotel-danger) !important;
        }

        .status-limpeza {
            border-top: 5px solid var(--hotel-warning) !important;
        }

        /* Badges Interativas */
        .filter-quarto {
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: opacity 0.2s;
        }

        .filter-quarto:hover {
            opacity: 0.8;
        }

        /* Tabelas Refinadas */
        .table-responsive {
            border-radius: 16px;
            overflow: hidden;
            border: none !important;
        }

        .table thead th {
            background-color: #f1f4f9;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            font-weight: 700;
            color: #666;
            border: none;
        }

        .table tbody td {
            padding: 1rem 0.75rem;
            border-bottom: 1px solid #f1f1f1;
        }

        /* Efeito de Vidro (Glassmorphism) leve para o Header do Card */
        .card-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.05) !important;
            padding: 1rem !important;
        }
    </style>
</head>

<body>
    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="text-primary fw-bold"><i class="fas fa-desktop me-2"></i>Início Hotelaria</h1>
            <div id="relogio" class="h5 text-muted"></div>
        </div>

        <ul class="nav nav-pills mb-4 shadow-sm p-2 bg-white rounded" id="lobbyTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="quartos-tab" data-bs-toggle="pill" data-bs-target="#quartos" type="button" role="tab"><i class="fas fa-bed me-2"></i>Quartos</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="hospedagens-tab" data-bs-toggle="pill" data-bs-target="#hospedagens" type="button" role="tab"><i class="fas fa-concierge-bell me-2"></i>Hospedagens</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="reservas-tab" data-bs-toggle="pill" data-bs-target="#reservas" type="button" role="tab"><i class="fas fa-calendar-alt me-2"></i>Reservas</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="cadastros-tab" data-bs-toggle="pill" data-bs-target="#cadastros" type="button" role="tab"><i class="fas fa-users me-2"></i>Cadastros</button>
            </li>
        </ul>

        <div class="tab-content" id="lobbyTabsContent">

            <div class="tab-pane fade show active" id="quartos" role="tabpanel">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="searchQuarto" class="form-control border-start-0" placeholder="Buscar por número ou status...">
                        </div>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="badge bg-success me-1 cursor-pointer filter-quarto" data-filter="livre">Livre</span>
                        <span class="badge bg-primary me-1 cursor-pointer filter-quarto" data-filter="ocupado">Ocupado</span>
                        <span class="badge bg-danger me-1 cursor-pointer filter-quarto" data-filter="sujo">Sujo</span>
                        <span class="badge bg-warning text-dark cursor-pointer filter-quarto" data-filter="todos">Ver Todos</span>
                    </div>
                </div>
                <div id="quartosContainer" class="row g-4">
                    <div class="text-center p-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2">Sincronizando quartos...</p>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="hospedagens" role="tabpanel">
                <div class="table-responsive bg-white shadow-sm rounded p-3">
                    <table class="table table-hover align-middle" id="tableHospedagens">
                        <thead class="table-light">
                            <tr>
                                <th>Hóspede</th>
                                <th>Quarto</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Total</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="hospedagemTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="reservas" role="tabpanel">
                <div class="table-responsive bg-white shadow-sm rounded p-3">
                    <table class="table table-hover align-middle" id="tableReservas">
                        <thead class="table-light">
                            <tr>
                                <th>Hóspede(s)</th>
                                <th>Quarto</th>
                                <th>Entrada</th>
                                <th>Saída</th>
                                <th>Contato</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="reservaTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="cadastros" role="tabpanel">
                <div class="table-responsive bg-white shadow-sm rounded p-3">
                    <table class="table table-hover align-middle" id="tableCadastros">
                        <thead class="table-light">
                            <tr>
                                <th>Nome/Razão Social</th>
                                <th>Documento</th>
                                <th>Contato</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="cadastroTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
        .cursor-pointer {
            cursor: pointer;
        }

        /* Estilos específicos para os Cards dos Quartos */
        .card-quarto {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 12px;
        }

        .card-quarto:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .status-livre {
            border-left: 8px solid #198754 !important;
        }

        .status-ocupado {
            border-left: 8px solid #0d6efd !important;
        }

        .status-sujo {
            border-left: 8px solid #dc3545 !important;
        }

        .status-limpeza {
            border-left: 8px solid #ffc107 !important;
        }
    </style>

    <?php require_once('layout/footer.php'); ?>
    <script src="../../public/js/lobby.js?v=<?php echo time(); ?>"></script>
</body>

</html>