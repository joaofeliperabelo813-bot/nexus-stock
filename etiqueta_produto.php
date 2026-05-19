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

$sku = !empty($p['codigo']) ? $p['codigo'] : $p['id'];
$nome = $p['nome'];
$preco = 'R$ ' . number_format($p['preco_venda'], 2, ',', '.');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Etiqueta - <?= htmlspecialchars($nome) ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.5/JsBarcode.all.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body { font-family: 'Inter', sans-serif; background: #f5f5f5; display: flex; flex-direction: column; align-items: center; min-height: 100vh; padding: 40px 20px; }

        .topbar { background: #fff; border-bottom: 1px solid #e8e8e8; padding: 14px 32px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); position: fixed; top: 0; left: 0; right: 0; z-index: 100; }
        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }

        .container { margin-top: 80px; width: 100%; max-width: 600px; }

        .page-title { font-size: 20px; font-weight: 700; color: #222; margin-bottom: 24px; text-align: center; }

        /* ETIQUETA */
        .etiqueta-wrapper {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }

        .etiqueta {
            border: 2px solid #222;
            border-radius: 8px;
            padding: 20px;
            width: 320px;
            margin: 0 auto;
            background: #fff;
        }

        .etiqueta-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .etiqueta-nome {
            font-size: 14px;
            font-weight: 700;
            color: #222;
            max-width: 180px;
            line-height: 1.3;
        }

        .etiqueta-preco {
            font-size: 18px;
            font-weight: 700;
            color: #222;
            white-space: nowrap;
        }

        .etiqueta-barcode {
            text-align: center;
            margin: 8px 0 4px;
        }

        .etiqueta-barcode svg { max-width: 100%; }

        .etiqueta-sku {
            text-align: center;
            font-size: 11px;
            color: #666;
            letter-spacing: 2px;
            margin-top: 4px;
        }

        /* OPÇÕES */
        .opcoes { background: #fff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .opcoes-title { font-size: 14px; font-weight: 700; color: #333; margin-bottom: 16px; }

        .opcao-row { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .opcao-row label { font-size: 13px; color: #555; min-width: 120px; }
        .opcao-row input, .opcao-row select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 13px; font-family: 'Inter', sans-serif; outline: none; }
        .opcao-row input:focus, .opcao-row select:focus { border-color: #4CAF50; }

        /* BOTÕES */
        .botoes { display: flex; gap: 12px; justify-content: center; }

        .btn-imprimir {
            padding: 13px 40px;
            background: linear-gradient(135deg, #4CAF50, #2e7d32);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-imprimir:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(76,175,80,0.4); }

        .btn-voltar {
            padding: 13px 28px;
            background: transparent;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            color: #888;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-voltar:hover { border-color: #aaa; color: #555; }

        @media print {
            body { background: white; padding: 0; }
            .topbar, .opcoes, .botoes, .page-title { display: none; }
            .etiqueta-wrapper { border: none; box-shadow: none; padding: 0; }
            .etiqueta { border: 2px solid #000; }
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-logo"><span>Nexus</span> Stock</div>
    <span style="font-size:14px; font-weight:600; color:#333;">Imprimir Etiqueta</span>
    <a href="produtos.php" style="font-size:13px; color:#888; text-decoration:none;">← Voltar</a>
</div>

<div class="container">
    <h1 class="page-title">🏷️ Etiqueta do Produto</h1>

    <!-- ETIQUETA PREVIEW -->
    <div class="etiqueta-wrapper">
        <div class="etiqueta" id="etiqueta">
            <div class="etiqueta-header">
                <div class="etiqueta-nome" id="label-nome"><?= htmlspecialchars($nome) ?></div>
                <div class="etiqueta-preco" id="label-preco"><?= $preco ?></div>
            </div>
            <div class="etiqueta-barcode">
                <svg id="barcode"></svg>
            </div>
            <div class="etiqueta-sku" id="label-sku"><?= htmlspecialchars($sku) ?></div>
        </div>
    </div>

    <!-- OPÇÕES -->
    <div class="opcoes">
        <div class="opcoes-title">Opções de impressão</div>
        <div class="opcao-row">
            <label>Quantidade</label>
            <input type="number" id="qtd" value="1" min="1" max="100" style="width:80px;">
        </div>
        <div class="opcao-row">
            <label>Tamanho</label>
            <select id="tamanho" onchange="ajustarTamanho()">
                <option value="320">Pequena (8cm)</option>
                <option value="400" selected>Média (10cm)</option>
                <option value="500">Grande (12cm)</option>
            </select>
        </div>
    </div>

    <!-- BOTÕES -->
    <div class="botoes">
        <a href="produtos.php" class="btn-voltar">← Voltar</a>
        <button class="btn-imprimir" onclick="imprimir()">🖨️ Imprimir Etiqueta</button>
    </div>
</div>

<script>
    const sku = '<?= addslashes(htmlspecialchars($sku)) ?>';

    function gerarBarcode() {
        try {
            JsBarcode('#barcode', sku, {
                format: 'CODE128',
                width: 2,
                height: 60,
                displayValue: false,
                margin: 0,
                background: '#ffffff',
                lineColor: '#000000'
            });
        } catch(e) {
            JsBarcode('#barcode', '000000', {
                format: 'CODE128',
                width: 2,
                height: 60,
                displayValue: false
            });
        }
    }

    function ajustarTamanho() {
        const tamanho = document.getElementById('tamanho').value;
        document.getElementById('etiqueta').style.width = tamanho + 'px';
        gerarBarcode();
    }

    function imprimir() {
        window.print();
    }

    gerarBarcode();
</script>

</body>
</html>
