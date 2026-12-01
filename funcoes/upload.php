<?php
// upload.php: recebe, valida e guarda a fotografia dos pets em uploads/pets.

const FOTO_TAMANHO_MAX = 4 * 1024 * 1024;   // 4 MB

// Devolve o nome do arquivo salvo, ou null se nenhuma foto foi enviada.
// Em caso de problema lança RuntimeException com a mensagem para o usuário.
function salvarFotoPet($arquivo) {
    if (!is_array($arquivo) || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('A foto é muito grande. O limite é de 4 MB.');
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Não foi possível enviar a foto. Tente novamente.');
    }
    if ($arquivo['size'] > FOTO_TAMANHO_MAX) {
        throw new RuntimeException('A foto é muito grande. O limite é de 4 MB.');
    }

    // Descobre o tipo real pelo conteúdo do arquivo (a extensão do nome não é confiável).
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $extensoes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensoes[$mime])) {
        throw new RuntimeException('Formato inválido. Envie uma imagem JPG, PNG ou WEBP.');
    }

    $pasta = getenv('PATA_AMIGA_UPLOAD_DIR') ?: __DIR__ . '/../uploads/pets';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0775, true);
    }

    // Nome aleatório: evita sobrescrever fotos e esconde o nome original.
    $nome = bin2hex(random_bytes(8)) . '.' . $extensoes[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . '/' . $nome)) {
        throw new RuntimeException('Não foi possível salvar a foto no servidor.');
    }
    return $nome;
}

// Apaga a foto do disco (basename impede apagar arquivos fora da pasta).
function apagarFotoPet($nome) {
    if (!$nome) {
        return;
    }
    $pasta = getenv('PATA_AMIGA_UPLOAD_DIR') ?: __DIR__ . '/../uploads/pets';
    $caminho = $pasta . '/' . basename($nome);
    if (is_file($caminho)) {
        unlink($caminho);
    }
}

// Endereço da foto para usar no <img> (as páginas ficam em /admin).
function urlFotoPet($nome) {
    return $nome ? '../uploads/pets/' . rawurlencode($nome) : '../img/sem-foto.svg';
}
