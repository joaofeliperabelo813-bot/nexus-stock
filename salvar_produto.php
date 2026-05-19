<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
require 'db.php';

$id = intval($_GET['id'] ?? 0);
$editando = $id > 0;

$nome = trim($_POST['nome'] ?? '');
$codigo = trim($_POST['codigo'] ?? '');
$preco_venda = !empty($_POST['preco_venda']) ? floatval(str_replace(',', '.', $_POST['preco_venda'])) : 0.00;
$preco_compra = !empty($_POST['preco_custo']) ? floatval(str_replace(',', '.', $_POST['preco_custo'])) : 0.00;
$unidade = !empty($_POST['unidade']) ? $_POST['unidade'] : 'un';
$categoria_id = !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null;
$descricao = $_POST['descricao'] ?? '';
$quantidade_atual = !empty($_POST['quantidade_inicial']) ? intval($_POST['quantidade_inicial']) : 0;
$quantidade_minima = !empty($_POST['quantidade_minima']) ? intval($_POST['quantidade_minima']) : 0;

if (empty($nome)) {
    header('Location: cadastrar_produto.php' . ($editando ? '?id='.$id : '') . '&erro=Nome+obrigatorio');
    exit;
}

if ($editando) {
    $stmt = $pdo->prepare("UPDATE produtos SET nome=?, codigo=?, preco_venda=?, preco_compra=?, unidade=?, categoria_id=?, descricao=?, quantidade_atual=?, quantidade_minima=? WHERE id=?");
    $stmt->execute([$nome, $codigo, $preco_venda, $preco_compra, $unidade, $categoria_id, $descricao, $quantidade_atual, $quantidade_minima, $id]);
    header('Location: produtos.php?editado=1');
} else {
    $stmt = $pdo->prepare("INSERT INTO produtos (nome, codigo, preco_venda, unidade, categoria_id, preco_compra, quantidade_atual, quantidade_minima, descricao, ativo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$nome, $codigo, $preco_venda, $unidade, $categoria_id, $preco_compra, $quantidade_atual, $quantidade_minima, $descricao]);
    header('Location: produtos.php?sucesso=1');
}
exit;
?>
