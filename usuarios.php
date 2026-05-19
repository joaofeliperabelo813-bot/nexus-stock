<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_perfil'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Ativar ou desativar usuário
if (isset($_GET['toggle'])) {
    $stmt = $pdo->prepare("UPDATE usuarios SET ativo = NOT ativo WHERE id = ?");
    $stmt->execute([$_GET['toggle']]);
    header('Location: usuarios.php');
    exit;
}

$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY criado_em DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Usuários - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0a0f; color: #fff; min-height: 100vh; display: flex; }

        .sidebar {
            width: 240px;
            background: rgba(255,255,255,0.03);
            border-right: 1px solid rgba(255,255,255,0.06);
            padding: 30px 20px;
        }

        .sidebar .logo {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 3px;
            color: #fff;
            margin-bottom: 30px;
            text-align: center;
        }

        .sidebar .logo span { color: #4f8ef7; }

        .sidebar a {
            display: block;
            padding: 10px 14px;
            border-radius: 8px;
            color: #888;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s;
            margin-bottom: 4px;
        }

        .sidebar a:hover, .sidebar a.active {
            background: rgba(79,142,247,0.1);
            color: #4f8ef7;
        }

        .main { flex: 1; padding: 40px; }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 36px;
        }

        .header h1 { font-size: 22px; font-weight: 600; }
        .header p { font-size: 13px; color: #555; margin-top: 4px; }

        .btn {
            padding: 11px 22px;
            background: linear-gradient(135deg, #4f8ef7, #1a5fd4);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
        }

        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(79,142,247,0.3); }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            text-align: left;
            font-size: 11px;
            color: #555;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 12px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        tbody tr {
            border-bottom: 1px solid rgba(255,255,255,0.04);
            transition: background 0.2s;
        }

        tbody tr:hover { background: rgba(255,255,255,0.02); }

        tbody td {
            padding: 14px 16px;
            font-size: 14px;
            color: #ccc;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .badge-admin { background: rgba(79,142,247,0.15); color: #4f8ef7; }
        .badge-operador { background: rgba(255,255,255,0.06); color: #888; }
        .badge-ativo { background: rgba(80,200,120,0.15); color: #50c878; }
        .badge-inativo { background: rgba(255,80,80,0.15); color: #ff6b6b; }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,0.1);
            color: #888;
            transition: all 0.2s;
        }

        .action-btn:hover { color: #fff; border-color: rgba(255,255,255,0.3); }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo"><span>Nexus</span> Stock</div>
        <a href="index.php">🏠 Dashboard</a>
        <a href="usuarios.php" class="active">👥 Usuários</a>
        <a href="cadastro_usuario.php">➕ Novo Usuário</a>
        <a href="logout.php">🚪 Sair</a>
    </div>

    <div class="main">
        <div class="header">
            <div>
                <h1>Usuários</h1>
                <p><?= count($usuarios) ?> usuário(s) cadastrado(s)</p>
            </div>
            <a href="cadastro_usuario.php" class="btn">+ Novo Usuário</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Perfil</th>
                    <th>Status</th>
                    <th>Cadastrado em</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= htmlspecialchars($u['nome']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge badge-<?= $u['perfil'] ?>"><?= strtoupper($u['perfil']) ?></span></td>
                    <td><span class="badge badge-<?= $u['ativo'] ? 'ativo' : 'inativo' ?>"><?= $u['ativo'] ? 'ATIVO' : 'INATIVO' ?></span></td>
                    <td><?= date('d/m/Y', strtotime($u['criado_em'])) ?></td>
                    <td>
                        <a href="?toggle=<?= $u['id'] ?>" class="action-btn">
                            <?= $u['ativo'] ? 'Desativar' : 'Ativar' ?>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
