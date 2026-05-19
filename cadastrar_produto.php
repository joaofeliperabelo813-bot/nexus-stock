<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';

// Verifica se é edição
$id = intval($_GET['id'] ?? 0);
$editando = $id > 0;
$p = [];

if ($editando) {
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) { header('Location: produtos.php'); exit; }
}

$cats = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?= $editando ? 'Editar' : 'Cadastrar' ?> Produto - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body { font-family: 'Inter', sans-serif; background: #f5f5f5; min-height: 100vh; display: flex; flex-direction: column; }

        .topbar { background: #ffffff; border-bottom: 1px solid #e8e8e8; padding: 14px 32px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); position: fixed; top: 0; left: 0; right: 0; z-index: 100; }
        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }
        .topbar-actions { display: flex; gap: 12px; }

        .btn-cancelar { padding: 10px 32px; background: transparent; border: 1px solid #4CAF50; border-radius: 6px; color: #4CAF50; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-cancelar:hover { background: rgba(76,175,80,0.05); }

        .btn-avancar { padding: 10px 40px; background: linear-gradient(135deg, #4CAF50, #2e7d32); border: none; border-radius: 6px; color: white; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s; }
        .btn-avancar:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(76,175,80,0.4); }

        .layout { display: flex; padding-top: 65px; min-height: 100vh; }

        .progress-sidebar { width: 240px; background: #ffffff; border-right: 1px solid #e8e8e8; padding: 36px 24px; position: fixed; top: 65px; left: 0; bottom: 0; overflow-y: auto; }
        .progress-steps { display: flex; flex-direction: column; gap: 0; }

        .step { display: flex; align-items: flex-start; gap: 14px; cursor: pointer; padding: 10px 0; position: relative; }
        .step:not(:last-child)::after { content: ''; position: absolute; left: 17px; top: 42px; width: 2px; height: calc(100% - 22px); background: #e0e0e0; z-index: 0; }
        .step.done:not(:last-child)::after { background: #4CAF50; }

        .step-number { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; flex-shrink: 0; z-index: 1; transition: all 0.3s; border: 2px solid #e0e0e0; color: #bbb; background: #fff; }
        .step.active .step-number { background: #4CAF50; border-color: #4CAF50; color: white; box-shadow: 0 4px 12px rgba(76,175,80,0.3); }
        .step.done .step-number { background: #e8f5e9; border-color: #4CAF50; color: #4CAF50; }

        .step-info { padding-top: 6px; }
        .step-name { font-size: 14px; font-weight: 600; color: #bbb; transition: color 0.3s; }
        .step.active .step-name { color: #4CAF50; }
        .step.done .step-name { color: #4CAF50; }
        .step-optional { font-size: 11px; color: #ccc; margin-top: 2px; }
        .step.active .step-optional { color: #a5d6a7; }

        .main-content { flex: 1; margin-left: 240px; padding: 36px 40px 100px; }

        .obrigatorio { font-size: 12px; color: #e53935; text-align: right; margin-bottom: 24px; }

        .form-section { background: #ffffff; border: 1px solid #e8e8e8; border-radius: 10px; padding: 28px; margin-bottom: 20px; display: none; }
        .form-section.active { display: block; }

        .section-title { font-size: 15px; font-weight: 700; color: #222; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }

        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-1 { display: grid; grid-template-columns: 1fr; gap: 16px; margin-bottom: 16px; }

        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 12px; font-weight: 600; color: #555; display: flex; align-items: center; gap: 4px; }
        .field label .req { color: #e53935; }
        .field label .info { display: inline-flex; align-items: center; justify-content: center; width: 15px; height: 15px; background: #4f8ef7; color: white; border-radius: 50%; font-size: 9px; font-weight: 700; }
        .field input, .field select, .field textarea { padding: 10px 14px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px; font-family: 'Inter', sans-serif; color: #333; background: #fff; outline: none; transition: all 0.2s; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: #4CAF50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); }
        .field textarea { resize: vertical; min-height: 100px; }
        .field input::placeholder { color: #bbb; }

        .upload-box { border: 2px dashed #ddd; border-radius: 10px; padding: 40px; text-align: center; color: #bbb; cursor: pointer; transition: all 0.2s; font-size: 14px; }
        .upload-box:hover { border-color: #4CAF50; color: #4CAF50; background: rgba(76,175,80,0.02); }
        .upload-box .icon { font-size: 36px; margin-bottom: 10px; }

        .footer-bar { position: fixed; bottom: 0; left: 240px; right: 0; background: #ffffff; border-top: 1px solid #e8e8e8; padding: 14px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -2px 12px rgba(0,0,0,0.06); z-index: 50; }
        .btn-voltar { padding: 10px 28px; background: transparent; border: 1px solid #ddd; border-radius: 6px; color: #888; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.2s; }
        .btn-voltar:hover { border-color: #aaa; color: #555; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-logo"><span>Nexus</span> Stock</div>
    <div style="font-size:17px; font-weight:700; color:#222;">
        <?= $editando ? 'Editar Produto' : 'Cadastrar novo produto' ?>
    </div>
    <div class="topbar-actions">
        <a href="produtos.php" class="btn-cancelar">Cancelar</a>
    </div>
</div>

<form method="POST" action="<?= $editando ? 'salvar_produto.php?id='.$id : 'salvar_produto.php' ?>" id="form-principal">
<div class="layout">

    <div class="progress-sidebar">
        <div class="progress-steps">
            <div class="step active" id="step-1" onclick="irPara(1)">
                <div class="step-number">1</div>
                <div class="step-info"><div class="step-name">Dados básicos</div></div>
            </div>
            <div class="step" id="step-2" onclick="irPara(2)">
                <div class="step-number">2</div>
                <div class="step-info"><div class="step-name">Características</div><div class="step-optional">opcional</div></div>
            </div>
            <div class="step" id="step-3" onclick="irPara(3)">
                <div class="step-number">3</div>
                <div class="step-info"><div class="step-name">Imagens</div><div class="step-optional">opcional</div></div>
            </div>
            <div class="step" id="step-4" onclick="irPara(4)">
                <div class="step-number">4</div>
                <div class="step-info"><div class="step-name">Estoque</div><div class="step-optional">opcional</div></div>
            </div>
            <div class="step" id="step-5" onclick="irPara(5)">
                <div class="step-number">5</div>
                <div class="step-info"><div class="step-name">Tributação</div><div class="step-optional">opcional</div></div>
            </div>
            <div class="step" id="step-6" onclick="irPara(6)">
                <div class="step-number">6</div>
                <div class="step-info"><div class="step-name">Variações</div><div class="step-optional">opcional</div></div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <p class="obrigatorio">(*) Campos obrigatórios</p>

        <!-- ETAPA 1 -->
        <div class="form-section active" id="section-1">
            <div class="section-title">Dados básicos</div>
            <div class="grid-3">
                <div class="field">
                    <label>Nome <span class="req">*</span></label>
                    <input type="text" name="nome" value="<?= htmlspecialchars($p['nome'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label>Código (SKU) <span class="info">i</span></label>
                    <input type="text" name="codigo" value="<?= htmlspecialchars($p['codigo'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Preço venda <span class="info">i</span></label>
                    <input type="text" name="preco_venda" value="<?= isset($p['preco_venda']) ? number_format($p['preco_venda'], 2, ',', '.') : '' ?>" placeholder="0,00">
                </div>
            </div>
            <div class="grid-4">
                <div class="field">
                    <label>Unidade <span class="info">i</span></label>
                    <input type="text" name="unidade" value="<?= htmlspecialchars($p['unidade'] ?? '') ?>" placeholder="Un, Pç, Kg">
                </div>
                <div class="field">
                    <label>Formato <span class="info">i</span></label>
                    <select name="formato">
                        <option>Simples ou com variação</option>
                        <option>Simples</option>
                        <option>Com variação</option>
                    </select>
                </div>
                <div class="field">
                    <label>Tipo</label>
                    <select name="tipo">
                        <option>Produto</option>
                        <option>Serviço</option>
                    </select>
                </div>
                <div class="field">
                    <label>Condição <span class="info">i</span></label>
                    <select name="condicao">
                        <option>Não Especificado</option>
                        <option>Novo</option>
                        <option>Usado</option>
                        <option>Recondicionado</option>
                    </select>
                </div>
            </div>
            <div class="grid-1" style="grid-template-columns: 300px;">
                <div class="field">
                    <label>Categoria</label>
                    <select name="categoria_id">
                        <option value="">Sem categoria</option>
                        <?php foreach ($cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($p['categoria_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- ETAPA 2 -->
        <div class="form-section" id="section-2">
            <div class="section-title">Características</div>
            <div class="grid-2">
                <div class="field"><label>Marca</label><input type="text" name="marca"></div>
                <div class="field"><label>Modelo</label><input type="text" name="modelo"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label>Peso (kg)</label><input type="text" name="peso" placeholder="0.000"></div>
                <div class="field"><label>Largura (cm)</label><input type="text" name="largura" placeholder="0.00"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label>Altura (cm)</label><input type="text" name="altura" placeholder="0.00"></div>
                <div class="field"><label>Profundidade (cm)</label><input type="text" name="profundidade" placeholder="0.00"></div>
            </div>
            <div class="grid-1">
                <div class="field">
                    <label>Descrição</label>
                    <textarea name="descricao"><?= htmlspecialchars($p['descricao'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- ETAPA 3 -->
        <div class="form-section" id="section-3">
            <div class="section-title">Imagens</div>
            <div class="upload-box">
                <div class="icon">🖼️</div>
                <p>Clique para adicionar imagens do produto</p>
                <p style="font-size:12px; margin-top:6px;">PNG, JPG até 5MB</p>
            </div>
        </div>

        <!-- ETAPA 4 -->
        <div class="form-section" id="section-4">
            <div class="section-title">Estoque</div>
            <div class="grid-3">
                <div class="field"><label>Quantidade inicial</label><input type="number" name="quantidade_inicial" value="<?= $p['quantidade_atual'] ?? 0 ?>"></div>
                <div class="field"><label>Quantidade mínima</label><input type="number" name="quantidade_minima" value="<?= $p['quantidade_minima'] ?? 0 ?>"></div>
                <div class="field"><label>Localização</label><input type="text" name="localizacao" placeholder="Ex: Prateleira A1"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label>Preço de custo</label><input type="text" name="preco_custo" value="<?= isset($p['preco_compra']) ? number_format($p['preco_compra'], 2, ',', '.') : '' ?>" placeholder="R$ 0,00"></div>
                <div class="field"><label>Fornecedor</label><select name="fornecedor_id"><option value="">Selecione um fornecedor</option></select></div>
            </div>
        </div>

        <!-- ETAPA 5 -->
        <div class="form-section" id="section-5">
            <div class="section-title">Tributação</div>
            <div class="grid-3">
                <div class="field"><label>NCM <span class="info">i</span></label><input type="text" name="ncm"></div>
                <div class="field"><label>CEST <span class="info">i</span></label><input type="text" name="cest"></div>
                <div class="field"><label>GTIN/EAN <span class="info">i</span></label><input type="text" name="gtin"></div>
            </div>
            <div class="grid-2">
                <div class="field"><label>Origem</label><select name="origem"><option>0 - Nacional</option><option>1 - Estrangeira</option></select></div>
                <div class="field"><label>CSOSN / CST</label><input type="text" name="csosn"></div>
            </div>
        </div>

        <!-- ETAPA 6 -->
        <div class="form-section" id="section-6">
            <div class="section-title">Variações</div>
            <div class="grid-2">
                <div class="field"><label>Tipo de variação</label><select name="tipo_variacao"><option>Selecione</option><option>Cor</option><option>Tamanho</option><option>Cor e Tamanho</option></select></div>
                <div class="field"><label>Valores</label><input type="text" name="valores_variacao" placeholder="Ex: P, M, G, GG"></div>
            </div>
        </div>

    </div>
</div>
</form>

<div class="footer-bar">
    <button type="button" class="btn-voltar" onclick="voltar()">← Voltar</button>
    <button type="button" class="btn-avancar" onclick="avancarOuSalvar()" id="btn-avancar">Avançar</button>
</div>

<script>
    let etapaAtual = 1;
    const totalEtapas = 6;

    function irPara(etapa) {
        for (let i = 1; i <= totalEtapas; i++) {
            document.getElementById('step-' + i).classList.remove('active', 'done');
            document.getElementById('section-' + i).classList.remove('active');
        }
        for (let i = 1; i < etapa; i++) {
            document.getElementById('step-' + i).classList.add('done');
        }
        document.getElementById('step-' + etapa).classList.add('active');
        document.getElementById('section-' + etapa).classList.add('active');
        etapaAtual = etapa;
        document.getElementById('btn-avancar').textContent = etapa === totalEtapas ? 'Salvar' : 'Avançar';
    }

    function avancar() {
        if (etapaAtual < totalEtapas) irPara(etapaAtual + 1);
    }

    function voltar() {
        if (etapaAtual > 1) irPara(etapaAtual - 1);
    }

    function avancarOuSalvar() {
        if (etapaAtual === totalEtapas) {
            const nome = document.querySelector('input[name="nome"]').value.trim();
            if (!nome) {
                alert('O campo Nome é obrigatório!');
                irPara(1);
                return;
            }
            document.getElementById('form-principal').submit();
        } else {
            avancar();
        }
    }
</script>

</body>
</html>
