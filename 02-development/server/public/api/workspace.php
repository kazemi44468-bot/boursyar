<?php
declare(strict_types=1);
require __DIR__.'/../_inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
function ws_out(int $status,array $body): never { http_response_code($status); echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if (empty($_SESSION['user_id'])) ws_out(401,['ok'=>false,'error'=>'ابتدا وارد سامانه شوید.']);
if (!empty($_SESSION['must_change_password'])) ws_out(403,['ok'=>false,'error'=>'ابتدا رمز عبور خود را تغییر دهید.']);
$userId=(int)$_SESSION['user_id'];
$method=$_SERVER['REQUEST_METHOD']??'GET';
$input=[];
if($method==='POST'){
  $raw=file_get_contents('php://input') ?: '';
  $input=json_decode($raw,true);
  if(!is_array($input)) ws_out(400,['ok'=>false,'error'=>'ساختار درخواست معتبر نیست.']);
  $token=(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'');
  if(!$token || !hash_equals(by_csrf_token(),$token)) ws_out(419,['ok'=>false,'error'=>'نشست امنیتی منقضی شده است؛ صفحه را تازه‌سازی کنید.']);
}
$action=(string)($_GET['action']??$input['action']??'');
$db=by_db();
$clean=static function($v,int $max=190):string{return mb_substr(trim((string)$v),0,$max);};
$number=static function($v,float $min=0):float{if(!is_numeric($v))throw new InvalidArgumentException('مقدار عددی معتبر نیست.');$n=(float)$v;if(!is_finite($n)||$n<$min)throw new InvalidArgumentException('مقدار عددی خارج از محدوده است.');return $n;};
try {
 switch($action){
  case 'watchlist_list':
   $st=$db->prepare('SELECT id,instrument_code,symbol,title,created_at FROM user_watchlists WHERE user_id=? ORDER BY sort_order,id DESC');$st->execute([$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'watchlist_add':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $code=$clean($input['instrument_code']??'',32);$symbol=$clean($input['symbol']??'',40);$title=$clean($input['title']??'',190);
   if(!preg_match('/^[0-9]{8,22}$/',$code)||$symbol==='')throw new InvalidArgumentException('ابتدا نماد را از دیده‌بان بازار انتخاب کنید.');
   $st=$db->prepare('INSERT INTO user_watchlists(user_id,instrument_code,symbol,title) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE symbol=VALUES(symbol),title=VALUES(title)');$st->execute([$userId,$code,$symbol,$title?:null]);ws_out(200,['ok'=>true]);
  case 'watchlist_delete':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $st=$db->prepare('DELETE FROM user_watchlists WHERE id=? AND user_id=?');$st->execute([(int)($input['id']??0),$userId]);ws_out(200,['ok'=>true,'deleted'=>$st->rowCount()]);
  case 'journal_list':
   $st=$db->prepare('SELECT id,instrument_code,symbol,side,thesis,entry_price,exit_price,quantity,risk_note,emotion_code,outcome_note,status,created_at,updated_at FROM trade_journal WHERE user_id=? ORDER BY created_at DESC LIMIT 200');$st->execute([$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'journal_save':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $id=(int)($input['id']??0);$symbol=$clean($input['symbol']??'',40);$side=$clean($input['side']??'watch',12);$thesis=$clean($input['thesis']??'',5000);
   if($symbol===''||$thesis===''||!in_array($side,['buy','sell','watch','other'],true))throw new InvalidArgumentException('نماد، نوع تصمیم و فرضیه را کامل کنید.');
   $code=$clean($input['instrument_code']??'',32)?:null;$entry=isset($input['entry_price'])&&$input['entry_price']!==''?$number($input['entry_price']):null;$exit=isset($input['exit_price'])&&$input['exit_price']!==''?$number($input['exit_price']):null;$qty=isset($input['quantity'])&&$input['quantity']!==''?$number($input['quantity']):null;
   $risk=$clean($input['risk_note']??'',3000);$emotion=$clean($input['emotion_code']??'',40);$outcome=$clean($input['outcome_note']??'',3000);$status=in_array(($input['status']??'open'),['open','closed','cancelled'],true)?$input['status']:'open';
   if($id){$st=$db->prepare('UPDATE trade_journal SET instrument_code=?,symbol=?,side=?,thesis=?,entry_price=?,exit_price=?,quantity=?,risk_note=?,emotion_code=?,outcome_note=?,status=? WHERE id=? AND user_id=?');$st->execute([$code,$symbol,$side,$thesis,$entry,$exit,$qty,$risk?:null,$emotion?:null,$outcome?:null,$status,$id,$userId]);}
   else{$st=$db->prepare('INSERT INTO trade_journal(user_id,instrument_code,symbol,side,thesis,entry_price,exit_price,quantity,risk_note,emotion_code,outcome_note,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');$st->execute([$userId,$code,$symbol,$side,$thesis,$entry,$exit,$qty,$risk?:null,$emotion?:null,$outcome?:null,$status]);$id=(int)$db->lastInsertId();}
   ws_out(200,['ok'=>true,'id'=>$id]);
  case 'journal_delete':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $st=$db->prepare('DELETE FROM trade_journal WHERE id=? AND user_id=?');$st->execute([(int)($input['id']??0),$userId]);ws_out(200,['ok'=>true,'deleted'=>$st->rowCount()]);
  case 'analysis_list':
   $st=$db->prepare('SELECT d.id,i.symbol,d.action_code,d.reference_price,d.target_price,d.invalidation_price,d.horizon_days,d.confidence,d.rationale,d.evidence_json,d.data_as_of,d.created_at FROM analysis_decisions d JOIN instruments i ON i.id=d.instrument_id WHERE d.user_id=? ORDER BY d.created_at DESC LIMIT 100');$st->execute([$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'analysis_save':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $symbol=$clean($input['symbol']??'',40);$code=$clean($input['instrument_code']??'',32);$actionCode=$clean($input['action_code']??'watch',24);
   if($symbol===''||!in_array($actionCode,['buy','sell','hold','watch','avoid'],true))throw new InvalidArgumentException('نماد یا نوع تصمیم معتبر نیست.');
   $ref=$number($input['reference_price']??null,0.000001);$target=isset($input['target_price'])&&$input['target_price']!==''?$number($input['target_price']):null;$invalid=isset($input['invalidation_price'])&&$input['invalidation_price']!==''?$number($input['invalidation_price']):null;
   $horizon=isset($input['horizon_days'])&&$input['horizon_days']!==''?max(1,min(3650,(int)$input['horizon_days'])):null;$confidence=isset($input['confidence'])&&$input['confidence']!==''?max(1,min(100,(int)$input['confidence'])):null;$rationale=$clean($input['rationale']??'',5000);$evidence=$clean($input['evidence']??'',5000);
   $st=$db->prepare('INSERT INTO instruments(symbol,title,instrument_type) VALUES(?,?,\'equity\') ON DUPLICATE KEY UPDATE title=COALESCE(VALUES(title),title)');$st->execute([$symbol,$symbol]);$st=$db->prepare('SELECT id FROM instruments WHERE symbol=?');$st->execute([$symbol]);$instrumentId=(int)$st->fetchColumn();
   $st=$db->prepare('INSERT INTO analysis_decisions(user_id,instrument_id,action_code,reference_price,target_price,invalidation_price,horizon_days,confidence,rationale,evidence_json,data_as_of) VALUES(?,?,?,?,?,?,?,?,?,?,?)');$st->execute([$userId,$instrumentId,$actionCode,$ref,$target,$invalid,$horizon,$confidence,$rationale?:null,$evidence?json_encode(['notes'=>$evidence],JSON_UNESCAPED_UNICODE):null,gmdate('Y-m-d H:i:s')]);ws_out(200,['ok'=>true,'id'=>(int)$db->lastInsertId()]);
  case 'sim_accounts':
   $st=$db->prepare('SELECT id,account_name,initial_cash,cash_balance,currency_code,created_at FROM simulator_accounts WHERE user_id=? ORDER BY id');$st->execute([$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'sim_account_create':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $name=$clean($input['account_name']??'حساب آزمایشی',120);$cash=$number($input['initial_cash']??0,1);
   $st=$db->prepare('INSERT INTO simulator_accounts(user_id,account_name,initial_cash,cash_balance) VALUES(?,?,?,?)');$st->execute([$userId,$name?:'حساب آزمایشی',$cash,$cash]);ws_out(200,['ok'=>true,'id'=>(int)$db->lastInsertId()]);
  case 'sim_ledger':
   $accountId=(int)($_GET['account_id']??0);$st=$db->prepare('SELECT l.id,i.symbol,l.side,l.quantity,l.unit_price,l.fee_amount,l.gross_amount,l.executed_at,l.note FROM simulator_ledger l JOIN instruments i ON i.id=l.instrument_id WHERE l.account_id=? AND l.account_id IN (SELECT id FROM simulator_accounts WHERE user_id=?) ORDER BY l.executed_at DESC,l.id DESC LIMIT 200');$st->execute([$accountId,$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'sim_trade':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $accountId=(int)($input['account_id']??0);$code=$clean($input['instrument_code']??'',32);$symbol=$clean($input['symbol']??'',40);$side=$clean($input['side']??'',8);$qty=$number($input['quantity']??0,0.000001);$price=$number($input['unit_price']??0,0.000001);$fee=$number($input['fee_amount']??0,0);$note=$clean($input['note']??'',1000);
   if(!preg_match('/^[0-9]{8,22}$/',$code)||$symbol===''||!in_array($side,['buy','sell'],true))throw new InvalidArgumentException('اطلاعات سفارش آزمایشی کامل یا معتبر نیست.');
   $gross=round($qty*$price,2);$db->beginTransaction();
   $st=$db->prepare('SELECT id,cash_balance FROM simulator_accounts WHERE id=? AND user_id=? FOR UPDATE');$st->execute([$accountId,$userId]);$account=$st->fetch();if(!$account)throw new InvalidArgumentException('حساب آزمایشی یافت نشد.');
   $st=$db->prepare("SELECT COALESCE(SUM(CASE WHEN side='buy' THEN quantity ELSE -quantity END),0) FROM simulator_ledger WHERE account_id=? AND instrument_id IN (SELECT id FROM instruments WHERE symbol=?)");$st->execute([$accountId,$symbol]);$held=(float)$st->fetchColumn();
   $st=$db->prepare('INSERT INTO instruments(symbol,title,instrument_type) VALUES(?,?,\'equity\') ON DUPLICATE KEY UPDATE title=COALESCE(VALUES(title),title)');$st->execute([$symbol,$symbol]);$st=$db->prepare('SELECT id FROM instruments WHERE symbol=?');$st->execute([$symbol]);$instrumentId=(int)$st->fetchColumn();
   if($side==='sell'&&$held+0.0000001<$qty)throw new InvalidArgumentException('تعداد دارایی مجازی برای فروش کافی نیست.');
   $delta=$side==='buy'?-$gross-$fee:$gross-$fee;$newCash=(float)$account['cash_balance']+$delta;if($newCash<0)throw new InvalidArgumentException('مانده نقدی حساب برای این خرید کافی نیست.');
   $st=$db->prepare('INSERT INTO simulator_ledger(account_id,instrument_id,side,quantity,unit_price,fee_amount,gross_amount,executed_at,note) VALUES(?,?,?,?,?,?,?,?,?)');$st->execute([$accountId,$instrumentId,$side,$qty,$price,$fee,$gross,gmdate('Y-m-d H:i:s'),$note?:null]);
   $db->prepare('UPDATE simulator_accounts SET cash_balance=? WHERE id=?')->execute([$newCash,$accountId]);$ledgerId=(int)$db->lastInsertId();$db->commit();ws_out(200,['ok'=>true,'ledger_id'=>$ledgerId,'cash_balance'=>$newCash,'gross_amount'=>$gross]);
  case 'portfolio_list':
   $st=$db->prepare('SELECT p.id,p.portfolio_name,p.currency_code,pp.id position_id,pp.instrument_code,pp.symbol,pp.quantity,pp.average_cost,pp.updated_at FROM user_portfolios p LEFT JOIN portfolio_positions pp ON pp.portfolio_id=p.id WHERE p.user_id=? ORDER BY p.id,pp.symbol');$st->execute([$userId]);ws_out(200,['ok'=>true,'items'=>$st->fetchAll()]);
  case 'portfolio_position_save':
   if($method!=='POST')ws_out(405,['ok'=>false,'error'=>'روش درخواست مجاز نیست.']);
   $name=$clean($input['portfolio_name']??'پرتفوی اصلی',120);$code=$clean($input['instrument_code']??'',32);$symbol=$clean($input['symbol']??'',40);$qty=$number($input['quantity']??0,0.000001);$cost=$number($input['average_cost']??0,0.000001);
   if(!preg_match('/^[0-9]{8,22}$/',$code)||$symbol==='')throw new InvalidArgumentException('نماد را از دیده‌بان انتخاب کنید.');
   $db->beginTransaction();$st=$db->prepare('SELECT id FROM user_portfolios WHERE user_id=? ORDER BY id LIMIT 1 FOR UPDATE');$st->execute([$userId]);$portfolioId=(int)$st->fetchColumn();if(!$portfolioId){$db->prepare('INSERT INTO user_portfolios(user_id,portfolio_name) VALUES(?,?)')->execute([$userId,$name]);$portfolioId=(int)$db->lastInsertId();}
   $st=$db->prepare('INSERT INTO portfolio_positions(portfolio_id,instrument_code,symbol,quantity,average_cost) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),average_cost=VALUES(average_cost)');$st->execute([$portfolioId,$code,$symbol,$qty,$cost]);$db->commit();ws_out(200,['ok'=>true,'portfolio_id'=>$portfolioId]);
  default: ws_out(404,['ok'=>false,'error'=>'عملیات شناخته نشد.']);
 }
} catch(InvalidArgumentException $e){if($db->inTransaction())$db->rollBack();ws_out(422,['ok'=>false,'error'=>$e->getMessage()]);}
catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Boursyar workspace API: '.$e->getMessage());ws_out(500,['ok'=>false,'error'=>'اجرای عملیات ناموفق بود.','details'=>$e->getMessage()]);}
