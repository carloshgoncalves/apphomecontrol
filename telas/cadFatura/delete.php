<?php
require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php'; require_once dirname(__DIR__, 2) . '/php/classes/cFatura.php'; validateCsrf();
$fatura = new cFatura((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']); $excluida = $fatura->delete();
flash($excluida ? 'success' : 'error', $excluida ? 'Fatura removida.' : 'A fatura nao pode ser removida.'); redirect(appUrl('faturas'));
