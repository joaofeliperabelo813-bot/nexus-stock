<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cliente ou Fornecedor - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
        }

        /* TOPBAR */
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e8e8e8;
            padding: 14px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 100;
        }

        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }

        .topbar-actions { display: flex; align-items: center; gap: 12px; }

        .btn-cancelar {
            padding: 10px 32px;
            background: transparent;
            border: 1px solid #4CAF50;
            border-radius: 6px;
            color: #4CAF50;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-cancelar:hover { background: rgba(76,175,80,0.05); }

        .btn-salvar {
            padding: 10px 40px;
            background: linear-gradient(135deg, #4CAF50, #2e7d32);
            border: none;
            border-radius: 6px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-salvar:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(76,175,80,0.4); }

        /* PAGE */
        .page {
            padding: 100px 40px 60px;
            max-width: 1300px;
            margin: 0 auto;
        }

        .page-title {
            font-size: 22px;
            font-weight: 700;
            color: #222;
            margin-bottom: 6px;
        }

        .obrigatorio {
            font-size: 12px;
            color: #e53935;
            text-align: right;
            margin-bottom: 24px;
        }

        /* SECTION */
        .section {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 10px;
            padding: 24px 28px;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 15px;
            font-weight: 700;
            color: #222;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        .section-title.collapsible {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            border-bottom: none;
            margin-bottom: 0;
        }

        .section-title.collapsible .chevron {
            color: #4CAF50;
            font-size: 16px;
            transition: transform 0.3s;
        }

        .section-title.collapsible.open .chevron { transform: rotate(180deg); }

        .collapsible-content {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        /* GRID */
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-1 { display: grid; grid-template-columns: 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-cep { display: grid; grid-template-columns: 180px 120px 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-end { display: grid; grid-template-columns: 1fr 160px 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-fone { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-email { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }

        /* FIELD */
        .field { display: flex; flex-direction: column; gap: 5px; }

        .field label {
            font-size: 12px;
            font-weight: 600;
            color: #555;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .field label .req { color: #e53935; }

        .field label .info {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 15px;
            height: 15px;
            background: #4f8ef7;
            color: white;
            border-radius: 50%;
            font-size: 9px;
            font-weight: 700;
            cursor: help;
        }

        .field input, .field select, .field textarea {
            padding: 9px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 13px;
            font-family: 'Inter', sans-serif;
            color: #333;
            background: #fff;
            outline: none;
            transition: all 0.2s;
        }

        .field input:focus, .field select:focus, .field textarea:focus {
            border-color: #4CAF50;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.1);
        }

        .field input::placeholder { color: #bbb; }

        .field textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* TABS */
        .tabs {
            display: flex;
            gap: 0;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 16px;
        }

        .tab {
            padding: 8px 20px;
            font-size: 13px;
            font-weight: 600;
            color: #888;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }

        .tab.active {
            color: #4CAF50;
            border-bottom: 2px solid #4CAF50;
        }

        /* TOGGLE */
        .toggle-group {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 16px;
        }

        .toggle-label {
            font-size: 12px;
            font-weight: 600;
            color: #555;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .toggle-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #555;
        }

        .toggle {
            position: relative;
            width: 40px;
            height: 22px;
        }

        .toggle input { opacity: 0; width: 0; height: 0; }

        .slider {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: #ccc;
            border-radius: 22px;
            cursor: pointer;
            transition: 0.3s;
        }

        .slider:before {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            left: 3px;
            bottom: 3px;
            background: white;
            border-radius: 50%;
            transition: 0.3s;
        }

        .toggle input:checked + .slider { background: #4CAF50; }
        .toggle input:checked + .slider:before { transform: translateX(18px); }

        /* FOTO */
        .foto-box {
            width: 90px;
            height: 90px;
            border: 2px dashed #4CAF50;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #4CAF50;
            font-size: 28px;
            transition: all 0.2s;
        }

        .foto-box:hover { background: rgba(76,175,80,0.05); }

        .dados-adicionais-grid {
            display: grid;
            grid-template-columns: 1fr 90px;
            gap: 24px;
        }

        /* PESSOAS DE CONTATO */
        .input-btn {
            display: flex;
            align-items: center;
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
        }

        .input-btn input {
            border: none;
            flex: 1;
            padding: 9px 12px;
            font-size: 13px;
            font-family: 'Inter', sans-serif;
            outline: none;
        }

        .input-btn .add-btn {
            padding: 9px 12px;
            color: #4CAF50;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            border-left: 1px solid #ddd;
            background: #f9f9f9;
        }

        /* ANEXOS */
        .anexos-title {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 15px;
            font-weight: 700;
            color: #222;
            cursor: pointer;
        }

        .anexos-title .chevron {
            color: #4CAF50;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-logo"><span>Nexus</span> Stock</div>
        <div style="font-size:18px; font-weight:700; color:#222;">Cliente ou Fornecedor</div>
        <div class="topbar-actions">
            <a href="index.php" class="btn-cancelar">Cancelar</a>
            <button class="btn-salvar">Salvar</button>
        </div>
    </div>

    <div class="page">

        <p class="obrigatorio">(*) Campos obrigatórios</p>

        <!-- DADOS CADASTRAIS -->
        <div class="section">
            <div class="section-title">Dados cadastrais</div>

            <div class="grid-3">
                <div class="field">
                    <label>Nome <span class="req">*</span> <span class="info">i</span></label>
                    <input type="text" name="nome" required>
                </div>
                <div class="field">
                    <label>Fantasia <span class="info">i</span></label>
                    <input type="text" name="fantasia">
                </div>
                <div class="field">
                    <label>Código <span class="info">i</span></label>
                    <input type="text" name="codigo">
                </div>
            </div>

            <div class="grid-4">
                <div class="field">
                    <label>Tipo da Pessoa</label>
                    <select name="tipo_pessoa">
                        <option>Pessoa Física</option>
                        <option>Pessoa Jurídica</option>
                        <option>Estrangeiro</option>
                    </select>
                </div>
                <div class="field">
                    <label>CPF</label>
                    <input type="text" name="cpf" placeholder="000.000.000-00">
                </div>
                <div class="field">
                    <label>Cliente desde</label>
                    <input type="date" name="cliente_desde" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="field">
                    <label>Contribuinte</label>
                    <select name="contribuinte">
                        <option>9 - Não contribuinte, que pode ou não po...</option>
                        <option>1 - Contribuinte ICMS</option>
                        <option>2 - Contribuinte isento</option>
                    </select>
                </div>
            </div>

            <div class="grid-3">
                <div class="field">
                    <label>Inscrição Estadual</label>
                    <input type="text" name="inscricao_estadual">
                </div>
                <div class="field">
                    <label>RG</label>
                    <input type="text" name="rg">
                </div>
                <div class="field">
                    <label>Órgão Emissor</label>
                    <input type="text" name="orgao_emissor">
                </div>
            </div>
        </div>

        <!-- ENDEREÇO -->
        <div class="section">
            <div class="section-title">Endereço</div>

            <div class="tabs">
                <div class="tab active">Geral</div>
                <div class="tab">Cobrança</div>
            </div>

            <div class="grid-cep">
                <div class="field">
                    <label>CEP</label>
                    <input type="text" name="cep" placeholder="00000-000">
                </div>
                <div class="field">
                    <label>UF</label>
                    <select name="uf">
                        <option>UF ...</option>
                        <option>AC</option><option>AL</option><option>AP</option>
                        <option>AM</option><option>BA</option><option>CE</option>
                        <option>DF</option><option>ES</option><option>GO</option>
                        <option>MA</option><option>MT</option><option>MS</option>
                        <option>MG</option><option>PA</option><option>PB</option>
                        <option>PR</option><option>PE</option><option>PI</option>
                        <option>RJ</option><option>RN</option><option>RS</option>
                        <option>RO</option><option>RR</option><option>SC</option>
                        <option>SP</option><option>SE</option><option>TO</option>
                    </select>
                </div>
                <div class="field">
                    <label>Cidade</label>
                    <input type="text" name="cidade">
                </div>
                <div class="field">
                    <label>Bairro</label>
                    <input type="text" name="bairro">
                </div>
            </div>

            <div class="grid-end">
                <div class="field">
                    <label>Endereço <span class="info">i</span></label>
                    <input type="text" name="endereco">
                </div>
                <div class="field">
                    <label>Número</label>
                    <input type="text" name="numero">
                </div>
                <div class="field">
                    <label>Complemento</label>
                    <input type="text" name="complemento">
                </div>
            </div>
        </div>

        <!-- CONTATO -->
        <div class="section">
            <div class="section-title">Contato</div>

            <div class="grid-1">
                <div class="field">
                    <label>Informações do contato</label>
                    <input type="text" name="info_contato">
                </div>
            </div>

            <div class="field" style="margin-bottom:16px;">
                <label>Pessoas de contato</label>
                <div class="input-btn">
                    <input type="text" placeholder="">
                    <div class="add-btn">+</div>
                </div>
            </div>

            <div class="grid-fone">
                <div class="field">
                    <label>Fone</label>
                    <input type="text" name="fone">
                </div>
                <div class="field">
                    <label>Fax</label>
                    <input type="text" name="fax">
                </div>
                <div class="field">
                    <label>Celular</label>
                    <input type="text" name="celular">
                </div>
                <div class="field">
                    <label>Operadora</label>
                    <select name="operadora">
                        <option>Operadora</option>
                        <option>Claro</option>
                        <option>Vivo</option>
                        <option>TIM</option>
                        <option>Oi</option>
                    </select>
                </div>
                <div class="field">
                    <label>E-Mail <span class="info">i</span></label>
                    <input type="email" name="email">
                </div>
            </div>

            <div class="grid-email">
                <div class="field">
                    <label>E-Mail para envio da NFe <span class="info">i</span></label>
                    <input type="email" name="email_nfe">
                </div>
                <div class="field">
                    <label>WebSite <span class="info">i</span></label>
                    <input type="text" name="website">
                </div>
                <div class="field">
                    <label>Skype <span class="info">i</span></label>
                    <input type="text" name="skype">
                </div>
                <div class="field">
                    <label>Próxima visita <span class="info">i</span></label>
                    <input type="date" name="proxima_visita">
                </div>
            </div>
        </div>

        <!-- DADOS ADICIONAIS -->
        <div class="section">
            <div class="section-title collapsible open" onclick="toggleSection(this)">
                Dados adicionais <span class="chevron">▼</span>
            </div>

            <div class="collapsible-content">
                <div class="dados-adicionais-grid">
                    <div>
                        <div class="grid-1">
                            <div class="field">
                                <label>% carga média (opcional) <span class="info">i</span></label>
                                <input type="text" name="carga_media" style="max-width:300px;">
                            </div>
                        </div>

                        <div class="grid-4" style="grid-template-columns: 1fr 1fr 1fr 1fr 1fr;">
                            <div class="field">
                                <label>Estado civil</label>
                                <select name="estado_civil">
                                    <option>Selecione</option>
                                    <option>Solteiro</option>
                                    <option>Casado</option>
                                    <option>Divorciado</option>
                                    <option>Viúvo</option>
                                </select>
                            </div>
                            <div class="field">
                                <label>Profissão</label>
                                <input type="text" name="profissao">
                            </div>
                            <div class="field">
                                <label>Sexo</label>
                                <select name="sexo">
                                    <option>selecione</option>
                                    <option>Masculino</option>
                                    <option>Feminino</option>
                                </select>
                            </div>
                            <div class="field">
                                <label>Data Nascimento</label>
                                <input type="date" name="data_nascimento">
                            </div>
                            <div class="field">
                                <label>Naturalidade</label>
                                <input type="text" name="naturalidade">
                            </div>
                        </div>

                        <div class="grid-4">
                            <div class="field">
                                <label>Nome do Pai</label>
                                <input type="text" name="nome_pai">
                            </div>
                            <div class="field">
                                <label>CPF do Pai</label>
                                <input type="text" name="cpf_pai">
                            </div>
                            <div class="field">
                                <label>Nome da Mãe</label>
                                <input type="text" name="nome_mae">
                            </div>
                            <div class="field">
                                <label>CPF da Mãe</label>
                                <input type="text" name="cpf_mae">
                            </div>
                        </div>

                        <div class="grid-3">
                            <div class="field">
                                <label>Tipo de Contato <span class="info">i</span></label>
                                <input type="text" name="tipo_contato" placeholder="Adicionar contato">
                            </div>
                            <div class="field">
                                <label>Situação</label>
                                <select name="situacao">
                                    <option>Ativo</option>
                                    <option>Inativo</option>
                                </select>
                            </div>
                            <div class="field">
                                <label>Vendedor</label>
                                <input type="text" name="vendedor">
                            </div>
                        </div>

                        <div class="grid-1">
                            <div class="field">
                                <label>Natureza de Operação Padrão <span class="info">i</span></label>
                                <input type="text" name="natureza_operacao" style="max-width:300px;">
                            </div>
                        </div>
                    </div>

                    <!-- FOTO -->
                    <div style="display:flex; flex-direction:column; align-items:center; gap:8px; padding-top:8px;">
                        <span style="font-size:12px; font-weight:600; color:#555;">Foto</span>
                        <div class="foto-box">+</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FINANCEIRO -->
        <div class="section">
            <div class="section-title">Financeiro</div>

            <div class="toggle-label">Limite de crédito <span class="info">i</span></div>
            <div class="toggle-group">
                <div class="toggle-item">
                    <label class="toggle">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                    Ilimitado
                </div>
                <div class="toggle-item">
                    <label class="toggle">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                    Limite zero
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label>Condição de pagamento <span class="info">i</span></label>
                    <input type="text" name="condicao_pagamento">
                </div>
                <div class="field">
                    <label>Categoria <span class="info">i</span></label>
                    <select name="categoria_financeira">
                        <option>Sem categoria</option>
                        <?php
                        $cats = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($cats as $cat) {
                            echo "<option value='{$cat['id']}'>{$cat['nome']}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- OBSERVAÇÕES -->
        <div class="section">
            <div class="section-title">Observações</div>
            <div class="field">
                <textarea name="observacoes"></textarea>
            </div>
        </div>

        <!-- ANEXOS -->
        <div class="section">
            <div class="anexos-title">
                Anexos <span class="chevron">›</span>
            </div>
        </div>

    </div>

    <script>
        function toggleSection(el) {
            el.classList.toggle('open');
            const content = el.nextElementSibling;
            if (el.classList.contains('open')) {
                content.style.display = 'block';
            } else {
                content.style.display = 'none';
            }
        }

        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>

</body>
</html>
