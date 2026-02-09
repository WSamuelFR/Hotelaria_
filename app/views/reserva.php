<?php
require_once __DIR__ . '/../config/auth.php'; //
$pageTitle = "Nova Reserva Rápida";
require_once('layout/header.php'); //
require_once('layout/sidebar.php'); //
?>

<div class="container mt-4">
    <h1 class="mb-4 text-primary"><i class="fas fa-calendar-plus me-2"></i><?php echo $pageTitle; ?></h1>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div id="message-box" class="d-none p-3 mb-3 alert" role="alert"></div>

            <form id="reservaForm" autocomplete="off">
                <fieldset class="border rounded p-3 mb-4 bg-light bg-opacity-50">
                    <legend class="w-auto px-2 fs-6 text-primary fw-bold">1. Informações da Estadia</legend>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Check-in</label>
                            <input type="date" class="form-control" name="data_checkin" id="data_checkin" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Check-out</label>
                            <input type="date" class="form-control" name="data_checkout" id="data_checkout" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Quarto Disponível</label>
                            <select class="form-select" name="quarto" id="quarto_select" required>
                                <option value="">Carregando quartos...</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="border rounded p-3 mb-4">
                    <legend class="w-auto px-2 fs-6 text-primary fw-bold">2. Hóspedes (Sem necessidade de cadastro prévio)</legend>
                    
                    <div class="row align-items-end g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">Nome Completo</label>
                            <input type="text" id="temp_nome" class="form-control" placeholder="Ex: João Silva">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CPF / CNPJ</label>
                            <input type="text" id="temp_documento" class="form-control" placeholder="000.000.000-00">
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="btnAddHospede" class="btn btn-dark w-100">
                                <i class="fas fa-plus me-2"></i>Adicionar
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover border">
                            <thead class="table-light">
                                <tr>
                                    <th>Nome</th>
                                    <th>Documento</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="listaHospedes">
                                <tr id="noHospedeMsg">
                                    <td colspan="3" class="text-center text-muted">Nenhum hóspede adicionado à reserva.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </fieldset>

                <fieldset class="border rounded p-3 mb-4 bg-light bg-opacity-50">
                    <legend class="w-auto px-2 fs-6 text-primary fw-bold">3. Contato de Emergência/Reserva</legend>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">E-mail</label>
                            <input type="email" class="form-control" name="email" id="email" required placeholder="email@exemplo.com">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telefone</label>
                            <input type="text" class="form-control" name="phone" id="phone" required placeholder="(00) 00000-0000">
                        </div>
                    </div>
                </fieldset>

                <div class="text-center mt-4">
                    <button type="submit" id="submitButton" class="btn btn-primary btn-lg px-5 shadow">
                        <i class="fas fa-calendar-check me-2"></i>Confirmar Reserva
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?> <script src="../../public/js/reserva.js?v=<?php echo time(); ?>"></script>