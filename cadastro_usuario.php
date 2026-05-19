<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_perfil'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$sucesso = '';
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $perfil = $_POST['perfil'];

    if (empty($nome) || empty($email) || empty($senha)) {
        $erro = "Preencha todos os campos!";
    } else {
        // Verifica se email já existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $erro = "Este email já está cadastrado!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (?, ?, SHA2(?, 256), ?)");
            $stmt->execute([$nome, $email, $senha, $perfil]);
            $sucesso = "Usuário cadastrado com sucesso!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Usuário - Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0a0f; color: #fff; min-height: 100vh; display: flex; }

        .sidebar {
            width: 240px;
            background: rgba(255,255,255,0.03);
            border-right: 1px solid rgba(255,255,255,0.06);
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            gap: 8px;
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

        .card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 36px;
            max-width: 500px;
        }

        .field { margin-bottom: 20px; }

        .field label {
            display: block;
            font-size: 12px;
            color: #666;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .field input, .field select {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: all 0.3s;
        }

        .field input:focus, .field select:focus {
            border-color: #4f8ef7;
            background: rgba(79,142,247,0.05);
        }

        .field select option { background: #1a1a2e; }

        .btn {
            padding: 13px 28px;
            background: linear-gradient(135deg, #4f8ef7, #1a5fd4);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            letter-spacing: 1px;
        }

        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(79,142,247,0.3); }

        .btn-secondary {
            padding: 13px 28px;
            background: transparent;
            color: #888;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-secondary:hover { color: #fff; border-color: rgba(255,255,255,0.3); }

        .sucesso {
            background: rgba(80,200,120,0.1);
            border: 1px solid rgba(80,200,120,0.3);
            color: #50c878;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .erro {
            background: rgba(255,80,80,0.1);
            border: 1px solid rgba(255,80,80,0.3);
            color: #ff6b6b;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .actions { display: flex; gap: 12px; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo"><span>Nexus</span> Stock</div>
        <a href="index.php">🏠 Dashboard</a>
        <a href="usuarios.php">👥 Usuários</a>
        <a href="cadastro_usuario.php" class="active">➕ Novo Usuário</a>
        <a href="logout.php">🚪 Sair</a>
    </div>

    <div class="main">
        <div class="header">
            <div>
                <h1>Novo Usuário</h1>
                <p>Cadastre um novo usuário no sistema</p>
            </div>
        </div>

        <?php if ($sucesso) echo "<div class='sucesso'>✅ $sucesso</div>"; ?>
        <?php if ($erro) echo "<div class='erro'>⚠️ $erro</div>"; ?>

        <div class="card">
            <form method="POST">
                <div class="field">
                    <label>Nome completo</label>
                    <input type="text" name="nome" placeholder="Ex: João Silva" required>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="joao@email.com" required>
                </div>
                <div class="field">
                    <label>Senha</label>
                    <input type="password" name="senha" placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="field">
                    <label>Perfil</label>
                    <select name="perfil">
                        <option value="operador">Operador</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                <div class="actions">
                    <button type="submit" class="btn">Cadastrar</button>
                    <a href="usuarios.php" class="btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
