<?php
declare(strict_types=1);

function graph_get(string $host,string $path,array $query,string $token):array {
    if(!in_array($host,['graph.instagram.com','graph.facebook.com'],true))throw new RuntimeException('Unsupported social provider.');
    $url='https://'.$host.'/'.$path.'?'.http_build_query($query);
    $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Accept: application/json']]);
    $body=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);$failed=curl_errno($ch);curl_close($ch);
    if($failed)throw new RuntimeException('The social provider could not be reached. The last successful posts are still available.');
    $data=json_decode($body?:'',true);if($code<200||$code>=300||!is_array($data)||isset($data['error'])){
        $message=$data['error']['message']??'Check the account ID, API version, permissions and token.';
        $message=clean(str_replace($token,'[hidden]',(string)$message),260);throw new RuntimeException('Connection needs attention: '.$message);
    }
    return $data;
}
function social_items():array{$rows=entries('social');$real=array_values(array_filter($rows,fn($p)=>empty($p['sample'])));$items=$real?:$rows;usort($items,fn($a,$b)=>(strtotime($b['published_at']??$b['date']??'')?:0)<=>(strtotime($a['published_at']??$a['date']??'')?:0));return array_slice($items,0,12);}
function social_sync(bool $force=false):array {
    $last=(int)(setting('social_last_attempt')?:0);$interval=max(5,(int)(setting('social_interval')?:15))*60;
    if(!$force&&$last>time()-$interval)return ['status'=>'cached','count'=>count(social_items())];
    $ig=decrypt_secret(setting('ig_token'));$fb=decrypt_secret(setting('fb_token'));
    if(!$ig&&!$fb)return ['status'=>'not_connected','count'=>0];
    $lock=fopen(DATA_ROOT.'/social.lock','c+');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return ['status'=>'busy'];
    setting('social_last_attempt',time(),true);$count=0;$errors=[];$success=[];
    $version=(string)(setting('graph_version')?:'v25.0');if(!preg_match('/^v\d+\.\d+$/',$version))$version='v25.0';
    $sources=[];
    if($ig)$sources[]=['Instagram',setting('ig_mode')==='facebook'?'graph.facebook.com':'graph.instagram.com',(string)(setting('ig_account_id')?:'me'),'media',$ig,'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,children{media_type,media_url,thumbnail_url}'];
    if($fb&&setting('fb_page_id'))$sources[]=['Facebook','graph.facebook.com',(string)setting('fb_page_id'),'posts',$fb,'id,message,created_time,permalink_url,full_picture,attachments{media,type,url,subattachments}'];
    foreach($sources as [$platform,$host,$account,$edge,$token,$fields]){
        try{
            if(!preg_match('/^(?:me|[0-9]+)$/',$account))throw new RuntimeException('Use the numeric account or Page ID.');
            $response=graph_get($host,$version.'/'.$account.'/'.$edge,['fields'=>$fields,'limit'=>12],$token);
            if(!isset($response['data'])||!is_array($response['data']))throw new RuntimeException('The provider returned no media list.');
            foreach($response['data'] as $post){
                $external=clean($post['id']??'',100);if(!$external)continue;$image='';$caption='';$url='';$date='';$children=[];
                if($platform==='Instagram'){$type=$post['media_type']??'';$image=$type==='VIDEO'?($post['thumbnail_url']??''):($post['media_url']??'');foreach($post['children']['data']??[] as $child){$picture=($child['media_type']??'')==='VIDEO'?($child['thumbnail_url']??''):($child['media_url']??'');if(safe_url($picture))$children[]=safe_url($picture);}$caption=$post['caption']??'';$url=$post['permalink']??'';$date=$post['timestamp']??'';}
                else{$image=$post['full_picture']??$post['attachments']['data'][0]['media']['image']['src']??'';$caption=$post['message']??'';$url=$post['permalink_url']??'';$date=$post['created_time']??'';foreach($post['attachments']['data'][0]['subattachments']['data']??[] as $child){$picture=$child['media']['image']['src']??'';if(safe_url($picture))$children[]=safe_url($picture);}}
                $slug=strtolower($platform).'-'.slugify($external);$current=entry($slug,false,'social');
                $payload=['platform'=>$platform,'external_id'=>$external,'caption'=>clean($caption,3000),'image'=>safe_url($image),'gallery'=>$children,'url'=>safe_url($url),'date'=>$date?date('Y-m-d',strtotime($date)):date('Y-m-d'),'published_at'=>$date?:date(DATE_ATOM),'published'=>true,'sample'=>false];
                save_entry('social',$payload,$current['id']??null,$slug);$count++;
            }
            $success[]=$platform;
        }catch(Throwable $e){$errors[]=$platform.': '.$e->getMessage();}
    }
    if($success)setting('social_last_sync',date(DATE_ATOM),true);
    setting('social_last_error',implode(' ',$errors),true);flock($lock,LOCK_UN);fclose($lock);
    return ['status'=>$errors?($success?'partial':'error'):'synced','count'=>$count,'sources'=>$success,'message'=>implode(' ',$errors)];
}
