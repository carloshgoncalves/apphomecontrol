<?php
require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php'; require_once dirname(__DIR__, 2) . '/php/classes/cOperacaoFinanceira.php'; validateCsrf();
try { (new cOperacaoFinanceira())->linkExistingMovements((int)$_SESSION['user_id'],(int)($_POST['id_debito']??0),(int)($_POST['id_credito']??0),(string)($_POST['natureza']??'transferencia')); flash('success','Movimentos vinculados.'); } catch(Throwable $e){ flash('error',$e->getMessage()); } redirect(appUrl('operacoes'));
