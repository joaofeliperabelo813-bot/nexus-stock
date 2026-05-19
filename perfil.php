<?php
session_start();
require 'db.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$sucesso = '';
$erro = '';

// Buscar dados atuais
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// Atualizar dados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha_atual = $_POST['senha_atual'];
    $nova_senha = $_POST['nova_senha'];
    $confirma = $_POST['confirma_senha'];

    // Verifica senha atual
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND senha = SHA2(?, 256)");
    $stmt->execute([$_SESSION['usuario_id'], $senha_atual]);

    if (!$stmt->fetch()) {
        $erro = "Senha atual incorreta!";
    } elseif (!empty($nova_senha) && $nova_senha !== $confirma) {
        $erro = "As novas senhas não coincidem!";
    } elseif (!empty($nova_senha) && strlen($nova_senha) < 6) {
        $erro = "A nova senha deve ter no mínimo 6 caracteres!";
    } else {
        // Verifica se email já existe em outro usuário
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['usuario_id']]);

        if ($stmt->fetch()) {
            $erro = "Este email já está em uso!";
        } else {
            if (!empty($nova_senha)) {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ?, senha = SHA2(?, 256) WHERE id = ?");
                $stmt->execute([$nome, $email, $nova_senha, $_SESSION['usuario_id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE usuarios SET nome = ?, email = ? WHERE id = ?");
                $stmt->execute([$nome, $email, $_SESSION['usuario_id']]);
            }
            $_SESSION['usuario_nome'] = $nome;
            $sucesso = "Dados atualizados com sucesso!";

            // Recarrega dados
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
            $stmt->execute([$_SESSION['usuario_id']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Meu Perfil - Nexus Stock</title>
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

        .sidebar .logo { font-size: 18px; font-weight: 700; letter-spacing: 3px; color: #fff; margin-bottom: 30px; text-align: center; }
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

        .sidebar a:hover, .sidebar a.active { background: rgba(79,142,247,0.1); color: #4f8ef7; }

        .main { flex: 1; padding: 40px; }

        .header { margin-bottom: 36px; }
        .header h1 { font-size: 22px; font-weight: 600; }
        .header p { font-size: 13px; color: #555; margin-top: 4px; }

        .avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #4f8ef7, #1a5fd4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 20px;
        }

        .info-badge {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(79,142,247,0.15);
            color: #4f8ef7;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 24px;
        }

        .card {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 36px;
            max-width: 500px;
        }

        .card h3 { font-size: 14px; color: #aaa; margin-bottom: 24px; letter-spacing: 1px; }

        .field { margin-bottom: 18px; }
        .field label { display: block; font-size: 11px; color: #666; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 7px; }
        .field input {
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
        .field input:focus { border-color: #4f8ef7; background: rgba(79,142,247,0.05); }
        .field input::placeholder { color: #444; }

        .divider { border: none; border-top: 1px solid rgba(255,255,255,0.06); margin: 24px 0; }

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

        .sucesso { background: rgba(80,200,120,0.1); border: 1px solid rgba(80,200,120,0.3); color: #50c878; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
        .erro { background: rgba(255,80,80,0.1); border: 1px solid rgba(255,80,80,0.3); color: #ff6b6b; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo"><span>Nexus</span> Stock</div>
        <a href="index.php">🏠 Dashboard</a>
        <a href="perfil.php" class="active">👤 Meu Perfil</a>
        <a href="logout.php">🚪 Sair</a>
    </div>

    <div class="main">
        <div class="header">
            <h1>Meu Perfil</h1>
            <p>Gerencie suas informações pessoais</p>
        </div>

        <div class="avatar">
