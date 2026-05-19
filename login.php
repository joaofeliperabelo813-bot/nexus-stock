<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND senha = SHA2(?, 256) AND ativo = 1");
    $stmt->execute([$email, $_POST['senha']]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_perfil'] = $usuario['perfil'];
        header('Location: index.php');
        exit;
    } else {
        $erro = "Email ou senha incorretos!";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Nexus Stock</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(ellipse at center, #e0e0e0 0%, #ffffff 60%);
            animation: rotate 20s linear infinite;
            z-index: 0;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .particles {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            background: #aaaaaa;
            border-radius: 50%;
            animation: float linear infinite;
            opacity: 0.3;
        }

        @keyframes float {
            0% { transform: translateY(100vh) translateX(0); opacity: 0; }
            10% { opacity: 0.3; }
            90% { opacity: 0.3; }
            100% { transform: translateY(-100px) translateX(30px); opacity: 0; }
        }

        .container {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }

        .logo { text-align: center; }

        .logo-icon {
            font-size: 48px;
            margin-bottom: 10px;
            display: block;
            filter: drop-shadow(0 0 10px #aaaaaa);
        }

        .logo h1 {
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 6px;
            color: #222;
            text-transform: uppercase;
        }

        .logo h1 span { color: #4f8ef7; }

        .logo p {
            font-size: 12px;
            color: #999;
            letter-spacing: 3px;
            margin-top: 5px;
            text-transform: uppercase;
        }

        .card {
            background: #ffffff;
            backdrop-filter: blur(20px);
            border: 1px solid #e0e0e0;
            border-radius: 16px;
            padding: 40px 36px;
            width: 380px;
            box-shadow: 0 4px 30px rgba(0,0,0,0.08);
        }

        .card h2 {
            font-size: 16px;
            font-weight: 600;
            color: #888;
            margin-bottom: 28px;
            text-align: center;
            letter-spacing: 1px;
        }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 12px;
            color: #999;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .field input {
            width: 100%;
            padding: 13px 16px;
            background: #f9f9f9;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            color: #333;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s;
            outline: none;
        }

        .field input:focus {
            border-color: #4f8ef7;
            background: #f0f6ff;
            box-shadow: 0 0 0 3px rgba(79, 142, 247, 0.1);
        }

        .field input::placeholder { color: #bbb; }

        .btn {
            width: 100%;
            padding: 14px;
            margin-top: 8px;
            background: linear-gradient(135deg, #4f8ef7, #1a5fd4);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 142, 247, 0.4);
        }

        .btn:active { transform: translateY(0); }

        .erro {
            background: rgba(255, 80, 80, 0.08);
            border: 1px solid rgba(255, 80, 80, 0.3);
            color: #e53935;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            text-align: center;
            margin-bottom: 18px;
        }

        .registro-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #999;
        }

        .registro-link a {
            color: #4f8ef7;
            text-decoration: none;
        }

        .registro-link a:hover { text-decoration: underline; }

        .footer {
            font-size: 11px;
            color: #bbb;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>

    <div class="particles">
        <?php for($i = 0; $i < 30; $i++):
            $left = rand(0, 100);
            $duration = rand(8, 20);
            $delay = rand(0, 15);
            $size = rand(1, 4);
        ?>
        <div class="particle" style="
            left: <?= $left ?>%;
            animation-duration: <?= $duration ?>s;
            animation-delay: <?= $delay ?>s;
            width: <?= $size ?>px;
            height: <?= $size ?>px;
        "></div>
        <?php endfor; ?>
    </div>

    <div class="container">
        <div class="logo">
            <span class="logo-icon">📦</span>
            <h1><span>Nexus</span> Stock</h1>
            <p>Sistema de Controle de Estoque</p>
        </div>

        <div class="card">
            <h2>Acesse sua conta</h2>

            <?php if (isset($erro)) echo "<div class='erro'>⚠️ $erro</div>"; ?>

            <form method="POST">
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="seu@email.com" required>
                </div>
                <div class="field">
                    <label>Senha</label>
                    <input type="password" name="senha" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn">Entrar</button>
            </form>

            <p class="registro-link">Não tem conta? <a href="registro.php">Cadastre-se</a></p>
        </div>

        <p class="footer">© 2024 NEXUS STOCK · Todos os direitos reservados</p>
    </div>

</body>
</html>
