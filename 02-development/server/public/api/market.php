<?php
declare(strict_types=1);
require __DIR__.'/../_inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
function out(int $status,array $body): never { http_response_code($status); echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }\nif (empty($_SESSION['user_id'])) out(401,['ok'=>false,'error'=>'برای دریافت داده بازار ابتدا وارد سامانه شوید.']);\n$last=(float)($_SESSION['market_last_request']??0); if(microtime(true)-$last<0.35) out(429,['ok'=>false,'error'=>'درخواست‌ها با فاصله کوتاه ارسال شده‌اند؛ کمی صبر کنید.']); $_SESSION['market_last_request']=microtime(true);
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
        out(200,['ok'=>true,'source'=>'TSETMC','source_url'=>$base.'/ClosingPrice/GetClosingPriceInfo/'.$code,'fetched_at'=>gmdate('c'),'unit'=>'IRR','data'=>$data]);
    }
    out(404,['ok'=>false,'error'=>'درخواست شناخته نشد.','supported_actions'=>['health','search','quote']]);
} catch(Throwable $e) {
    error_log('Boursyar market gateway: '.$e->getMessage());
    out(502,['ok'=>false,'provider'=>'TSETMC','provider_status'=>'unavailable','error'=>'دریافت داده از منبع بازار ناموفق بود.','checked_at'=>gmdate('c'),'details'=>$e->getMessage()]);
}