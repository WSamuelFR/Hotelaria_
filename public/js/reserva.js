/**
 * Lógica de Reserva Rápida (Livre de Cadastro Prévio)
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('reservaForm');
    const btnAddHospede = document.getElementById('btnAddHospede');
    const listaHospedesTable = document.getElementById('listaHospedes');
    const noHospedeMsg = document.getElementById('noHospedeMsg');
    const quartoSelect = document.getElementById('quarto_select');
    const messageBox = document.getElementById('message-box');

    // Array para armazenar os hóspedes temporariamente
    let hospedesDaReserva = [];

    // --- 1. CARREGAR QUARTOS LIVRES AO INICIAR ---
    const carregarQuartosLivres = async () => {
        try {
            // Reutilizando sua lógica de reserva_data.php, mas focando em disponíveis
            const response = await fetch('../../app/controllers/reserva_data.php?type=quartos');
            const result = await response.json();

            if (result.success) {
                quartoSelect.innerHTML = '<option value="">Selecione um quarto...</option>';
                result.data.forEach(q => {
                    // Aqui você pode filtrar no JS ou garantir que o SQL traga apenas 'livre'
                    const option = document.createElement('option');
                    option.value = q.quarto_id; // Assume que reservaModel retorna o ID
                    option.textContent = `Quarto ${q.numero} (${q.tipo})`;
                    quartoSelect.appendChild(option);
                });
            }
        } catch (error) {
            console.error('Erro ao carregar quartos:', error);
        }
    };

    carregarQuartosLivres();

    // --- 2. ADICIONAR HÓSPEDE À LISTA ---
    btnAddHospede.addEventListener('click', () => {
        const nome = document.getElementById('temp_nome').value.trim();
        const doc = document.getElementById('temp_documento').value.trim();

        if (!nome || !doc) {
            alert('Por favor, preencha o nome e o documento do hóspede.');
            return;
        }

        // Adiciona ao array
        const novoHospede = { nome_completo: nome, cpf_cnpj: doc };
        hospedesDaReserva.push(novoHospede);

        atualizarTabelaHospedes();

        // Limpa os campos temporários
        document.getElementById('temp_nome').value = '';
        document.getElementById('temp_documento').value = '';
        document.getElementById('temp_nome').focus();
    });

    // --- 3. ATUALIZAR TABELA VISUAL ---
    function atualizarTabelaHospedes() {
        // Limpa a tabela (mantendo a mensagem de "vazio" se necessário)
        listaHospedesTable.innerHTML = '';

        if (hospedesDaReserva.length === 0) {
            listaHospedesTable.appendChild(noHospedeMsg);
            return;
        }

        hospedesDaReserva.forEach((h, index) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${h.nome_completo}</td>
                <td>${h.cpf_cnpj}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removerHospede(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            listaHospedesTable.appendChild(tr);
        });
    }

    // Função global para o botão de excluir da linha
    window.removerHospede = (index) => {
        hospedesDaReserva.splice(index, 1);
        atualizarTabelaHospedes();
    };

    // --- 4. ENVIO FINAL DO FORMULÁRIO ---
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (hospedesDaReserva.length === 0) {
            alert('Adicione pelo menos um hóspede à reserva!');
            return;
        }

        const formData = new FormData(form);
        const payload = {
            data_checkin: formData.get('data_checkin'),
            data_checkout: formData.get('data_checkout'),
            quarto_id: formData.get('quarto'),
            contato_email: formData.get('email'),
            contato_phone: formData.get('phone'),
            hospedes: hospedesDaReserva // A lista mágica livre de cadastros
        };

        try {
            const response = await fetch('../../app/controllers/reserva_process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (result.success) {
                messageBox.className = "alert alert-success";
                messageBox.innerHTML = `✅ Reserva #${result.reserva_id} criada com sucesso!`;
                messageBox.classList.remove('d-none');
                form.reset();
                hospedesDaReserva = [];
                atualizarTabelaHospedes();
            } else {
                messageBox.className = "alert alert-danger";
                messageBox.textContent = "Erro: " + result.message;
                messageBox.classList.remove('d-none');
            }
        } catch (error) {
            console.error('Erro no envio:', error);
            alert('Erro de comunicação com o servidor.');
        }
    });
});