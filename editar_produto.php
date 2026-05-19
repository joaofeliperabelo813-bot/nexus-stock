<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: login.php'); exit; }
require 'db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: produtos.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ?");
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) { header('Location: produtos.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $codigo = trim($_POST['codigo'] ?? '');
    $preco_venda = !empty($_POST['preco_venda']) ? floatval(str_replace(',', '.', $_POST['preco_venda'])) : 0.00;
    $preco_compra = !empty($_POST['preco_custo']) ? floatval(str_replace(',', '.', $_POST['preco_custo'])) : 0.00;
    $unidade = !empty($_POST['unidade']) ? $_POST['unidade'] : 'un';
    $categoria_id = !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null;
    $descricao = $_POST['descricao'] ?? '';
    $quantidade_atual = !empty($_POST['quantidade_atual']) ? intval($_POST['quantidade_atual']) : 0;
    $quantidade_minima = !empty($_POST['quantidade_minima']) ? intval($_POST['quantidade_minima']) : 0;

    if (empty($nome)) {
        $erro = "O campo Nome é obrigatório!";
    } else {
        $stmt = $pdo->prepare("UPDATE produtos SET nome=?, codigo=?, preco_venda=?, preco_compra=?, unidade=?, categoria_id=?, descricao=?, quantidade_atual=?, quantidade_minima=? WHERE id=?");
        $stmt->execute([$nome, $codigo, $preco_venda, $preco_compra, $unidade, $categoria_id, $descricao, $quantidade_atual, $quantidade_minima, $id]);
        header('Location: produtos.php?editado=1');
        exit;
    }
}

$cats = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Produto - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; min-height: 100vh; }

        .topbar { background: #fff; border-bottom: 1px solid #e8e8e8; padding: 14px 32px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); position: fixed; top: 0; left: 0; right: 0; z-index: 100; }
        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }
        .topbar-actions { display: flex; gap: 12px; }

        .btn-cancelar { padding: 10px 32px; background: transparent; border: 1px solid #4CAF50; border-radius: 6px; color: #4CAF50; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; text-decoration: none; transition: all 0.2s; }
        .btn-cancelar:hover { background: rgba(76,175,80,0.05); }
        .btn-salvar { padding: 10px 40px; background: linear-gradient(135deg, #4CAF50, #2e7d32); border: none; border-radius: 6px; color: white; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.3s; }
        .btn-salvar:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(76,175,80,0.4); }

        .page { padding: 90px 40px 40px; max-width: 900px; margin: 0 auto; }
        .page-title { font-size: 22px; font-weight: 700; color: #222; margin-bottom: 24px; }

        .card { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; padding: 28px; margin-bottom: 20px; }
        .card-title { font-size: 15px; font-weight: 700; color: #222; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #f0f0f0; }

        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-4 { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }

        .field { display: flex; flex-direction: column; gap: 5px; }
        .field label { font-size: 12px; font-weight: 600; color: #555; }
        .field label .req { color: #e53935; }
        .field input, .field select, .field textarea { padding: 10px 14px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px; font-family: 'Inter', sans-serif; color: #333; background: #fff; outline: none; transition: all 0.2s; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: #4CAF50; box-shadow: 0 0 0 3px rgba(76,175,80,0.1); }
        .field textarea { resize: vertical; min-height: 100px; }

        .alert-erro { background: rgba(229,57,53,0.1); border: 1px solid rgba(229,57,53,0.3); color: #c62828; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-logo"><span>Nexus</span> Stock</div>
    <div style="font-size:17px; font-weight:700; color:#222;">Editar Produto</div>
    <div class="topbar-actions">
        <a href="produtos.php" class="btn-cancelar">Cancelar</a>
        <button form="form-editar" type="submit" class="btn-salvar">Salvar</button>
    </div>
</div>

<div class="page">
    <h1 class="page-title">Editando: <?= htmlspecialchars($p['nome']) ?></h1>

    <?php if (!empty($erro)): ?>
    <div class="alert-erro">⚠️ <?= $erro ?></div>
    <?php endif; ?>

    <form method="POST" id="form-editar">

        <div class="card">
            <div class="card-title">Dados básicos</div>
            <div class="grid-3">
                <div class="field">
                    <label>Nome <span class="req">*</span></label>
                    <input type="text" name="nome" value="<?= htmlspecialchars($p['nome']) ?>" required>
                </div>
                <div class="field">
                    <label>Código (SKU)</label>
                    <input type="text" name="codigo" value="<?= htmlspecialchars($p['codigo'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Preço venda</label>
                    <input type="text" name="preco_venda" value="<?= number_format($p['preco_venda'], 2, ',', '.') ?>">
                </div>
            </div>
            <div class="grid-4">
                <div class="field">
                    <label>Unidade</label>
                    <input type="text" name="unidade" value="<?= htmlspecialchars($p['unidade'] ?? 'un') ?>">
                </div>
                <div class="field">
                    <label>Preço de custo</label>
                    <input type="text" name="preco_custo" value="<?= number_format($p['preco_compra'], 2, ',', '.') ?>">
                </div>
                <div class="field">
                    <label>Quantidade atual</label>
                    <input type="number" name="quantidade_atual" value="<?= $p['quantidade_atual'] ?>">
                </div>
                <div class="field">
                    <label>Quantidade mínima</label>
                    <input type="number" name="quantidade_minima" value="<?= $p['quantidade_minima'] ?>">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>Categoria</label>
                    <select name="categoria_id">
                        <option value="">Sem categoria</option>
                        <?php foreach ($cats as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $p['categoria_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Descrição</label>
                    <input type="text" name="descricao" value="<?= htmlspecialchars($p['descricao'] ?? '') ?>">
                </div>
            </div>
        </div>

    </form>
</div>
</body>
</html>
