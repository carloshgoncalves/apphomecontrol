<?php
require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php'; require_once dirname(__DIR__, 2) . '/php/classes/cOperacaoFinanceira.php'; validateCsrf();
try { (new cOperacaoFinanceira())->reverse((int)($_POST['id']??0),(int)$_SESSION['user_id']); flash('success','Operacao estornada.'); } catch(Throwable $e){ flash('error',$e->getMessage()); } redirect(appUrl('operacoes'));
