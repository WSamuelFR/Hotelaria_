document.addEventListener('DOMContentLoaded', () => {
    // Referências das tabelas e containers (IDs sincronizados com o novo lobby.php)
    const quartosContainer = document.getElementById('quartosContainer');
    const hospTableBody = document.getElementById('hospedagemTableBody');
    const reservaTableBody = document.getElementById('reservaTableBody');
    const cadastroTableBody = document.getElementById('cadastroTableBody');
    
    // Referência da barra de busca
    const searchInput = document.getElementById('searchQuarto');

    // Filtros globais
    let currentHospFilter = 'ativa';
    let currentQuartoFilter = 'todos';
    let currentReservaFilter = 'pendente';

    /**
     * Função principal de busca e renderização
     */
    const fetchDataAndRender = async () => {
        const activeTab = document.querySelector('.nav-link.active')?.id;
        let searchTerm = searchInput?.value || '';

        // Feedback visual de carregamento nos destinos corretos
        if (quartosContainer) quartosContainer.innerHTML = `<div class="text-center w-100 p-5"><div class="spinner-border text-primary"></div></div>`;
        
        const tables = [cadastroTableBody, reservaTableBody, hospTableBody];
        tables.forEach(el => {
            if (el) el.innerHTML = `<tr><td colspan="10" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>`;
        });

        try {
            // Chamada ao Model com os filtros atuais
            const url = `../../app/models/lobbyModel.php?search=${encodeURIComponent(searchTerm)}&status=${currentHospFilter}&reservaStatus=${currentReservaFilter}`;
            const response = await fetch(url);
            const data = await response.json();

            if (data.success) {
                renderCadastros(data.cadastros);
                renderQuartosCards(data.quartos);
                renderReservas(data.reservas);
                renderHospedagens(data.hospedagens);
            }
        } catch (error) { 
            console.error('Erro ao carregar lobby:', error); 
        }
    };

    // --- RENDERIZAÇÃO DE CADASTROS ---
    const renderCadastros = (cadastros) => {
        if (!cadastroTableBody) return;
        cadastroTableBody.innerHTML = cadastros.length ? '' : '<tr><td colspan="4" class="text-center">Nenhum cadastro encontrado.</td></tr>';
        cadastros.forEach(c => {
            cadastroTableBody.innerHTML += `
            <tr>
                <td>${c.full_name || c.nome_cliente}</td>
                <td>${c.cpf_cnpj}</td>
                <td>${c.email || '---'}</td>
                <td class="text-center">
                    <a href="up_cadastro.php?id=${c.cadastro_id}" class="btn btn-sm btn-primary" title="Editar"><i class="fas fa-user-edit"></i></a>
                    <button onclick="gerarPDFCliente(${c.cadastro_id})" class="btn btn-sm btn-danger ms-1" title="Gerar Ficha PDF"><i class="fas fa-file-pdf"></i></button>
                </td>
            </tr>`;
        });
    };

    // --- RENDERIZAÇÃO DE QUARTOS (CARDS) ---
    const renderQuartosCards = (quartos) => {
        if (!quartosContainer) return;
        quartosContainer.innerHTML = '';

        const filtrados = quartos.filter(q => {
            if (currentQuartoFilter === 'todos') return true;
            if (currentQuartoFilter === 'livre') return q.room_status === 'livre' && q.clean_status === 'limpo';
            if (currentQuartoFilter === 'ocupado') return q.room_status === 'ocupado';
            if (currentQuartoFilter === 'sujo') return q.clean_status === 'sujo';
            return true;
        });

        if (filtrados.length === 0) {
            quartosContainer.innerHTML = '<div class="col-12 text-center text-muted p-4">Nenhum quarto encontrado nesta categoria.</div>';
            return;
        }

        filtrados.forEach(q => {
            const statusClass = `status-${q.room_status === 'livre' && q.clean_status === 'sujo' ? 'sujo' : q.room_status}`;
            const bgClass = q.room_status === 'ocupado' ? 'bg-primary text-white' : 'bg-white';
            
            const card = document.createElement('div');
            card.className = `col-12 col-sm-6 col-md-4 col-lg-3`;
            card.innerHTML = `
                <div class="card card-quarto h-100 shadow-sm ${statusClass} ${bgClass}">
                    <div class="card-header d-flex justify-content-between align-items-center border-0 bg-transparent">
                        <h5 class="mb-0 fw-bold">Quarto ${q.numero}</h5>
                        <a href="up_quarto.php?id=${q.quarto_id}" class="btn btn-sm ${q.room_status === 'ocupado' ? 'btn-outline-light' : 'btn-light'} shadow-sm"><i class="fas fa-cog"></i></a>
                    </div>
                    <div class="card-body py-2">
                        <p class="small mb-1"><i class="fas fa-info-circle me-1"></i> ${q.room_type.toUpperCase()}</p>
                        <hr class="my-2 opacity-25">
                        <div style="min-height: 50px;">
                            ${q.hospede_nome ? `<p class="mb-0 fw-bold">${q.hospede_nome}</p><p class="small mb-0 opacity-75">${q.hospede_doc}</p>` : `<p class="text-muted italic">Disponível</p>`}
                        </div>
                        <div class="mt-2">
                            <span class="badge ${q.clean_status === 'limpo' ? 'bg-success' : 'bg-danger'}">
                                <i class="fas ${q.clean_status === 'limpo' ? 'fa-check' : 'fa-broom'} me-1"></i> ${q.clean_status.toUpperCase()}
                            </span>
                        </div>
                    </div>
                    <div class="card-footer border-0 bg-transparent d-flex gap-2">
                        <button class="btn btn-sm ${q.room_status === 'ocupado' ? 'btn-light text-primary' : 'btn-outline-dark'} flex-fill" 
                                onclick="realizarLimpeza(${q.quarto_id})" ${q.clean_status === 'limpo' ? 'disabled' : ''}>
                            <i class="fas fa-magic"></i> Limpeza
                        </button>
                        ${q.hospedagem_id ? `<a href="hospedagem_detalhes.php?id=${q.hospedagem_id}" class="btn btn-sm btn-dark flex-fill"><i class="fas fa-eye"></i> Ver</a>` : ''}
                    </div>
                </div>`;
            quartosContainer.appendChild(card);
        });
    };

    // --- RENDERIZAÇÃO DE RESERVAS ---
    const renderReservas = (reservas) => {
        if (!reservaTableBody) return;
        reservaTableBody.innerHTML = reservas.length ? '' : '<tr><td colspan="6" class="text-center">Nenhuma reserva encontrada.</td></tr>';
        reservas.forEach(r => {
            const acompCount = r.total_hospedes > 1 ? ` <span class="badge bg-secondary">+${r.total_hospedes - 1}</span>` : '';
            let badgeClass = r.situacao === 'cancelado' ? 'bg-danger' : (r.situacao === 'concluida' ? 'bg-success' : 'bg-primary');
            
            reservaTableBody.innerHTML += `
            <tr>
                <td><strong>${r.hospede_principal || 'N/A'}</strong>${acompCount}</td>
                <td><span class="badge bg-dark">Quarto ${r.quarto_numero || 'N/A'}</span></td>
                <td>${formatarData(r.data_checkin)}</td>
                <td>${formatarData(r.data_checkout)}</td>
                <td><span class="badge ${badgeClass}">${r.situacao.toUpperCase()}</span></td>
                <td class="text-center">
                    ${r.situacao === 'pendente' ? `
                        <a href="hospedagem.php?reserva_id=${r.reserva_id}" class="btn btn-sm btn-success" title="Check-in"><i class="fas fa-sign-in-alt"></i></a>
                        <button onclick="cancelarReserva(${r.reserva_id})" class="btn btn-sm btn-danger ms-1" title="Cancelar"><i class="fas fa-ban"></i></button>
                    ` : '<span class="text-muted">---</span>'}
                </td>
            </tr>`;
        });
    };

    // --- RENDERIZAÇÃO DE HOSPEDAGENS ---
    const renderHospedagens = (hospedagens) => {
        if (!hospTableBody) return;
        hospTableBody.innerHTML = hospedagens.length ? '' : '<tr><td colspan="6" class="text-center">Nenhuma hospedagem encontrada.</td></tr>';
        hospedagens.forEach(h => {
            const btnFinalizar = h.situacao === 'ativa' ? `<button onclick="finalizarEstadia(${h.hospedagem_id})" class="btn btn-sm btn-danger ms-1" title="Check-out"><i class="fas fa-sign-out-alt"></i></button>` : '';
            hospTableBody.innerHTML += `
            <tr>
                <td>${h.full_name || h.nome_hospede}</td>
                <td>Quarto ${h.numero}</td>
                <td>${formatarData(h.data_checkin)} a ${formatarData(h.data_checkout)}</td>
                <td>R$ ${h.total}</td>
                <td><span class="badge ${h.situacao === 'ativa' ? 'bg-success' : 'bg-secondary'}">${h.situacao.toUpperCase()}</span></td>
                <td class="text-center">
                    <a href="up_hospedagem.php?id=${h.hospedagem_id}" class="btn btn-sm btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
                    <button onclick="gerarPDF(${h.hospedagem_id})" class="btn btn-sm btn-info ms-1" title="Imprimir Extrato"><i class="fas fa-print"></i></button>
                    ${btnFinalizar}
                </td>
            </tr>`;
        });
    };

    // --- FUNÇÕES DE AÇÃO ---
    window.realizarLimpeza = async (id) => {
        if (!confirm("Confirmar limpeza deste quarto?")) return;
        const res = await fetch('../../app/controllers/quarto_process.php?action=limpar_quarto', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }) 
        });
        if ((await res.json()).success) fetchDataAndRender();
    };

    window.cancelarReserva = async (id) => {
        if (!confirm("Deseja cancelar esta reserva?")) return;
        const res = await fetch('../../app/controllers/excluir_reserva_process.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }) 
        });
        if ((await res.json()).success) fetchDataAndRender();
    };

    const formatarData = (data) => data ? data.split('-').reverse().join('/') : '---';

    // LISTENERS DE FILTRO
    document.querySelectorAll('.filter-reserva, .filter-hosp, .filter-quarto, .badge').forEach(btn => {
        btn.addEventListener('click', function () {
            if (this.dataset.filter) currentQuartoFilter = this.dataset.filter;
            if (this.dataset.status) {
                if (this.classList.contains('filter-reserva')) currentReservaFilter = this.dataset.status;
                else currentHospFilter = this.dataset.status;
            }
            fetchDataAndRender();
        });
    });

    // Busca em tempo real para todas as abas
    searchInput?.addEventListener('input', () => fetchDataAndRender());
    
    // Carregamento inicial
    fetchDataAndRender();
});

// FUNÇÕES GLOBAIS
window.gerarPDF = (id) => window.open(`../../app/controllers/gerar_extrato_pdf.php?id=${id}`, '_blank');
window.gerarPDFCliente = (id) => window.open(`../../app/controllers/gerar_ficha_cliente_pdf.php?id=${id}`, '_blank');