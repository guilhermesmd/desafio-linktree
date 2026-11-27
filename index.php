<?php
session_start();
require_once "conexao.php";

$ADMIN_USER = "admin";
$ADMIN_PASS_HASH = password_hash("unidavi", PASSWORD_DEFAULT);

$mensagem = "";
$linkParaEditar = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "login") {
    $usuario = trim($_POST["usuario"] ?? "");
    $senha = $_POST["senha"] ?? "";

    if ($usuario === $ADMIN_USER && password_verify($senha, $ADMIN_PASS_HASH)) {
        $_SESSION["admin_logado"] = true;
        $_SESSION["admin_usuario"] = $usuario;
        $mensagem = "Login efetuado com sucesso!";
    } else {
        $mensagem = "Usuário ou senha inválidos.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "logout") {
    session_unset();
    session_destroy();
    session_start();
    $mensagem = "Sessão encerrada.";
}

$isAdmin = !empty($_SESSION["admin_logado"]);

$acoesProtegidas = ["inserir", "excluir", "preparar_edicao", "atualizar"];
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && in_array($_POST["acao"], $acoesProtegidas, true)) {
    if (!$isAdmin) {
        $mensagem = "Acesso negado: faça login como administrador para realizar esta ação.";
        $_POST["acao"] = "";
    }
}

if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "inserir") {
    $url = trim($_POST["url"] ?? "");
    $nome = trim($_POST["nome"] ?? "");
    $apelido = trim($_POST["apelido"] ?? "");

    if ($url !== "" && $nome !== "" && $apelido !== "") {
        $stmt = $conn->prepare("INSERT INTO links (URL, nome, apelido) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $url, $nome, $apelido);

        if ($stmt->execute()) {
            $mensagem = "Link cadastrado com sucesso!";
        } else {
            $mensagem = "Erro ao cadastrar (verifique se a URL já existe): " . $conn->error;
        }
        $stmt->close();
    } else {
        $mensagem = "Preencha URL, nome e apelido.";
    }
}

if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "excluir") {
    $urlExcluir = $_POST["url_original"] ?? "";

    if ($urlExcluir !== "") {
        $stmt = $conn->prepare("DELETE FROM links WHERE URL = ?");
        $stmt->bind_param("s", $urlExcluir);

        if ($stmt->execute()) {
            $mensagem = "Link excluído com sucesso!";
        } else {
            $mensagem = "Erro ao excluir: " . $conn->error;
        }
        $stmt->close();
    }
}

if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "preparar_edicao") {
    $urlEditar = $_POST["url_original"] ?? "";

    if ($urlEditar !== "") {
        $stmt = $conn->prepare("SELECT URL, nome, apelido FROM links WHERE URL = ?");
        $stmt->bind_param("s", $urlEditar);
        $stmt->execute();
        $resEditar = $stmt->get_result();
        $linkParaEditar = $resEditar->fetch_assoc();
        $stmt->close();
    }
}

if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["acao"]) && $_POST["acao"] === "atualizar") {
    $urlOriginal = $_POST["url_original"] ?? "";
    $novaUrl = trim($_POST["url"] ?? "");
    $novoNome = trim($_POST["nome"] ?? "");
    $novoApelido = trim($_POST["apelido"] ?? "");

    if ($urlOriginal !== "" && $novaUrl !== "" && $novoNome !== "" && $novoApelido !== "") {
        $stmt = $conn->prepare("UPDATE links SET URL = ?, nome = ?, apelido = ? WHERE URL = ?");
        $stmt->bind_param("ssss", $novaUrl, $novoNome, $novoApelido, $urlOriginal);

        if ($stmt->execute()) {
            $mensagem = "Link atualizado com sucesso!";
        } else {
            $mensagem = "Erro ao atualizar (verifique se a nova URL já está em uso): " . $conn->error;
        }
        $stmt->close();
    } else {
        $mensagem = "Preencha todos os campos para alterar.";
    }
}

$apelidoFiltro = trim($_GET["a"] ?? "");

if ($apelidoFiltro !== "") {
    $stmt = $conn->prepare("SELECT URL, nome, apelido FROM links WHERE apelido = ?");
    $stmt->bind_param("s", $apelidoFiltro);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $resultado = $conn->query("SELECT URL, nome, apelido FROM links");
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Desafio Linktree</title>
</head>
<body>
    <h1>Linktree <?php if ($apelidoFiltro !== "") echo "- @" . htmlspecialchars($apelidoFiltro); ?></h1>

    <?php if ($isAdmin): ?>
        <p>
            Logado como <strong><?php echo htmlspecialchars($_SESSION["admin_usuario"]); ?></strong>
            <form method="POST" action="" style="display:inline;">
                <input type="hidden" name="acao" value="logout">
                <button type="submit">Sair</button>
            </form>
        </p>
    <?php else: ?>
        <details>
            <summary>Área do Administrador (Login)</summary>
            <form method="POST" action="">
                <input type="hidden" name="acao" value="login">
                <div>
                    <label>Usuário:</label><br>
                    <input type="text" name="usuario" required>
                </div><br>
                <div>
                    <label>Senha:</label><br>
                    <input type="password" name="senha" required>
                </div><br>
                <button type="submit">Entrar</button>
            </form>
        </details>
    <?php endif; ?>

    <?php if ($mensagem !== ""): ?>
        <p><strong><?php echo htmlspecialchars($mensagem); ?></strong></p>
    <?php endif; ?>

    <hr>

    <h2>Links</h2>
    <?php if ($resultado && $resultado->num_rows > 0): ?>
        <ul>
            <?php while ($row = $resultado->fetch_assoc()): ?>
                <li>
                    <a href="<?php echo htmlspecialchars($row["URL"]); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo htmlspecialchars($row["nome"]); ?>
                    </a>
                    <small>(apelido: <?php echo htmlspecialchars($row["apelido"]); ?>)</small>

                    <?php if ($isAdmin): ?>
                        <form method="POST" action="" style="display:inline;">
                            <input type="hidden" name="acao" value="preparar_edicao">
                            <input type="hidden" name="url_original" value="<?php echo htmlspecialchars($row["URL"]); ?>">
                            <button type="submit">Alterar</button>
                        </form>

                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Excluir este link?');">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="url_original" value="<?php echo htmlspecialchars($row["URL"]); ?>">
                            <button type="submit">Excluir</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p>Nenhum link encontrado.</p>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <hr>
        <?php if ($linkParaEditar): ?>
            <h2>Alterar link</h2>
            <form method="POST" action="">
                <input type="hidden" name="acao" value="atualizar">
                <input type="hidden" name="url_original" value="<?php echo htmlspecialchars($linkParaEditar["URL"]); ?>">
                <div>
                    <label>URL:</label><br>
                    <input type="url" name="url" value="<?php echo htmlspecialchars($linkParaEditar["URL"]); ?>" required>
                </div><br>
                <div>
                    <label>Nome:</label><br>
                    <input type="text" name="nome" maxlength="50" value="<?php echo htmlspecialchars($linkParaEditar["nome"]); ?>" required>
                </div><br>
                <div>
                    <label>Apelido:</label><br>
                    <input type="text" name="apelido" maxlength="50" value="<?php echo htmlspecialchars($linkParaEditar["apelido"]); ?>" required>
                </div><br>
                <button type="submit">Salvar Alterações</button>
                <a href="index.php">Cancelar</a>
            </form>
        <?php else: ?>
            <h2>Adicionar novo link</h2>
            <form method="POST" action="">
                <input type="hidden" name="acao" value="inserir">
                <div>
                    <label>URL:</label><br>
                    <input type="url" name="url" placeholder="https://exemplo.com" required>
                </div><br>
                <div>
                    <label>Nome:</label><br>
                    <input type="text" name="nome" maxlength="50" placeholder="Ex: Portfólio" required>
                </div><br>
                <div>
                    <label>Apelido:</label><br>
                    <input type="text" name="apelido" maxlength="50" placeholder="Ex: fulano" required>
                </div><br>
                <button type="submit">Salvar Link</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>