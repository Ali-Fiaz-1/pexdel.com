<?php
declare(strict_types=1);
define('PUBLIC_ROOT',__DIR__);
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/social.php';
require dirname(__DIR__).'/app/actions.php';
require dirname(__DIR__).'/app/public.php';
require dirname(__DIR__).'/app/admin.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' https: data:; media-src 'self'; connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');$path=rtrim($path,'/')?:'/';
// Admin and API responses are never stored; public pages may be kept by the browser (back/forward) but are re-checked each visit.
header('Cache-Control: '.(str_starts_with($path,'/admin')||str_starts_with($path,'/api')?'no-store':'private, no-cache'));
try {
    handle_actions($path);
    if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true))throw new RuntimeException('Method not allowed.',405);
    if($path==='/health')json_response(['ok'=>true,'company'=>'PEXDEL']);
    if(preg_match('~^/uploads/([a-f0-9]{24}\.(?:jpg|png|webp))$~',$path,$upload)&&is_file(UPLOAD_ROOT.'/'.$upload[1])){header('Content-Type: '.(['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][pathinfo($upload[1],PATHINFO_EXTENSION)]));header('Cache-Control: public, max-age=3600');readfile(UPLOAD_ROOT.'/'.$upload[1]);exit;}
    if($path==='/api/social'){
        social_sync();$items=array_map(fn($p)=>['platform'=>$p['platform'],'caption'=>clean($p['caption'],180),'image'=>selected_image($p),'url'=>$p['url']??'','sample'=>(bool)($p['sample']??false)],social_items());json_response(['items'=>$items]);
    }
    if(str_starts_with($path,'/admin')){render_admin($path);exit;}
    $aliases=['/contact'=>'/contact-us','/careers'=>'/career','/life-at-pixel'=>'/life-at-pexdel','/life-at-p e x d e l'=>'/life-at-pexdel','/services'=>'/about-us','/pricing'=>'/career','/works-default'=>'/life-at-pexdel','/index-design-studio'=>'/','/index-design-studio.html'=>'/','/index.html'=>'/'];
    if(isset($aliases[$path])){header('Location: '.$aliases[$path],true,301);exit;}
    if(preg_match('~^/(career|life-at-pexdel)/([a-z0-9-]+)$~',$path,$match)){
        $preview=isset($_GET['preview'])&&is_admin();$kind=$match[1]==='career'?'job':'post';$item=entry($match[2],!$preview,$kind);if(!$item)throw new RuntimeException('This page is not available.',404);
        public_header($match[1],$item['title'],$item['summary']??'');detail_page($item);public_footer();exit;
    }
    if($path==='/privacy-policy'){public_header('privacy-policy','Privacy policy','How PEXDEL collects, uses and protects information sent through this website.');privacy_page_view();public_footer();exit;}
    if($path==='/robots.txt'){header('Content-Type: text/plain; charset=UTF-8');header('Cache-Control: public, max-age=3600');echo "User-agent: *\nDisallow: /admin\nDisallow: /api/\nAllow: /\n\nSitemap: ".site_base()."/sitemap.xml\n";exit;}
    if($path==='/sitemap.xml'){
        header('Content-Type: application/xml; charset=UTF-8');header('Cache-Control: public, max-age=3600');$b=site_base();$urls=[];
        foreach(array_keys(PAGES) as $slug)$urls[]=[$b.page_url($slug),'weekly'];$urls[]=[$b.'/privacy-policy','yearly'];
        foreach(entries('post') as $p)$urls[]=[$b.'/life-at-pexdel/'.$p['slug'],'monthly'];
        foreach(entries('job') as $j)if(accepts_applications($j))$urls[]=[$b.'/career/'.$j['slug'],'daily'];
        echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';foreach($urls as [$u,$c])echo '<url><loc>'.e($u).'</loc><changefreq>'.$c.'</changefreq></url>';echo '</urlset>';exit;
    }
    $page=$path==='/'?'home':ltrim($path,'/');if(!isset(PAGES[$page]))throw new RuntimeException('This page is not available.',404);
    $content=page_content($page);public_header($page,PAGES[$page],$content['intro']);
    match($page){'home'=>home_page(),'about-us'=>about_page(),'life-at-pexdel'=>life_page(),'career'=>careers_page(),'team'=>team_page(),'contact-us'=>contact_page()};public_footer();
}catch(Throwable $ex){
    $status=$ex instanceof RuntimeException&&$ex->getCode()>=400&&$ex->getCode()<600?$ex->getCode():500;
    $message=$status===500?'We could not complete that request. Please try again.':$ex->getMessage();
    if($status===500)error_log(get_class($ex).': '.$ex->getMessage());
    if(str_starts_with($path,'/api/'))json_response(['ok'=>false,'message'=>$message],$status);
    if($_SERVER['REQUEST_METHOD']==='POST'&&str_starts_with($path,'/admin')){
        flash($message,'warning');$referer=parse_url($_SERVER['HTTP_REFERER']??'',PHP_URL_PATH)?:'/admin';if(!str_starts_with($referer,'/admin'))$referer='/admin';redirect($referer);
    }
    http_response_code($status);if($status===404){public_header('home','Page not found');echo '<section class="section wrap empty-state"><p class="eyebrow">404 / PEXDEL</p><h1>Let’s find your way.</h1><p>This page is not available.</p>';button('Back to home','/');echo '</section>';public_footer();}else{header('Content-Type: text/html; charset=UTF-8');echo '<!doctype html><html lang="en"><meta charset="UTF-8"><title>PEXDEL</title><body><h1>PEXDEL</h1><p>'.e($message).'</p><a href="/">Back to the website</a></body></html>';}
}
