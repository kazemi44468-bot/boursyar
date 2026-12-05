<?php
declare(strict_types=1);
require __DIR__.'/../_inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
function out(int $status,array $body): never { http_response_code($status); echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if (empty($_SESSION['user_id'])) out(401,['ok'=>false,'error'=>'برای دریافت داده بازار ابتدا وارد سامانه شوید.']);
$last=(float)($_SESSION['market_last_request']??0); if(microtime(true)-$last<0.35) out(429,['ok'=>false,'error'=>'درخواست‌ها با فاصله کوتاه ارسال شده‌اند؛ کمی صبر کنید.']); $_SESSION['market_last_request']=microtime(true);
$action=(string)($_GET['action']??'');
$base='https://cdn.tsetmc.com/api';
$timeout=12;
function source_get(string $url,int $timeout=12): array {
    if(!function_exists('curl_init')) throw new RuntimeException('افزونه cURL روی هاست فعال نیست.');
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>$timeout,CURLOPT_USERAGENT=>'Mozilla/5.0 (compatible; BoursyarMarket/1.0)',CURLOPT_HTTPHEADER=>['Accept: application/json','Accept-Language: fa-IR,fa;q=0.9']]);
    $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch); curl_close($ch);
    if($raw===false||$code<200||$code>=300) throw new RuntimeException('منبع بازار پاسخ معتبر نداد (HTTP '.$code.'). '.$err);
    $json=json_decode($raw,true); if(!is_array($json)) throw new RuntimeException('پاسخ منبع بازار JSON معتبر نیست.');
    return $json;
}
try {
    if($action==='health') {
        $started=microtime(true); $probe=source_get($base.'/MarketData/GetMarketOverview/1',$timeout);
        out(200,['ok'=>true,'provider'=>'TSETMC public API','provider_status'=>'reachable','response_ms'=>(int)((microtime(true)-$started)*1000),'checked_at'=>gmdate('c'),'note'=>'این رابط عمومی و مستند رسمی پایداری/SLA ندارد.']);
    }
    if($action==='search') {
        $q=trim((string)($_GET['q']??'')); if($q===''||mb_strlen($q)>60)out(422,['ok'=>false,'error'=>'عبارت جست‌وجو نامعتبر است.']);
        $data=source_get($base.'/Instrument/GetInstrumentSearch/'.rawurlencode($q),$timeout);
        out(200,['ok'=>true,'source'=>'TSETMC','source_url'=>$base.'/Instrument/GetInstrumentSearch/'.rawurlencode($q),'fetched_at'=>gmdate('c'),'data'=>$data]);
    }
    if($action==='quote') {
        $code=(string)($_GET['ins_code']??''); if(!preg_match('/^[0-9]{8,22}$/',$code))out(422,['ok'=>false,'error'=>'کد یکتای ابزار معتبر نیست.']);
        $data=source_get($base.'/ClosingPrice/GetClosingPriceInfo/'.$code,$timeout);
        $record=$data['closingPriceInfo']??$data['closingpriceinfo']??$data;
        if (is_array($record) && array_is_list($record) && isset($record[0]) && is_array($record[0])) $record=$record[0];
        $num=static function(array $row,array $keys): ?string { foreach($keys as $key){if(isset($row[$key])&&is_numeric($row[$key]))return (string)$row[$key];}return null; };
        $symbol=mb_substr(trim((string)($_GET['symbol']??'')),0,40);
        $lastPrice=$num($record,['pDrCotVal','lastPrice','pl']);
        $closePrice=$num($record,['pClosing','closingPrice','pc']);
        $previous=$num($record,['priceYesterday','py']);
        $volume=$num($record,['qTotTran5J','tradeVolume','volume']);
        $value=$num($record,['qTotCap','tradeValue','value']);
        $count=$num($record,['zTotTran','tradeCount','count']);
        $stmt=by_db()->prepare('INSERT INTO market_observations (source_name,source_instrument_code,symbol,last_price,closing_price,previous_close,trade_volume,trade_value,trade_count,source_date,source_time,quality_code,raw_payload) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute(['TSETMC',$code,$symbol?:null,$lastPrice,$closePrice,$previous,$volume,$value,$count,(string)($record['dEven']??$record['sourceDate']??''),(string)($record['hEven']??$record['sourceTime']??''),'unverified',json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
        $observationId=(int)by_db()->lastInsertId();
        $run=by_db()->prepare("INSERT INTO market_collection_runs (source_name,action_code,status,records_received,started_at,finished_at) VALUES ('TSETMC','quote','success',1,UTC_TIMESTAMP(),UTC_TIMESTAMP())");
        $run->execute();
        out(200,['ok'=>true,'source'=>'TSETMC','source_url'=>$base.'/ClosingPrice/GetClosingPriceInfo/'.$code,'fetched_at'=>gmdate('c'),'unit'=>'IRR','observation_id'=>$observationId,'normalized'=>['symbol'=>$symbol,'last_price'=>$lastPrice,'closing_price'=>$closePrice,'previous_close'=>$previous,'volume'=>$volume,'value'=>$value,'trade_count'=>$count],'data'=>$data]);
    }
    out(404,['ok'=>false,'error'=>'درخواست شناخته نشد.','supported_actions'=>['health','search','quote']]);
} catch(Throwable $e) {
    error_log('Boursyar market gateway: '.$e->getMessage());
    out(502,['ok'=>false,'provider'=>'TSETMC','provider_status'=>'unavailable','error'=>'دریافت داده از منبع بازار ناموفق بود.','checked_at'=>gmdate('c'),'details'=>$e->getMessage()]);
}