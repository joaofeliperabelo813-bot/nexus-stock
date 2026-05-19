<?php
// Copie este arquivo para db.php e preencha com suas credenciais
$host = 'localhost';
$dbname = 'estoque';
$user = 'SEU_USUARIO';
$pass = 'SUA_SENHA';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}
?>
