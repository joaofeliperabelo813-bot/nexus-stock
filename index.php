<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require 'db.php';

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
$inicial = strtoupper(substr($usuario['nome'], 0, 1));

// CONTAGENS
$total_produtos = $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn();
$total_fornecedores = $pdo->query("SELECT COUNT(*) FROM fornecedores")->fetchColumn();
$total_vendas = 0;
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Nexus Stock - Dashboard</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body { font-family: 'Inter', sans-serif; background: #f5f5f5; min-height: 100vh; }

        body::before { content: ''; position: fixed; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(ellipse at center, #e0e0e0 0%, #ffffff 60%); animation: rotate 20s linear infinite; z-index: 0; }
        @keyframes rotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        /* TOPBAR */
        .topbar { position: fixed; top: 0; left: 0; right: 0; z-index: 100; background: #ffffff; border-bottom: 1px solid #e8e8e8; box-shadow: 0 2px 12px rgba(0,0,0,0.06); padding: 16px 32px; display: flex; align-items: center; justify-content: space-between; }
        .topbar-left { display: flex; align-items: center; gap: 16px; }
        .topbar-avatar { width: 52px; height: 52px; background: linear-gradient(135deg, #4f8ef7, #1a5fd4); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 700; color: white; box-shadow: 0 4px 12px rgba(79,142,247,0.3); flex-shrink: 0; }
        .topbar-info { display: flex; flex-direction: column; gap: 4px; }
        .topbar-nome-linha { display: flex; align-items: center; gap: 12px; }
        .topbar-nome { font-size: 18px; font-weight: 700; color: #222; }
        .topbar-email { font-size: 15px; color: #888; }
        .topbar-badge { display: inline-block; padding: 3px 12px; background: rgba(79,142,247,0.1); color: #4f8ef7; border-radius: 20px; font-size: 11px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; }
        .topbar-logo { font-size: 16px; font-weight: 700; letter-spacing: 4px; color: #222; }
        .topbar-logo span { color: #4f8ef7; }
        .topbar-right { display: flex; align-items: center; gap: 16px; }

        .btn-sair { padding: 3px 14px; border: 1px solid rgba(255,80,80,0.4); border-radius: 20px; font-size: 11px; font-weight: 600; letter-spacing: 2px; color: #e53935; text-decoration: none; text-transform: uppercase; transition: all 0.2s; }
        .btn-sair:hover { background: rgba(255,80,80,0.07); border-color: rgba(255,80,80,0.6); }

        /* NAVBAR */
        .navbar { position: fixed; top: 85px; left: 0; right: 0; z-index: 99; background: #ffffff; border-bottom: 1px solid #f0f0f0; padding: 0 32px; display: flex; align-items: center; gap: 4px; }
        .nav-item { position: relative; }
        .nav-btn { display: flex; align-items: center; gap: 6px; padding: 16px 20px; background: transparent; border: none; cursor: pointer; font-family: 'Inter', sans-serif; font-size: 14px; font-weight: 600; color: #555; letter-spacing: 1px; transition: all 0.2s; border-bottom: 2px solid transparent; }
        .nav-btn:hover { color: #4f8ef7; }
        .nav-btn.active { color: #4f8ef7; border-bottom: 2px solid #4f8ef7; }
        .arrow { font-size: 10px; transition: transform 0.3s; display: inline-block; }
        .nav-btn.active .arrow { transform: rotate(180deg); }

        .dropdown { position: absolute; top: calc(100% + 8px); left: 0; background: #ffffff; border: 1px solid #e8e8e8; border-radius: 12px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); min-width: 220px; overflow: hidden; opacity: 0; transform: translateY(-10px) scale(0.97); pointer-events: none; transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1); }
        .dropdown.show { opacity: 1; transform: translateY(0) scale(1); pointer-events: all; }
        .dropdown-header { padding: 12px 16px; font-size: 10px; font-weight: 700; color: #bbb; letter-spacing: 2px; text-transform: uppercase; border-bottom: 1px solid #f5f5f5; }
        .dropdown a { display: flex; align-items: center; padding: 12px 16px; font-size: 14px; color: #444; text-decoration: none; transition: all 0.2s; }
        .dropdown a:hover { background: #f8f9ff; color: #4f8ef7; padding-left: 22px; }

        /* CONTEÚDO */
        .content { position: relative; z-index: 1; padding: 160px 32px 32px; max-width: 1300px; margin: 0 auto; }

        /* CARDS CONTAGEM */
        .count-cards { display: flex; flex-direction: row; gap: 16px; margin-bottom: 28px; }

	.count-card { background: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 16px 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: all 0.2s; text-decoration: none; flex: 1; }
        .count-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(79,142,247,0.15); border-color: #4f8ef7; }

        .count-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .count-icon.blue { background: rgba(79,142,247,0.1); }
        .count-icon.green { background: rgba(76,175,80,0.1); }
        .count-icon.orange { background: rgba(255,152,0,0.1); }

        .count-info { flex: 1; }
        .count-label { font-size: 12px; color: #999; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; }
        .count-number { font-size: 24px; font-weight: 700; color: #222; margin-top: 2px; }

        /* DASHBOARD */
        .dashboard { display: flex; flex-direction: column; gap: 20px; }

        /* CARDS FINANCEIROS */
        .fin-cards { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }

        .fin-card { background: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-top: 4px solid #4f8ef7; }
        .fin-card-label { font-size: 12px; font-weight: 700; color: #4f8ef7; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 8px; }
        .fin-card-value { font-size: 28px; font-weight: 700; color: #222; margin-bottom: 4px; }
        .fin-card-sub { font-size: 13px; color: #aaa; }

        /* GRÁFICOS */
        .charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .chart-card { background: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .chart-title { font-size: 14px; font-weight: 700; color: #333; margin-bottom: 16px; }

        /* TABELA CATEGORIAS */
        .table-card { background: #ffffff; border: 1px solid #e0e0e0; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); overflow-x: auto; }
        .table-card table { width: 100%; border-collapse: collapse; }
        .table-card thead th { text-align: left; font-size: 12px; color: #999; font-weight: 700; padding: 10px 14px; border-bottom: 2px solid #f0f0f0; letter-spacing: 1px; }
        .table-card tbody td { padding: 10px 14px; font-size: 13px; color: #444; border-bottom: 1px solid #f5f5f5; }
        .table-card tbody tr:last-child td { font-weight: 700; color: #222; border-top: 2px solid #e0e0e0; border-bottom: none; }
        .table-card tbody tr:hover:not(:last-child) { background: #f8f9ff; }

        .cat-dot { width: 10px; height: 10px; border-radius: 2px; display: inline-block; margin-right: 6px; }
    </style>
</head>
<body>

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <div class="topbar-avatar"><?= $inicial ?></div>
            <div class="topbar-info">
                <div class="topbar-nome-linha">
                    <span class="topbar-nome"><?= htmlspecialchars($usuario['nome']) ?></span>
                    <span class="topbar-email"><?= htmlspecialchars($usuario['email']) ?></span>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <span class="topbar-badge"><?= $usuario['perfil'] ?></span>
                    <a href="logout.php" class="btn-sair">Sair</a>
                </div>
            </div>
        </div>
        <div class="topbar-logo"><span>Nexus</span> Stock</div>
    </div>

    <!-- NAVBAR -->
    <div class="navbar">
        <div class="nav-item">
            <button class="nav-btn" onclick="toggle('estoque')">Estoque <span class="arrow">▼</span></button>
            <div class="dropdown" id="dropdown-estoque">
                <div class="dropdown-header">Estoque</div>
                <a href="produtos.php">Ver Produtos</a>
                <a href="cadastrar_produto.php">Adicionar Produto</a>
                <a href="#">Movimentações</a>
                <a href="#">Estoque Baixo</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="nav-btn" onclick="toggle('cadastro')">Cadastro <span class="arrow">▼</span></button>
            <div class="dropdown" id="dropdown-cadastro">
                <div class="dropdown-header">Cadastro</div>
                <a href="produtos.php">Produtos</a>
                <a href="cadastrar_fornecedor.php">Clientes e Fornecedores</a>
                <a href="#">Vendedores</a>
                <a href="#">Funcionários</a>
                <a href="#">Contas Financeiras</a>
                <a href="#">Categorias Financeiras</a>
                <a href="#">Formas de Pagamento</a>
            </div>
        </div>

        <div class="nav-item">
            <button class="nav-btn" onclick="toggle('vendas')">Vendas <span class="arrow">▼</span></button>
            <div class="dropdown" id="dropdown-vendas">
                <div class="dropdown-header">Vendas</div>
                <a href="#">Nova Venda</a>
                <a href="#">Histórico</a>
                <a href="#">Relatórios</a>
            </div>
        </div>
    </div>

    <!-- CONTEÚDO -->
    <div class="content">

        <!-- CARDS CONTAGEM -->
        <div class="count-cards">
            <a href="produtos.php" class="count-card">
                <div class="count-icon blue">📦</div>
                <div class="count-info">
                    <div class="count-label">Produtos</div>
                    <div class="count-number"><?= $total_produtos ?></div>
                </div>
            </a>
            <a href="cadastrar_fornecedor.php" class="count-card">
                <div class="count-icon green">🏭</div>
                <div class="count-info">
                    <div class="count-label">Fornecedores</div>
                    <div class="count-number"><?= $total_fornecedores ?></div>
                </div>
            </a>
            <a href="#" class="count-card">
                <div class="count-icon orange">🛒</div>
                <div class="count-info">
                    <div class="count-label">Vendas</div>
                    <div class="count-number"><?= $total_vendas ?></div>
                </div>
            </a>
        </div>

        <!-- DASHBOARD FINANCEIRO -->
        <div class="dashboard">

            <!-- CARDS FINANCEIROS -->
            <div class="fin-cards">
                <div class="fin-card">
                    <div class="fin-card-label">Entradas (R$)</div>
                    <div class="fin-card-value">R$ 0,00</div>
                    <div class="fin-card-sub">Unidades 0</div>
                </div>
                <div class="fin-card">
                    <div class="fin-card-label">Saídas (R$)</div>
                    <div class="fin-card-value">R$ 0,00</div>
                    <div class="fin-card-sub">Unidades 0</div>
                </div>
                <div class="fin-card">
                    <div class="fin-card-label">Estoque (R$)</div>
                    <div class="fin-card-value">R$ 0,00</div>
                    <div class="fin-card-sub">Unidades 0</div>
                </div>
            </div>

            <!-- GRÁFICO BARRAS + TRIMESTRE -->
            <div class="charts-row">
                <div class="chart-card">
                    <div class="chart-title">Estoque (R$) por Mês</div>
                    <canvas id="chartMes" height="120"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-title">Giro de Estoque por Trimestre</div>
                    <canvas id="chartTrimestre" height="120"></canvas>
                </div>
            </div>

            <!-- TABELA CATEGORIAS -->
            <div class="table-card">
                <div class="chart-title">Categorias</div>
                <table>
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Entradas (R$)</th>
                            <th>Saídas (R$)</th>
                            <th>Estoque (R$)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $cats_dash = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
                        $cores = ['#4f8ef7','#1a5fd4','#7bb3ff','#a8ceff','#2d4a8a'];
                        foreach ($cats_dash as $i => $cat):
                            $cor = $cores[$i % count($cores)];
                        ?>
                        <tr>
                            <td>
                                <span class="cat-dot" style="background:<?= $cor ?>"></span>
                                <?= htmlspecialchars($cat['nome']) ?>
                            </td>
                            <td>R$ 0,00</td>
                            <td>R$ 0,00</td>
                            <td>R$ 0,00</td>
                        </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td>Total</td>
                            <td>R$ 0,00</td>
                            <td>R$ 0,00</td>
                            <td>R$ 0,00</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
        // NAVBAR DROPDOWNS
        function toggle(menu) {
            const dropdown = document.getElementById('dropdown-' + menu);
            const btn = dropdown.previousElementSibling;
            const isOpen = dropdown.classList.contains('show');
            document.querySelectorAll('.dropdown').forEach(d => d.classList.remove('show'));
            document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
            if (!isOpen) { dropdown.classList.add('show'); btn.classList.add('active'); }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.nav-item')) {
                document.querySelectorAll('.dropdown').forEach(d => d.classList.remove('show'));
                document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
            }
        });

        // GRÁFICO BARRAS - MESES
        const meses = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
        new Chart(document.getElementById('chartMes'), {
            type: 'bar',
            data: {
                labels: meses,
                datasets: [{
                    label: 'Estoque R$',
                    data: [0,0,0,0,0,0,0,0,0,0,0,0],
                    backgroundColor: 'rgba(79,142,247,0.7)',
                    borderColor: '#4f8ef7',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f0f0f0' },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#aaa' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#aaa' }
                    }
                }
            }
        });

        // GRÁFICO LINHA - TRIMESTRE
        new Chart(document.getElementById('chartTrimestre'), {
            type: 'line',
            data: {
                labels: ['Tri 1', 'Tri 2', 'Tri 3', 'Tri 4'],
                datasets: [{
                    label: 'Giro',
                    data: [0, 0, 0, 0],
                    borderColor: '#4f8ef7',
                    backgroundColor: 'rgba(79,142,247,0.1)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#4f8ef7',
                    pointRadius: 5,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f0f0f0' },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#aaa' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#aaa' }
                    }
                }
            }
        });
    </script>

</body>
</html>
