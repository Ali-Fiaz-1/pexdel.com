<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('PUBLIC_ROOT',is_dir(dirname(__DIR__).'/public')?dirname(__DIR__).'/public':dirname(__DIR__).'/public_html');
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/social.php';
$result=social_sync(true);
echo json_encode(['status'=>$result['status'],'count'=>$result['count']??0],JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($result['status']==='error'?1:0);
