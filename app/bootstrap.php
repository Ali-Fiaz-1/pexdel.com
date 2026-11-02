<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Karachi');
define('APP_ROOT',dirname(__DIR__));
if(!defined('PUBLIC_ROOT')) define('PUBLIC_ROOT',APP_ROOT.'/public');
define('DATA_ROOT',getenv('PEXDEL_DATA_DIR') ?: APP_ROOT.'/storage');
define('UPLOAD_ROOT',getenv('PEXDEL_UPLOAD_DIR') ?: PUBLIC_ROOT.'/uploads');
foreach([DATA_ROOT,DATA_ROOT.'/sessions',DATA_ROOT.'/resumes'] as $dir) if(!is_dir($dir)) mkdir($dir,0700,true);
ini_set('session.save_path',DATA_ROOT.'/sessions');
ini_set('session.use_strict_mode','1');
ini_set('session.gc_maxlifetime','7200');
session_name('pexdel_session');
session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off') || getenv('APP_ENV')==='production','samesite'=>'Lax','path'=>'/']);
if(PHP_SAPI!=='cli') session_start();

function db(): PDO {
    static $db=null;
    if($db) return $db;
    $db=new PDO('sqlite:'.DATA_ROOT.'/pexdel.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON;');
    $db->exec('CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, created_at TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS entries (id TEXT PRIMARY KEY, kind TEXT NOT NULL, slug TEXT NOT NULL, payload TEXT NOT NULL, published INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL, updated_at TEXT NOT NULL, deleted_at TEXT, UNIQUE(kind,slug));
      CREATE INDEX IF NOT EXISTS entries_kind ON entries(kind,published,deleted_at);
      CREATE TABLE IF NOT EXISTS applications (id TEXT PRIMARY KEY, job_id TEXT, job_title TEXT NOT NULL, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL, portfolio TEXT NOT NULL, message TEXT NOT NULL, resume_path TEXT, status TEXT NOT NULL, created_at TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS inquiries (id TEXT PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL, subject TEXT NOT NULL, message TEXT NOT NULL, status TEXT NOT NULL, created_at TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS limits (key TEXT PRIMARY KEY, hits INTEGER NOT NULL, expires INTEGER NOT NULL);');
    // Team access (added Oct 2026): roles, usernames and an activity log.
    $db->exec('CREATE TABLE IF NOT EXISTS activity (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, user_label TEXT NOT NULL, action TEXT NOT NULL, detail TEXT NOT NULL, ip TEXT NOT NULL, created_at TEXT NOT NULL)');
    $ucols=array_column($db->query('PRAGMA table_info(users)')->fetchAll(),'name');
    foreach(['name'=>"TEXT NOT NULL DEFAULT ''",'username'=>"TEXT NOT NULL DEFAULT ''",'role'=>"TEXT NOT NULL DEFAULT 'admin'",'active'=>'INTEGER NOT NULL DEFAULT 1','last_login'=>"TEXT NOT NULL DEFAULT ''",'session_version'=>'INTEGER NOT NULL DEFAULT 1','created_by'=>"TEXT NOT NULL DEFAULT ''"]as $col=>$def)if(!in_array($col,$ucols,true))$db->exec("ALTER TABLE users ADD COLUMN $col $def");
    // The first account is always a super admin if none exists yet.
    if(!$db->query("SELECT COUNT(*) FROM users WHERE role='super'")->fetchColumn())$db->exec("UPDATE users SET role='super' WHERE id=(SELECT MIN(id) FROM users)");
    // Extra application fields (added Oct 2026): add the columns to older databases.
    $have=array_column($db->query('PRAGMA table_info(applications)')->fetchAll(),'name');
    foreach(['city','current_role','experience','salary','availability','linkedin','cover_letter','cover_path','documents']as $col)if(!in_array($col,$have,true))$db->exec('ALTER TABLE applications ADD COLUMN '.$col." TEXT NOT NULL DEFAULT ''");
    $q=$db->prepare('SELECT value FROM settings WHERE name=?');$q->execute(['initialized']);
    if(!$q->fetchColumn()) { $db->beginTransaction();try{require_once __DIR__.'/seed.php';seed_content($db);setting('initialized',true,true);$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;} }
    // Pages added after launch (privacy policy) are created once on existing sites.
    if(!$db->query("SELECT COUNT(*) FROM entries WHERE kind='page' AND slug='privacy-policy'")->fetchColumn()){require_once __DIR__.'/seed.php';save_entry('page',privacy_page(),null,'privacy-policy');}
    return $db;
}
function setting(string $name,mixed $value=null,bool $write=false): mixed {
    if($write){$q=db()->prepare('INSERT INTO settings(name,value) VALUES(?,?) ON CONFLICT(name) DO UPDATE SET value=excluded.value');$q->execute([$name,json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);return $value;}
    $q=db()->prepare('SELECT value FROM settings WHERE name=?');$q->execute([$name]);$value=$q->fetchColumn();return $value===false?null:json_decode($value,true);
}
function e(mixed $value): string{return htmlspecialchars((string)($value??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function clean(mixed $value,int $length=500): string{return mb_substr(trim(str_replace("\0",'',(string)$value)),0,$length);}
function multiline(string $text): string{return nl2br(e(str_replace('\\n',"\n",$text)));}
function slugify(string $value): string{$ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value);return trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/','-',$ascii?:$value)),'-')?:'entry';}
function identifier():string{return bin2hex(random_bytes(12));}
function valid_date(string $value):bool{$date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);return $date!==false&&$date->format('Y-m-d')===$value;}
function validate_photo_placement(string $page,string $section):void{if($page==='library')return;if($section==='feature'&&!in_array($page,['home','career'],true))throw new RuntimeException('Feature photos are available on Home and Career. Choose another section for this page.',422);if($section==='scroll-strip'&&!in_array($page,['home','about-us'],true))throw new RuntimeException('Scrolling strips are available on Home and About us. Choose another section for this page.',422);}
function workplace_name(string $name):string{return ['about-us-01'=>'workplace-collaboration','about-us-02'=>'learning-workshop','about-us-03'=>'creative-process','about-us-04'=>'team-conversation','about-us-05'=>'team-conversation','about-us-06'=>'learning-workshop','about-us-07'=>'office-studio','about-us-08'=>'team-celebration','overview-graphic-design'=>'office-studio'][$name]??'workplace-collaboration';}
function safe_url(mixed $url): string {$url=clean($url,1800);return filter_var($url,FILTER_VALIDATE_URL)&&preg_match('~^https?://~i',$url)?$url:'';}
function safe_image(mixed $image): string{$s=clean($image,1800);return preg_match('~^/(assets/img|uploads)/[a-zA-Z0-9_.\-/]+$~',$s)&&!str_contains($s,'..')?$s:(preg_match('~^https://~i',$s)?safe_url($s):'');}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function csrf_input():string{return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function verify_csrf():void{$token=$_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(!is_string($token)||!hash_equals(csrf(),$token))throw new RuntimeException('This form expired. Refresh the page and try again.',419);}
function flash(string $message,string $type='success'):void{$_SESSION['flash']=['message'=>$message,'type'=>$type];}
function redirect(string $path):never{header('Location: '.$path,true,303);exit;}
function json_response(mixed $data,int $status=200):never{http_response_code($status);header('Content-Type: application/json');echo json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);exit;}
// Signed-in admin: the session must match an active account and its current password version.
function current_user():?array{
    static $user=false;if($user!==false)return $user;$user=null;
    if(empty($_SESSION['admin_id'])||($_SESSION['last_seen']??0)<=time()-7200)return null;
    $q=db()->prepare('SELECT id,email,name,username,role,active,session_version,last_login FROM users WHERE id=?');$q->execute([$_SESSION['admin_id']]);$row=$q->fetch();
    if(!$row||!(int)$row['active']||(int)$row['session_version']!==(int)($_SESSION['session_version']??1)){unset($_SESSION['admin_id']);return null;}
    return $user=$row;
}
function is_admin():bool{return current_user()!==null;}
function is_super():bool{return (current_user()['role']??'')==='super';}
function require_admin():void{if(!is_admin()){redirect('/admin/login');}$_SESSION['last_seen']=time();}
function require_super():void{require_admin();if(!is_super())throw new RuntimeException('Only a super admin can open this page.',403);}
function user_label(?array $u):string{if(!$u)return 'Visitor';return trim(($u['name']??'')?:($u['username']??'')?:$u['email']);}
function sign_in(array $user):void{session_regenerate_id(true);$_SESSION['admin_id']=$user['id'];$_SESSION['session_version']=(int)($user['session_version']??1);$_SESSION['last_seen']=time();db()->prepare('UPDATE users SET last_login=? WHERE id=?')->execute([date(DATE_ATOM),$user['id']]);}
function log_activity(string $action,string $detail='',?array $as=null):void{
    try{$u=$as??current_user();db()->prepare('INSERT INTO activity(user_id,user_label,action,detail,ip,created_at) VALUES(?,?,?,?,?,?)')->execute([$u['id']??null,user_label($u),clean($action,120),clean($detail,500),clean($_SERVER['REMOTE_ADDR']??'cli',60),date(DATE_ATOM)]);
        if(random_int(1,50)===1)db()->exec('DELETE FROM activity WHERE id NOT IN (SELECT id FROM activity ORDER BY id DESC LIMIT 10000)');}catch(Throwable $e){error_log('Activity log failed: '.$e->getMessage());}
}
function site_base():string{$host=preg_replace('/[^a-zA-Z0-9.:\-]/','',$_SERVER['HTTP_HOST']??'localhost');$https=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https'||($_SERVER['SERVER_PORT']??'')==='443'||!preg_match('/^(localhost|127\.|\[::1\])/',$host);return ($https?'https':'http').'://'.$host;}
// Email: real mail() on the Linux host; on Windows/local (or when PEXDEL_MAIL_LOG is set) messages are written to storage/mail-log.txt instead.
function send_mail(string $to,string $subject,string $body,string $replyTo=''):bool{
    if(!filter_var($to,FILTER_VALIDATE_EMAIL))return false;
    $from=setting('mail_from')?:('no-reply@'.preg_replace('/^www\.|:\d+$/','',$_SERVER['HTTP_HOST']??'pexdel.com'));
    $headers=['From: PEXDEL <'.$from.'>','MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8','Content-Transfer-Encoding: 8bit','X-Mailer: PEXDEL website'];
    if($replyTo&&filter_var($replyTo,FILTER_VALIDATE_EMAIL))$headers[]='Reply-To: '.$replyTo;
    $subject=str_replace(["\r","\n"],' ',$subject);
    if(PHP_OS_FAMILY==='Windows'||getenv('PEXDEL_MAIL_LOG')){file_put_contents(DATA_ROOT.'/mail-log.txt',"==== ".date(DATE_ATOM)."\nTo: $to\nSubject: $subject\n".implode("\n",$headers)."\n\n$body\n\n",FILE_APPEND|LOCK_EX);return true;}
    $ok=@mail($to,'=?UTF-8?B?'.base64_encode($subject).'?=',$body,implode("\r\n",$headers),'-f'.$from);if(!$ok)error_log('PEXDEL mail failed to '.$to);return $ok;
}
function strong_password(string $p):?string{if(strlen($p)<12)return 'Use a password of at least 12 characters.';if(!preg_match('/[A-Za-z]/',$p)||!preg_match('/[0-9]/',$p))return 'Use a password with both letters and numbers.';return null;}
function local_request():bool{return in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)&&PHP_SAPI==='cli-server';}
function rate_limit(string $action,int $max,int $seconds,bool $increment=true):void {
    $key=hash('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'cli'));
    $q=db()->prepare('SELECT * FROM limits WHERE key=?');$q->execute([$key]);$row=$q->fetch();
    if($row&&$row['expires']>time()&&$row['hits']>=$max)throw new RuntimeException('Too many attempts. Please try again later.',429);
    if($increment){$hits=$row&&$row['expires']>time()?$row['hits']+1:1;$expires=$row&&$row['expires']>time()?$row['expires']:time()+$seconds;$q=db()->prepare('INSERT INTO limits(key,hits,expires) VALUES(?,?,?) ON CONFLICT(key) DO UPDATE SET hits=excluded.hits,expires=excluded.expires');$q->execute([$key,$hits,$expires]);}
}
// Cached per request; save_entry() clears the cache.
function entries(string $kind,bool $public=true,bool $archived=false,bool $flush=false):array {
    static $cache=[];if($flush){$cache=[];return [];}$ck=$kind.'|'.(int)$public.'|'.(int)$archived;if(isset($cache[$ck]))return $cache[$ck];
    $sql='SELECT * FROM entries WHERE kind=? AND deleted_at IS '.($archived?'NOT NULL':'NULL');if($public)$sql.=' AND published=1';$sql.=' ORDER BY created_at DESC,rowid DESC';
    $q=db()->prepare($sql);$q->execute([$kind]);$out=[];foreach($q->fetchAll() as $row){$p=json_decode($row['payload'],true)?:[];$out[]=array_merge($p,['id'=>$row['id'],'kind'=>$kind,'slug'=>$row['slug'],'published'=>(bool)$row['published'],'created_at'=>$row['created_at'],'updated_at'=>$row['updated_at'],'deleted_at'=>$row['deleted_at']]);}
    usort($out,fn($a,$b)=>($a['sort']??0)<=>($b['sort']??0)?:strcmp($b['date']??$b['created_at'],$a['date']??$a['created_at']));return $cache[$ck]=$out;
}
function entry(string $id,bool $public=false,?string $kind=null):?array{$q=db()->prepare('SELECT * FROM entries WHERE (id=? OR slug=?) AND deleted_at IS NULL'.($public?' AND published=1':'').($kind?' AND kind=?':''));$args=[$id,$id];if($kind)$args[]=$kind;$q->execute($args);$r=$q->fetch();return $r?array_merge(json_decode($r['payload'],true)?:[],['id'=>$r['id'],'kind'=>$r['kind'],'slug'=>$r['slug'],'published'=>(bool)$r['published']]):null;}
function page_content(string $slug):array{foreach(entries('page')as $p)if($p['slug']===$slug)return $p;return ['title'=>'PEXDEL','intro'=>'','body'=>'','eyebrow'=>''];}
function save_entry(string $kind,array $payload,?string $id=null,?string $slug=null):string {
    $id=$id?:identifier();$current=entry($id);$base=$slug?:($current['slug']??slugify($payload['title']??$payload['name']??'image'));
    if(!$current&&!$slug){$check=db()->prepare('SELECT COUNT(*) FROM entries WHERE kind=? AND slug=?');$check->execute([$kind,$base]);if($check->fetchColumn())$base.='-'.substr($id,0,6);}
    $now=date(DATE_ATOM);$q=db()->prepare('INSERT INTO entries(id,kind,slug,payload,published,created_at,updated_at) VALUES(?,?,?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET payload=excluded.payload,published=excluded.published,updated_at=excluded.updated_at');
    $q->execute([$id,$kind,$base,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),!empty($payload['published'])?1:0,$now,$now]);entries('',flush:true);return $id;
}
function selected_image(array $row):string{if(!empty($row['media_id'])){$m=entry((string)$row['media_id'],true);if($m&&$m['kind']==='media')return safe_image($m['image']??'');}return safe_image($row['image']??'')?:'/assets/img/workplace/workplace-collaboration.webp';}
function page_media(string $page,string $section):array{return array_values(array_filter(entries('media'),fn($m)=>($m['page']??'')===$page&&($m['section']??'')===$section));}
function hero_image(string $page):string{$m=page_media($page,'hero');return $m?selected_image($m[0]):'/assets/img/workplace/workplace-collaboration.webp';}
function section_image(string $page,string $section,string $fallback):string{$m=page_media($page,$section);return $m?selected_image($m[0]):$fallback;}
function job_open(array $job):bool{return ($job['status']??'open')==='open'&&empty($job['sample'])&&(!($job['closing_date']??'')||$job['closing_date']>=date('Y-m-d'));}
// Any published, open, unexpired job takes applications (sample roles too, so the flow works before real roles are posted).
function accepts_applications(array $job):bool{return !empty($job['published'])&&($job['status']??'open')==='open'&&(!($job['closing_date']??'')||$job['closing_date']>=date('Y-m-d'));}
function real_jobs():array{return array_values(array_filter(entries('job'),'job_open'));}
function private_key():string{$file=DATA_ROOT.'/encryption.key';if(!is_file($file)){file_put_contents($file,random_bytes(32),LOCK_EX);chmod($file,0600);}return file_get_contents($file);}
function encrypt_secret(string $value):string{$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($value,'aes-256-gcm',private_key(),OPENSSL_RAW_DATA,$iv,$tag);return base64_encode($iv.$tag.$cipher);}
function decrypt_secret(?string $value):string{if(!$value)return '';$bytes=base64_decode($value,true);if(!$bytes||strlen($bytes)<28)return '';return openssl_decrypt(substr($bytes,28),'aes-256-gcm',private_key(),OPENSSL_RAW_DATA,substr($bytes,0,12),substr($bytes,12,16))?:'';}
function upload_file(string $field,bool $resume=false):?array {
    $file=$_FILES[$field]??null;if(!$file||$file['error']===UPLOAD_ERR_NO_FILE)return null;if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('The upload could not be completed. Choose a file under 5 MB.',422);
    if($file['size']>5*1024*1024)throw new RuntimeException('Choose a file under 5 MB.',422);
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$types=$resume?['application/pdf'=>'pdf']:['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];if(!isset($types[$mime]))throw new RuntimeException($resume?'Upload your CV as a PDF.':'Upload a JPG, PNG or WebP image.',422);
    if(!$resume&&(!getimagesize($file['tmp_name'])||getimagesize($file['tmp_name'])[0]>12000||getimagesize($file['tmp_name'])[1]>12000))throw new RuntimeException('Choose a valid image up to 12,000 pixels wide or tall.',422);
    $name=identifier().'.'.$types[$mime];$dir=$resume?DATA_ROOT.'/resumes':UPLOAD_ROOT;if(!is_dir($dir))mkdir($dir,0755,true);if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name))throw new RuntimeException('The file could not be saved. Please try again.',500);
    return ['path'=>$resume?$name:'/uploads/'.$name,'name'=>clean(basename($file['name']),120),'mime'=>$mime];
}
const APPLY_EXPERIENCE=['Fresh graduate / no experience','Less than 1 year','1–2 years','2–4 years','4–6 years','6+ years'];
const APPLY_AVAILABILITY=['Immediately','Within 1 week','Within 2 weeks','Within 1 month','More than 1 month'];
// Private applicant documents (CV, cover letter, certificates). $images also allows JPG/PNG.
const DOC_TYPES=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','jpg'=>'image/jpeg','png'=>'image/png'];
function document_extension(string $tmp,string $original,bool $images):?string {
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);$ext=strtolower(pathinfo($original,PATHINFO_EXTENSION));$head=(string)file_get_contents($tmp,false,null,0,8);
    if($mime==='application/pdf'&&str_starts_with($head,'%PDF'))return 'pdf';
    if($ext==='docx'&&str_starts_with($head,"PK\x03\x04")&&in_array($mime,[DOC_TYPES['docx'],'application/zip','application/octet-stream'],true))return 'docx';
    if($ext==='doc'&&str_starts_with($head,"\xD0\xCF\x11\xE0")&&in_array($mime,['application/msword','application/CDFV2','application/x-ole-storage','application/vnd.ms-office','application/octet-stream'],true))return 'doc';
    if($images&&$mime==='image/jpeg'&&@getimagesize($tmp))return 'jpg';
    if($images&&$mime==='image/png'&&@getimagesize($tmp))return 'png';
    return null;
}
function store_document(array $file,string $label,bool $images=false):array {
    if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('The '.$label.' could not be uploaded. Each file must be under 5 MB.',422);
    if($file['size']>5*1024*1024)throw new RuntimeException('The '.$label.' must be under 5 MB.',422);
    $ext=document_extension($file['tmp_name'],(string)$file['name'],$images);if(!$ext)throw new RuntimeException('Upload the '.$label.' as a PDF or Word file'.($images?', or a JPG/PNG image':'').'.',422);
    $name=identifier().'.'.$ext;$dir=DATA_ROOT.'/resumes';if(!is_dir($dir))mkdir($dir,0700,true);
    if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name))throw new RuntimeException('The file could not be saved. Please try again.',500);
    return ['path'=>$name,'name'=>clean(basename((string)$file['name']),120)];
}
function uploaded_files(string $field):array {
    $f=$_FILES[$field]??null;if(!$f)return [];if(!is_array($f['name']))return $f['error']===UPLOAD_ERR_NO_FILE?[]:[$f];
    $out=[];foreach($f['name'] as $i=>$n)if(($f['error'][$i]??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE)$out[]=['name'=>$n,'type'=>$f['type'][$i],'tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]];return $out;
}

db();
