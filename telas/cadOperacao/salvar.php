<?php
require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php'; require_once dirname(__DIR__, 2) . '/php/classes/cOperacaoFinanceira.php'; validateCsrf();
$idUsuario=(int)$_SESSION['user_id']; $natureza=(string)($_POST['natureza']??''); $origem=(int)($_POST['id_conta_origem']??0); $destino=(int)($_POST['id_conta_destino']??0); $categoria=!empty($_POST['id_categoria'])?(int)$_POST['id_categoria']:null; $data=(string)($_POST['data_operacao']??''); $descricao=trim((string)($_POST['descricao']??'')); $valor=(float)($_POST['valor']??0); $juros=(float)($_POST['juros']??0);
try { $model=new cOperacaoFinanceira(); switch($natureza){
case 'receita': case 'despesa': $model->createIncomeExpense($idUsuario,$natureza,$origem,$categoria,$data,$descricao,$valor); break;
case 'transferencia': $model->createTransfer($idUsuario,$origem,$destino,$data,$descricao,$valor); break;
case 'aplicacao': $model->createInvestment($idUsuario,$origem,$destino,$data,$descricao,$valor); break;
case 'resgate': $model->createRedemption($idUsuario,$origem,$destino,$data,$descricao,$valor); break;
case 'emprestimo': $model->createLoan($idUsuario,$origem,$destino,$data,$descricao,$valor); break;
case 'pagamento_emprestimo': $model->createLoanPayment($idUsuario,$origem,$destino,$data,$descricao,$valor,$juros,$categoria); break;
case 'compra_cartao': $model->createCardPurchase($idUsuario,$origem,$categoria,$data,$descricao,$valor); break;
case 'pagamento_fatura': $model->createCardPayment($idUsuario,$origem,$destino,$data,$descricao,$valor,(int)($_POST['id_fatura']??0)?:null); break;
case 'ajuste': $model->createAdjustment($idUsuario,$origem,(string)($_POST['tipo']??'despesa'),$data,$descricao,$valor); break;
default: throw new InvalidArgumentException('Natureza invalida.'); }
flash('success','Operacao criada.'); } catch(Throwable $e){ flash('error',$e->getMessage()); }
redirect(appUrl('operacoes'));
