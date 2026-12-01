<?php
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/config/conexao.php';
require_once __DIR__.'/funcoes/banco-usuarios.php';
require_once __DIR__.'/funcoes/upload.php';
function out($data,int $code=200){http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
function body(){return json_decode(file_get_contents('php://input'),true)??[];}
function needLogin(){if(empty($_SESSION['usuario_id']))out(['error'=>'Faça login para continuar.'],401);}
function validDate($value){if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return false;$date=DateTime::createFromFormat('!Y-m-d',$value);return $date&&$date->format('Y-m-d')===$value;}
function syncFinancialStatus(PDO $pdo,int $consultaId): void { $q=$pdo->prepare('SELECT valor FROM consulta WHERE id=?');$q->execute([$consultaId]);$valor=$q->fetchColumn();if($valor===false)return;$q=$pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE consulta_id=? AND situacao='Pago'");$q->execute([$consultaId]);$pago=(float)$q->fetchColumn();$situacao=(float)$valor>0&&$pago+0.00001>=(float)$valor?'Pago':'Pendente';$q=$pdo->prepare('UPDATE consulta SET situacao_pagamento=? WHERE id=?');$q->execute([$situacao,$consultaId]);}
$action=$_GET['action']??'';
try {
 if($action==='login'){
  $d=body();$u=efetuarLogin($pdo,trim($d['email']??''),$d['senha']??'');
  if(!$u)out(['error'=>'E-mail ou senha incorretos.'],401);
  session_regenerate_id(true);$_SESSION['usuario_id']=$u['id'];$_SESSION['usuario_nome']=$u['nome'];
  out(['ok'=>true,'nome'=>$u['nome']]);
 }
 if($action==='session'){out(['logged'=>!empty($_SESSION['usuario_id']),'nome'=>$_SESSION['usuario_nome']??'']);}
 if($action==='logout'){$_SESSION=[];session_destroy();out(['ok'=>true]);}
 needLogin();
 if($action==='state'){
  $t=$pdo->query('SELECT * FROM tutor ORDER BY nome')->fetchAll();
  $p=$pdo->query('SELECT * FROM pet ORDER BY nome')->fetchAll();
  $v=$pdo->query('SELECT * FROM veterinario ORDER BY nome')->fetchAll();
  $c=$pdo->query('SELECT * FROM consulta ORDER BY data_consulta DESC, horario DESC')->fetchAll();
  foreach($p as &$x){$x['tutorId']=(int)$x['tutor_id'];$x['foto']=$x['foto']?'uploads/pets/'.rawurlencode($x['foto']):'';unset($x['tutor_id']);}unset($x);
  foreach($t as &$x){$x['cadastro']=$x['data_cadastro'];unset($x['data_cadastro']);}unset($x);
  foreach($c as &$x){$x['tutorId']=(int)$x['tutor_id'];$x['petId']=(int)$x['pet_id'];$x['veterinarioId']=(int)$x['veterinario_id'];$x['data']=$x['data_consulta'];unset($x['tutor_id'],$x['pet_id'],$x['veterinario_id'],$x['data_consulta']);}unset($x);
  foreach($c as &$x){$x['valor']=(float)($x['valor']??0);}unset($x);
  $pay=$pdo->query('SELECT * FROM pagamentos ORDER BY data_pagamento DESC,id DESC')->fetchAll();foreach($pay as &$x){$x['consultaId']=(int)$x['consulta_id'];$x['valor']=(float)$x['valor'];unset($x['consulta_id']);}unset($x);
  $exp=$pdo->query('SELECT * FROM despesas ORDER BY data_despesa DESC,id DESC')->fetchAll();foreach($exp as &$x){$x['data']=$x['data_despesa'];$x['valor']=(float)$x['valor'];}unset($x);
  $pr=$pdo->query('SELECT * FROM prontuarios ORDER BY data_atendimento DESC,id DESC')->fetchAll();foreach($pr as &$x){$x['petId']=(int)$x['pet_id'];$x['veterinarioId']=(int)$x['veterinario_id'];$x['consultaId']=$x['consulta_id']?(int)$x['consulta_id']:'';$x['data']=$x['data_atendimento'];unset($x['pet_id'],$x['veterinario_id'],$x['consulta_id'],$x['data_atendimento']);}unset($x);
  $med=$pdo->query('SELECT * FROM medicamentos ORDER BY nome')->fetchAll();foreach($med as &$x){$x['quantidade']=(int)$x['quantidade'];$x['quantidade_minima']=(int)$x['quantidade_minima'];}unset($x);
  $mov=$pdo->query('SELECT m.*,d.nome AS medicamento FROM movimentacoes m JOIN medicamentos d ON d.id=m.medicamento_id ORDER BY m.data_movimentacao DESC,m.id DESC')->fetchAll();foreach($mov as &$x){$x['medicamentoId']=(int)$x['medicamento_id'];$x['quantidade']=(int)$x['quantidade'];$x['data']=$x['data_movimentacao'];unset($x['medicamento_id'],$x['data_movimentacao']);}unset($x);
  out(['tutores'=>$t,'pets'=>$p,'veterinarios'=>$v,'consultas'=>$c,'pagamentos'=>$pay,'despesas'=>$exp,'prontuarios'=>$pr,'medicamentos'=>$med,'movimentacoes'=>$mov]);
 }
 if($action==='save'){
  $type=$_POST['type']??'';$id=(int)($_POST['id']??0);$d=$_POST;
  if($type==='tutores'){
   $q=['nome','cpf','telefone','email','endereco'];foreach($q as $k)if(trim($d[$k]??'')==='')out(['error'=>"Preencha o campo $k."],422);
   if($id){$s=$pdo->prepare('UPDATE tutor SET nome=?,cpf=?,telefone=?,email=?,endereco=? WHERE id=?');$s->execute([$d['nome'],$d['cpf'],$d['telefone'],$d['email'],$d['endereco'],$id]);}
   else{$s=$pdo->prepare('INSERT INTO tutor(nome,cpf,telefone,email,endereco,data_cadastro) VALUES(?,?,?,?,?,?)');$s->execute([$d['nome'],$d['cpf'],$d['telefone'],$d['email'],$d['endereco'],date('Y-m-d')]);}
  }elseif($type==='veterinarios'){
   if($id){$s=$pdo->prepare('UPDATE veterinario SET nome=?,crmv=?,especialidade=?,telefone=?,email=?,situacao=? WHERE id=?');$s->execute([$d['nome'],$d['crmv'],$d['especialidade'],$d['telefone'],$d['email'],$d['situacao'],$id]);}
   else{$s=$pdo->prepare('INSERT INTO veterinario(nome,crmv,especialidade,telefone,email,situacao) VALUES(?,?,?,?,?,?)');$s->execute([$d['nome'],$d['crmv'],$d['especialidade'],$d['telefone'],$d['email'],$d['situacao']]);}
  }elseif($type==='pets'){
   $foto=null;
   if(!empty($_FILES['foto']['name']))$foto=salvarFotoPet($_FILES['foto']);
   elseif($id){$s=$pdo->prepare('SELECT foto FROM pet WHERE id=?');$s->execute([$id]);$foto=$s->fetchColumn();}
   $args=[$d['nome'],$d['especie'],$d['raca']??'',$d['sexo'],$d['nascimento']?:null,$d['peso']!==''? (float)$d['peso']:null,$d['cor']??'',$d['observacoes']??'',$foto,(int)$d['tutorId']];
   if($id){$args[]=$id;$s=$pdo->prepare('UPDATE pet SET nome=?,especie=?,raca=?,sexo=?,nascimento=?,peso=?,cor=?,observacoes=?,foto=?,tutor_id=? WHERE id=?');$s->execute($args);}
   else{$s=$pdo->prepare('INSERT INTO pet(nome,especie,raca,sexo,nascimento,peso,cor,observacoes,foto,tutor_id) VALUES(?,?,?,?,?,?,?,?,?,?)');$s->execute($args);}
  }elseif($type==='consultas'){
   $t=(int)$d['tutorId'];$p=(int)$d['petId'];$v=(int)$d['veterinarioId'];
   $s=$pdo->prepare('SELECT COUNT(*) FROM pet WHERE id=? AND tutor_id=?');$s->execute([$p,$t]);if(!$s->fetchColumn())out(['error'=>'O pet selecionado não pertence ao tutor escolhido.'],422);
   $s=$pdo->prepare("SELECT COUNT(*) FROM consulta WHERE veterinario_id=? AND data_consulta=? AND horario=? AND status<>'Cancelada' AND id<>?");$s->execute([$v,$d['data'],$d['horario'],$id]);if($s->fetchColumn())out(['error'=>'Este veterinário já possui consulta nesse horário.'],422);
   $novoValor=filter_var($d['valor']??'0',FILTER_VALIDATE_FLOAT);$situacaoPagamento=$d['situacao_pagamento']??'Pendente';if($novoValor===false||$novoValor<0||!validDate($d['data']??''))out(['error'=>'Informe data válida e valor da consulta igual ou maior que zero.'],422);if(!in_array($situacaoPagamento,['Pago','Pendente'],true))out(['error'=>'Selecione Pago ou Pendente para a situação do pagamento.'],422);$q=$pdo->prepare('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE consulta_id=?');$q->execute([$id]);if($id&&$novoValor<(float)$q->fetchColumn())out(['error'=>'O valor da consulta não pode ficar abaixo dos valores de pagamentos lançados.'],422);$situacaoAnterior='';if($id){$q=$pdo->prepare('SELECT situacao_pagamento FROM consulta WHERE id=?');$q->execute([$id]);$situacaoAnterior=(string)$q->fetchColumn();}$args=[$t,$p,$v,$d['data'],$d['horario'],$d['descricao'],$d['observacoes']??'',$d['status'],$novoValor];
   $pdo->beginTransaction();
   if($id){$args[]=$id;$s=$pdo->prepare('UPDATE consulta SET tutor_id=?,pet_id=?,veterinario_id=?,data_consulta=?,horario=?,descricao=?,observacoes=?,status=?,valor=? WHERE id=?');$s->execute($args);}
   else{$s=$pdo->prepare('INSERT INTO consulta(tutor_id,pet_id,veterinario_id,data_consulta,horario,descricao,observacoes,status,valor) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute($args);$id=(int)$pdo->lastInsertId();}
   if($situacaoPagamento==='Pago'){$q=$pdo->prepare("UPDATE pagamentos SET situacao='Pago' WHERE consulta_id=?");$q->execute([$id]);$q=$pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE consulta_id=? AND situacao='Pago'");$q->execute([$id]);$saldo=max(0,(float)$novoValor-(float)$q->fetchColumn());if($saldo>0.00001){$q=$pdo->prepare("INSERT INTO pagamentos(consulta_id,data_pagamento,valor,forma,observacoes,situacao) VALUES(?,?,?,?,?,'Pago')");$q->execute([$id,date('Y-m-d'),$saldo,'Outro','Saldo quitado ao marcar a consulta como paga.']);}}
   elseif($situacaoAnterior!=='Pendente'){$q=$pdo->prepare("UPDATE pagamentos SET situacao='Pendente' WHERE consulta_id=?");$q->execute([$id]);}
   $q=$pdo->prepare('UPDATE consulta SET situacao_pagamento=? WHERE id=?');$q->execute([$situacaoPagamento,$id]);$pdo->commit();
  }elseif($type==='pagamentos'){
   $cid=(int)($d['consultaId']??0);$valor=filter_var($d['valor']??null,FILTER_VALIDATE_FLOAT);$data=$d['data_pagamento']??'';$forma=trim($d['forma']??'');$situacao=$d['situacao']??'Pago';
   if($valor===false||$valor<=0||!validDate($data)||$forma===''||!in_array($situacao,['Pago','Pendente'],true))out(['error'=>'Informe data, forma, situação e valor válido para o pagamento.'],422);
   $pdo->beginTransaction();$q=$pdo->prepare('SELECT valor,status FROM consulta WHERE id=?');$q->execute([$cid]);$c=$q->fetch();
   if(!$c||$c['status']==='Cancelada'){$pdo->rollBack();out(['error'=>'Selecione consulta válida e não cancelada.'],422);}
   if($id){$q=$pdo->prepare('SELECT consulta_id FROM pagamentos WHERE id=?');$q->execute([$id]);$oldCid=(int)$q->fetchColumn();if(!$oldCid){$pdo->rollBack();out(['error'=>'Pagamento não encontrado.'],404);}}else{$oldCid=0;}
   $q=$pdo->prepare('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE consulta_id=? AND id<>?');$q->execute([$cid,$id]);
   if((float)$q->fetchColumn()+$valor>(float)$c['valor']+0.00001){$pdo->rollBack();out(['error'=>'O pagamento excede o saldo da consulta.'],422);}
   if($id){$q=$pdo->prepare('UPDATE pagamentos SET consulta_id=?,data_pagamento=?,valor=?,forma=?,observacoes=?,situacao=? WHERE id=?');$q->execute([$cid,$data,$valor,$forma,$d['observacoes']??'',$situacao,$id]);}
   else{$q=$pdo->prepare('INSERT INTO pagamentos(consulta_id,data_pagamento,valor,forma,observacoes,situacao) VALUES(?,?,?,?,?,?)');$q->execute([$cid,$data,$valor,$forma,$d['observacoes']??'',$situacao]);}
   syncFinancialStatus($pdo,$cid);if($oldCid&&$oldCid!==$cid)syncFinancialStatus($pdo,$oldCid);
   $pdo->commit();
  }elseif($type==='despesas'){
   $data=$d['data_despesa']??'';$descricao=trim($d['descricao']??'');$categoria=trim($d['categoria']??'');$valor=filter_var($d['valor']??null,FILTER_VALIDATE_FLOAT);
   if(!validDate($data)||$descricao===''||$categoria===''||$valor===false||$valor<=0)out(['error'=>'Preencha data, descrição, categoria e um valor maior que zero.'],422);
   if($id){$q=$pdo->prepare('UPDATE despesas SET data_despesa=?,descricao=?,categoria=?,valor=?,observacoes=? WHERE id=?');$q->execute([$data,$descricao,$categoria,$valor,$d['observacoes']??'',$id]);}
   else{$q=$pdo->prepare('INSERT INTO despesas(data_despesa,descricao,categoria,valor,observacoes) VALUES(?,?,?,?,?)');$q->execute([$data,$descricao,$categoria,$valor,$d['observacoes']??'']);}
  }elseif($type==='prontuarios'){
   $pet=(int)($d['petId']??0);$vet=(int)($d['veterinarioId']??0);$consulta=($d['consultaId']??'')!==''?(int)$d['consultaId']:null;$data=$d['data']??'';$diagnostico=trim($d['diagnostico']??'');
   if(!$pet||!$vet||!validDate($data)||$diagnostico==='')out(['error'=>'Preencha pet, veterinário, data e diagnóstico.'],422);
   $q=$pdo->prepare('SELECT COUNT(*) FROM pet WHERE id=?');$q->execute([$pet]);if(!$q->fetchColumn())out(['error'=>'Pet não encontrado.'],422);
   $q=$pdo->prepare('SELECT COUNT(*) FROM veterinario WHERE id=?');$q->execute([$vet]);if(!$q->fetchColumn())out(['error'=>'Veterinário não encontrado.'],422);
   if($consulta){$q=$pdo->prepare('SELECT COUNT(*) FROM consulta WHERE id=? AND pet_id=?');$q->execute([$consulta,$pet]);if(!$q->fetchColumn())out(['error'=>'A consulta não pertence ao pet selecionado.'],422);}
   $args=[$pet,$vet,$consulta,$data,$diagnostico,$d['medicamentos']??'',$d['observacoes']??''];
   if($id){$args[]=$id;$q=$pdo->prepare('UPDATE prontuarios SET pet_id=?,veterinario_id=?,consulta_id=?,data_atendimento=?,diagnostico=?,medicamentos=?,observacoes=? WHERE id=?');$q->execute($args);}
   else{$q=$pdo->prepare('INSERT INTO prontuarios(pet_id,veterinario_id,consulta_id,data_atendimento,diagnostico,medicamentos,observacoes) VALUES(?,?,?,?,?,?,?)');$q->execute($args);}
  }elseif($type==='medicamentos'){
   $nome=trim($d['nome']??'');$unidade=trim($d['unidade']??'');$quantidade=filter_var($d['quantidade']??null,FILTER_VALIDATE_INT);$minimo=filter_var($d['quantidade_minima']??null,FILTER_VALIDATE_INT);
   if($nome===''||$unidade===''||$quantidade===false||$quantidade<0||$minimo===false||$minimo<0)out(['error'=>'Informe medicamento, unidade e quantidades inteiras válidas (zero ou maiores).'],422);
   if($id){$q=$pdo->prepare('UPDATE medicamentos SET nome=?,principio_ativo=?,unidade=?,quantidade_minima=?,observacoes=? WHERE id=?');$q->execute([$nome,$d['principio_ativo']??'',$unidade,$minimo,$d['observacoes']??'',$id]);}
   else{$q=$pdo->prepare('INSERT INTO medicamentos(nome,principio_ativo,unidade,quantidade,quantidade_minima,observacoes) VALUES(?,?,?,?,?,?)');$q->execute([$nome,$d['principio_ativo']??'',$unidade,$quantidade,$minimo,$d['observacoes']??'']);}
  }elseif($type==='movimentacoes'){
   $mid=(int)($d['medicamentoId']??0);$qty=filter_var($d['quantidade']??null,FILTER_VALIDATE_INT);$tipo=$d['tipo']??'';$data=$d['data']??'';
   if(!$mid||$qty===false||$qty<=0||!in_array($tipo,['Entrada','Saída'],true)||!validDate($data))out(['error'=>'Informe medicamento, tipo, data e uma quantidade inteira maior que zero.'],422);
   $pdo->beginTransaction();
   if($tipo==='Saída'){$q=$pdo->prepare('UPDATE medicamentos SET quantidade=quantidade-? WHERE id=? AND quantidade>=?');$q->execute([$qty,$mid,$qty]);}
   else{$q=$pdo->prepare('UPDATE medicamentos SET quantidade=quantidade+? WHERE id=?');$q->execute([$qty,$mid]);}
   if($q->rowCount()!==1){$pdo->rollBack();out(['error'=>$tipo==='Saída'?'Estoque insuficiente ou medicamento inexistente.':'Medicamento não encontrado.'],422);}
   $q=$pdo->prepare('INSERT INTO movimentacoes(medicamento_id,tipo,quantidade,data_movimentacao,motivo) VALUES(?,?,?,?,?)');$q->execute([$mid,$tipo,$qty,$data,$d['motivo']??'']);$pdo->commit();
  }else out(['error'=>'Tipo inválido.'],400);
  out(['ok'=>true]);
 }
 if($action==='delete'){
  $d=body();$type=$d['type']??'';$id=(int)($d['id']??0);
  $tables=['tutores'=>'tutor','pets'=>'pet','veterinarios'=>'veterinario','consultas'=>'consulta','pagamentos'=>'pagamentos','despesas'=>'despesas','prontuarios'=>'prontuarios','medicamentos'=>'medicamentos'];
  if(!isset($tables[$type]))out(['error'=>'Tipo inválido.'],400);
  if($type==='consultas'){$s=$pdo->prepare("UPDATE consulta SET status='Cancelada' WHERE id=?");$s->execute([$id]);}
  elseif($type==='pagamentos'){$q=$pdo->prepare('SELECT consulta_id FROM pagamentos WHERE id=?');$q->execute([$id]);$cid=(int)$q->fetchColumn();$pdo->beginTransaction();$s=$pdo->prepare('DELETE FROM pagamentos WHERE id=?');$s->execute([$id]);if($cid)syncFinancialStatus($pdo,$cid);$pdo->commit();}
  else{$s=$pdo->prepare('DELETE FROM '.$tables[$type].' WHERE id=?');$s->execute([$id]);}
  out(['ok'=>true]);
 }
 out(['error'=>'Ação não encontrada.'],404);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();out(['error'=>str_contains($e->getMessage(),'UNIQUE')?'Já existe um cadastro com esse CPF/CRMV.':'Não foi possível concluir a operação: '.$e->getMessage()],500);}
