<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {
    $ids = $_POST['selecionados'] ?? [];
    if (!empty($ids)) {
        $ids = array_map('intval', $ids);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM produtos WHERE id IN ($placeholders)");
        $stmt->execute($ids);
    }
    header('Location: produtos.php?excluido=1');
    exit;
}

$busca = $_GET['busca'] ?? '';
$data_filtro = $_GET['data_filtro'] ?? '';

$sql = "SELECT p.*, c.nome as categoria_nome FROM produtos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE 1=1";
$params = [];

if (!empty($busca)) {
    $sql .= " AND (p.nome LIKE ? OR p.codigo LIKE ?)";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

if (!empty($data_filtro)) {
    $sql .= " AND DATE(p.criado_em) = ?";
    $params[] = $data_filtro;
}

$sql .= " ORDER BY p.criado_em DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Produtos - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f5f5; min-height: 100vh; }

        .topbar { background: #fff; border-bottom: 1px solid #e8e8e8; padding: 14px 32px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); position: fixed; top: 0; left: 0; right: 0; z-index: 100; }
        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }

        .page { padding: 90px 40px 40px; max-width: 1200px; margin: 0 auto; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-title { font-size: 20px; font-weight: 700; color: #222; }
        .header-actions { display: flex; align-items: center; gap: 10px; }

        .btn-novo { padding: 9px 20px; background: linear-gradient(135deg, #4CAF50, #2e7d32); color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; text-decoration: none; transition: all 0.3s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-novo:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(76,175,80,0.4); }

        .btn-lixeira { width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; border: 1px solid #e0e0e0; border-radius: 8px; background: #fff; cursor: pointer; font-size: 18px; transition: all 0.2s; color: #999; }
        .btn-lixeira:hover { border-color: #e53935; color: #e53935; background: rgba(229,57,53,0.04); }

        .btn-excluir { padding: 9px 22px; background: #e53935; color: white; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; display: none; transition: all 0.2s; }
        .btn-excluir:hover { background: #c62828; }

        .btn-cancelar-sel { padding: 9px 18px; background: transparent; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; color: #888; font-family: 'Inter', sans-serif; cursor: pointer; display: none; transition: all 0.2s; }
        .btn-cancelar-sel:hover { border-color: #aaa; color: #555; }

        .alert { padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; }
        .alert-sucesso { background: rgba(76,175,80,0.1); border: 1px solid rgba(76,175,80,0.3); color: #2e7d32; }
        .alert-aviso { background: rgba(255,152,0,0.1); border: 1px solid rgba(255,152,0,0.3); color: #e65100; }

        .search-bar { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 10px 16px; display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .search-bar .filter-icon { color: #4CAF50; font-size: 16px; }
        .search-bar input { flex: 1; border: none; outline: none; font-size: 14px; font-family: 'Inter', sans-serif; color: #333; background: transparent; }
        .search-bar input::placeholder { color: #bbb; }
        .btn-search { background: none; border: none; cursor: pointer; font-size: 18px; color: #4CAF50; }

        .calendar-wrapper { position: relative; }
        .btn-calendar { color: #4CAF50; font-size: 16px; cursor: pointer; border: 1px solid #4CAF50; border-radius: 4px; padding: 5px 8px; background: white; display: flex; align-items: center; transition: all 0.2s; }
        .btn-calendar:hover { background: rgba(76,175,80,0.05); }

        .calendar-dropdown { position: absolute; top: calc(100% + 8px); right: 0; background: #fff; border: 1px solid #e0e0e0; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.12); width: 300px; z-index: 300; display: none; padding: 16px; }
        .calendar-dropdown.show { display: block; }

        .cal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .cal-header select { border: 1px solid #e0e0e0; border-radius: 6px; padding: 5px 8px; font-size: 13px; font-family: 'Inter', sans-serif; color: #333; outline: none; cursor: pointer; }
        .cal-nav { background: none; border: 1px solid #e0e0e0; border-radius: 6px; width: 28px; height: 28px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }
        .cal-nav:hover { background: #f5f5f5; }

        .cal-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; margin-bottom: 4px; }
        .cal-weekday { text-align: center; font-size: 11px; font-weight: 700; color: #bbb; padding: 4px 0; }
        .cal-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; }
        .cal-day { text-align: center; padding: 6px 2px; font-size: 13px; border-radius: 6px; cursor: pointer; color: #444; transition: all 0.2s; }
        .cal-day:hover { background: rgba(76,175,80,0.1); color: #4CAF50; }
        .cal-day.empty { cursor: default; pointer-events: none; }
        .cal-day.hoje { font-weight: 700; color: #4CAF50; }
        .cal-day.selecionado { background: #4CAF50 !important; color: white !important; }

        .cal-footer { display: flex; justify-content: space-between; margin-top: 12px; padding-top: 12px; border-top: 1px solid #f0f0f0; }
        .cal-btn { padding: 7px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.2s; }
        .cal-btn-limpar { background: transparent; border: 1px solid #ddd; color: #888; }
        .cal-btn-limpar:hover { border-color: #aaa; color: #555; }
        .cal-btn-aplicar { background: #4CAF50; border: none; color: white; }
        .cal-btn-aplicar:hover { background: #2e7d32; }

        .search-tags { display: flex; align-items: center; gap: 8px; margin-bottom: 20px; font-size: 13px; color: #666; flex-wrap: wrap; }
        .search-tag { display: flex; align-items: center; gap: 6px; background: #f0f0f0; border-radius: 20px; padding: 4px 12px; font-size: 12px; color: #555; }
        .search-tag a { color: #999; text-decoration: none; font-size: 14px; }
        .search-tag a:hover { color: #e53935; }
        .limpar { color: #4CAF50; font-size: 12px; font-weight: 600; text-decoration: none; }
        .limpar:hover { text-decoration: underline; }

        .table-container { background: #fff; border: 1px solid #e8e8e8; border-radius: 12px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead th { text-align: left; font-size: 12px; color: #999; font-weight: 600; padding: 14px 16px; border-bottom: 1px solid #f0f0f0; background: #fafafa; }
        tbody tr { border-bottom: 1px solid #f5f5f5; transition: background 0.2s; }
        tbody tr:hover { background: #fafffe; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr.selecionado { background: #e8f4fd !important; }
        tbody td { padding: 12px 16px; font-size: 14px; color: #444; vertical-align: middle; }

        .checkbox-col { width: 40px; display: none; }
        .checkbox-col.visivel { display: table-cell; }
        .check-produto { width: 20px; height: 20px; accent-color: #4f8ef7; cursor: pointer; display: none; }
        .check-produto.visivel { display: block; }

        .img-box { width: 48px; height: 48px; border: 1px solid #e0e0e0; border-radius: 6px; display: flex; align-items: center; justify-content: center; background: #f9f9f9; color: #ccc; font-size: 20px; }
        .prod-nome { font-weight: 600; color: #333; display: flex; align-items: center; gap: 6px; }
        .copy-icon { color: #ccc; font-size: 12px; cursor: pointer; }
        .copy-icon:hover { color: #4f8ef7; }
        .codigo-cell { display: flex; align-items: center; gap: 6px; color: #666; }
        .preco-cell { color: #4CAF50; font-weight: 600; display: flex; align-items: center; gap: 4px; }

        .acoes { display: flex; align-items: center; gap: 6px; position: relative; }
        .acao-btn { width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 6px; cursor: pointer; font-size: 16px; transition: all 0.2s; border: none; background: none; }
        .acao-btn:hover { background: #f5f5f5; }
        .menu-btn { color: #bbb; font-size: 20px; cursor: pointer; padding: 4px 8px; border-radius: 4px; user-select: none; }
        .menu-btn:hover { background: #f5f5f5; color: #666; }

        .menu-dropdown { position: absolute; right: 0; top: 36px; background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,0.1); min-width: 190px; z-index: 50; overflow: hidden; display: none; }
        .menu-dropdown.show { display: block; }
        .menu-dropdown a { display: flex; align-items: center; gap: 10px; padding: 12px 16px; font-size: 14px; color: #444; text-decoration: none; transition: all 0.2s; }
        .menu-dropdown a:hover { background: #f8f9ff; color: #4f8ef7; }

        .empty-state { padding: 80px 40px; text-align: center; }
        .empty-title { font-size: 18px; font-weight: 700; color: #4CAF50; margin-bottom: 8px; }
        .empty-desc { font-size: 14px; color: #aaa; margin-bottom: 28px; }
        .btn-incluir { display: inline-flex; align-items: center; gap: 8px; padding: 13px 36px; background: linear-gradient(135deg, #4CAF50, #2e7d32); color: white; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
        .btn-incluir:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(76,175,80,0.4); }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-logo"><span>Nexus</span> Stock</div>
    <a href="index.php" style="font-size:13px; color:#888; text-decoration:none;">← Voltar</a>
</div>

<div class="page">

    <?php if (isset($_GET['sucesso'])): ?>
    <div class="alert alert-sucesso">✅ Produto cadastrado com sucesso!</div>
    <?php endif; ?>
    <?php if (isset($_GET['excluido'])): ?>
    <div class="alert alert-sucesso">🗑️ Produto(s) excluído(s) com sucesso!</div>
    <?php endif; ?>
    <?php if (isset($_GET['editado'])): ?>
    <div class="alert alert-sucesso">✏️ Produto atualizado com sucesso!</div>
    <?php endif; ?>

    <div id="aviso-selecao" class="alert alert-aviso" style="display:none;">
        ⚠️ Selecione ao menos um produto para excluir!
    </div>

    <form method="POST" action="" id="form-excluir">
        <input type="hidden" name="excluir" value="1">

        <div class="page-header">
            <h1 class="page-title">Produtos</h1>
            <div class="header-actions">
                <a href="cadastrar_produto.php" class="btn-novo">+ Novo Produto</a>
                <button type="button" class="btn-lixeira" id="btn-lixeira" onclick="ativarModoExclusao()">🗑️</button>
                <button type="button" class="btn-cancelar-sel" id="btn-cancelar-sel" onclick="cancelarExclusao()">Cancelar</button>
                <button type="button" class="btn-excluir" id="btn-excluir" onclick="confirmarExclusao()">Excluir</button>
            </div>
        </div>

        <div class="search-bar">
            <span class="filter-icon">▼</span>
            <input type="text" id="campo-busca" placeholder="Pesquisar por nome ou SKU" value="<?= htmlspecialchars($busca) ?>" onkeyup="pesquisar()">
            <button type="button" class="btn-search" onclick="pesquisar()">🔍</button>
            <div class="calendar-wrapper">
                <button type="button" class="btn-calendar" onclick="toggleCalendario()">📅</button>
                <div class="calendar-dropdown" id="calendar-dropdown">
                    <div class="cal-header">
                        <button type="button" class="cal-nav" onclick="mudarMes(-1)">‹</button>
                        <div style="display:flex; gap:6px;">
                            <select id="sel-mes" onchange="renderCalendario()">
                                <option value="0">Janeiro</option><option value="1">Fevereiro</option>
                                <option value="2">Março</option><option value="3">Abril</option>
                                <option value="4">Maio</option><option value="5">Junho</option>
                                <option value="6">Julho</option><option value="7">Agosto</option>
                                <option value="8">Setembro</option><option value="9">Outubro</option>
                                <option value="10">Novembro</option><option value="11">Dezembro</option>
                            </select>
                            <select id="sel-ano" onchange="renderCalendario()">
                                <?php for ($y = date('Y'); $y >= 2000; $y--): ?>
                                <option value="<?= $y ?>" <?= $y == date('Y') ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <button type="button" class="cal-nav" onclick="mudarMes(1)">›</button>
                    </div>
                    <div class="cal-weekdays">
                        <div class="cal-weekday">Dom</div><div class="cal-weekday">Seg</div>
                        <div class="cal-weekday">Ter</div><div class="cal-weekday">Qua</div>
                        <div class="cal-weekday">Qui</div><div class="cal-weekday">Sex</div>
                        <div class="cal-weekday">Sáb</div>
                    </div>
                    <div class="cal-days" id="cal-days"></div>
                    <div class="cal-footer">
                        <button type="button" class="cal-btn cal-btn-limpar" onclick="limparData()">Limpar</button>
                        <button type="button" class="cal-btn cal-btn-aplicar" onclick="aplicarData()">Aplicar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="search-tags">
            <span>Situação:</span>
            <span class="search-tag">Últimos Incluídos <a href="produtos.php">×</a></span>
            <?php if (!empty($busca)): ?>
            <span class="search-tag">"<?= htmlspecialchars($busca) ?>" <a href="produtos.php">×</a></span>
            <?php endif; ?>
            <?php if (!empty($data_filtro)): ?>
            <span class="search-tag">📅 <?= date('d/m/Y', strtotime($data_filtro)) ?> <a href="produtos.php">×</a></span>
            <?php endif; ?>
            <a href="produtos.php" class="limpar">Limpar</a>
        </div>

        <?php if (empty($produtos)): ?>
        <div class="table-container">
            <div class="empty-state">
                <div style="font-size:60px; margin-bottom:16px;">📋</div>
                <p class="empty-title">Nenhum item registrado</p>
                <p class="empty-desc">Ainda não existem cadastros no seu sistema, comece agora mesmo</p>
                <a href="cadastrar_produto.php" class="btn-incluir">+ Cadastrar Produto</a>
            </div>
        </div>
        <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th class="checkbox-col" id="th-check"></th>
                        <th>Imagem</th>
                        <th>Descrição</th>
                        <th>Código / SKU</th>
                        <th>Unidade</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="tabela-body">
                    <?php foreach ($produtos as $p): ?>
                    <tr id="row-<?= $p['id'] ?>" data-nome="<?= strtolower(htmlspecialchars($p['nome'])) ?>" data-codigo="<?= strtolower(htmlspecialchars($p['codigo'] ?? '')) ?>">
                        <td class="checkbox-col">
                            <input type="checkbox" class="check-produto" name="selecionados[]" value="<?= $p['id'] ?>" id="check-<?= $p['id'] ?>" onchange="marcarLinha(<?= $p['id'] ?>)">
                        </td>
                        <td><div class="img-box">🖼</div></td>
                        <td>
                            <div class="prod-nome">
                                <?= htmlspecialchars($p['nome']) ?>
                                <span class="copy-icon" onclick="copiar('<?= htmlspecialchars($p['nome']) ?>')">📋</span>
                            </div>
                        </td>
                        <td>
                            <div class="codigo-cell">
                                <?= htmlspecialchars($p['codigo'] ?? '-') ?>
                                <span class="copy-icon" onclick="copiar('<?= htmlspecialchars($p['codigo'] ?? '') ?>')">📋</span>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['unidade'] ?? 'un') ?></td>
                        <td><div class="preco-cell">✏️ R$ <?= number_format($p['preco_venda'], 2, ',', '.') ?></div></td>
                        <td><?= number_format($p['quantidade_atual'], 2, ',', '.') ?></td>
                        <td>
                            <div class="acoes">
                                <span class="acao-btn" title="Vender">🛒</span>
                                <span class="acao-btn" title="Estoque">📦</span>
                                <span class="menu-btn" onclick="toggleMenu(<?= $p['id'] ?>)">⋮</span>
                                <div class="menu-dropdown" id="menu-<?= $p['id'] ?>">
                                    <a href="cadastrar_produto.php?id=<?= $p['id'] ?>">✏️ Editar</a>
                                    <a href="etiqueta_produto.php?id=<?= $p['id'] ?>" target="_blank">🏷️ Imprimir Etiqueta</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
    // PESQUISA
    function pesquisar() {
        const busca = document.getElementById('campo-busca').value.toLowerCase();
        document.querySelectorAll('#tabela-body tr').forEach(tr => {
            const nome = tr.dataset.nome || '';
            const codigo = tr.dataset.codigo || '';
            tr.style.display = (nome.includes(busca) || codigo.includes(busca)) ? '' : 'none';
        });
    }

    // COPIAR
    function copiar(texto) {
        navigator.clipboard.writeText(texto);
    }

    // MENU TRÊS PONTINHOS
    function toggleMenu(id) {
        document.querySelectorAll('.menu-dropdown').forEach(m => {
            if (m.id !== 'menu-' + id) m.classList.remove('show');
        });
        document.getElementById('menu-' + id).classList.toggle('show');
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.acoes')) {
            document.querySelectorAll('.menu-dropdown').forEach(m => m.classList.remove('show'));
        }
        if (!e.target.closest('.calendar-wrapper')) {
            document.getElementById('calendar-dropdown').classList.remove('show');
        }
    });

    // CALENDÁRIO
    let dataSelecionada = null;
    const hoje = new Date();
    let calMes = hoje.getMonth();
    let calAno = hoje.getFullYear();

    function toggleCalendario() {
        const dd = document.getElementById('calendar-dropdown');
        dd.classList.toggle('show');
        if (dd.classList.contains('show')) renderCalendario();
    }

    function renderCalendario() {
        calMes = parseInt(document.getElementById('sel-mes').value);
        calAno = parseInt(document.getElementById('sel-ano').value);
        const primeiroDia = new Date(calAno, calMes, 1).getDay();
        const diasNoMes = new Date(calAno, calMes + 1, 0).getDate();
        let html = '';
        for (let i = 0; i < primeiroDia; i++) html += '<div class="cal-day empty"></div>';
        for (let d = 1; d <= diasNoMes; d++) {
            const dataStr = calAno + '-' + String(calMes + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            let cls = 'cal-day';
            if (d === hoje.getDate() && calMes === hoje.getMonth() && calAno === hoje.getFullYear()) cls += ' hoje';
            if (dataSelecionada === dataStr) cls += ' selecionado';
            html += `<div class="${cls}" onclick="selecionarDia('${dataStr}')">${d}</div>`;
        }
        document.getElementById('cal-days').innerHTML = html;
        document.getElementById('sel-mes').value = calMes;
        document.getElementById('sel-ano').value = calAno;
    }

    function mudarMes(dir) {
        calMes += dir;
        if (calMes > 11) { calMes = 0; calAno++; }
        if (calMes < 0) { calMes = 11; calAno--; }
        if (calAno < 2000) calAno = 2000;
        document.getElementById('sel-mes').value = calMes;
        document.getElementById('sel-ano').value = calAno;
        renderCalendario();
    }

    function selecionarDia(data) { dataSelecionada = data; renderCalendario(); }
    function aplicarData() {
        if (dataSelecionada) window.location.href = 'produtos.php?data_filtro=' + dataSelecionada;
        document.getElementById('calendar-dropdown').classList.remove('show');
    }
    function limparData() { dataSelecionada = null; window.location.href = 'produtos.php'; }

    <?php if (!empty($data_filtro)): ?>
    dataSelecionada = '<?= $data_filtro ?>';
    <?php endif; ?>

    // EXCLUSÃO
    function ativarModoExclusao() {
        document.getElementById('btn-lixeira').style.display = 'none';
        document.getElementById('btn-excluir').style.display = 'inline-block';
        document.getElementById('btn-cancelar-sel').style.display = 'inline-block';
        document.querySelectorAll('.checkbox-col').forEach(el => el.classList.add('visivel'));
        document.querySelectorAll('.check-produto').forEach(el => el.classList.add('visivel'));
    }

    function cancelarExclusao() {
        document.getElementById('btn-lixeira').style.display = 'flex';
        document.getElementById('btn-excluir').style.display = 'none';
        document.getElementById('btn-cancelar-sel').style.display = 'none';
        document.getElementById('aviso-selecao').style.display = 'none';
        document.querySelectorAll('.checkbox-col').forEach(el => el.classList.remove('visivel'));
        document.querySelectorAll('.check-produto').forEach(el => { el.classList.remove('visivel'); el.checked = false; });
        document.querySelectorAll('tbody tr').forEach(tr => tr.classList.remove('selecionado'));
    }

    function marcarLinha(id) {
        const check = document.getElementById('check-' + id);
        document.getElementById('row-' + id).classList.toggle('selecionado', check.checked);
    }

    function confirmarExclusao() {
        const sel = document.querySelectorAll('.check-produto:checked');
        if (sel.length === 0) {
            document.getElementById('aviso-selecao').style.display = 'block';
            setTimeout(() => document.getElementById('aviso-selecao').style.display = 'none', 3000);
            return;
        }
        if (confirm('Deseja excluir ' + sel.length + ' produto(s) permanentemente?')) {
            document.getElementById('form-excluir').submit();
        }
    }
</script>
</body>
</html>
