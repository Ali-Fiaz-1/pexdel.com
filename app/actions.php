<?php
declare(strict_types=1);

function handle_actions(string $path):void {
    if($_SERVER['REQUEST_METHOD']!=='POST')return;
    verify_csrf();
    if($path==='/admin/setup'){
        rate_limit('setup',8,900);
        if(db()->query('SELECT COUNT(*) FROM users')->fetchColumn())throw new RuntimeException('The administrator account is already set up.',403);
        $key=getenv('PEXDEL_SETUP_KEY')?:'';if(!$key&&is_file(DATA_ROOT.'/setup-key.txt'))$key=trim(file_get_contents(DATA_ROOT.'/setup-key.txt'));if(!local_request()&&(!$key||strlen($key)<20||!hash_equals($key,(string)($_POST['setup_key']??''))))throw new RuntimeException('Enter the setup key configured on your hosting account.',403);
        $email=strtolower(clean($_POST['email']??'',200));$password=(string)($_POST['password']??'');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12)throw new RuntimeException('Use a valid email and a password of at least 12 characters.',422);
        $q=db()->prepare("INSERT INTO users(email,password_hash,created_at,name,username,role,active) VALUES(?,?,?,?,?,'super',1)");$q->execute([$email,password_hash($password,PASSWORD_DEFAULT),date(DATE_ATOM),'',strtolower(explode('@',$email)[0])]);
        $user=['id'=>db()->lastInsertId(),'email'=>$email,'session_version'=>1];sign_in($user);log_activity('Created the first super admin account',$email,$user);flash('Your admin account is ready. Welcome to PEXDEL.');redirect('/admin');
    }
    if($path==='/admin/login'){
        rate_limit('login',8,900);$login=strtolower(clean($_POST['email']??'',200));$q=db()->prepare('SELECT * FROM users WHERE email=? OR (username<>\'\' AND username=?)');$q->execute([$login,$login]);$user=$q->fetch();
        if(!$user||!password_verify((string)($_POST['password']??''),$user['password_hash'])){log_activity('Failed sign-in attempt','Tried: '.$login,['id'=>$user['id']??null,'email'=>$login?:'unknown']);throw new RuntimeException('The email/username or password is incorrect.',422);}
        if(!(int)$user['active']){log_activity('Blocked sign-in (account disabled)',$user['email'],$user);throw new RuntimeException('This account is disabled. Ask a super admin to enable it.',403);}
        sign_in($user);log_activity('Signed in','',$user);redirect('/admin');
    }
    if($path==='/admin/logout'){if($u=current_user())log_activity('Signed out','',$u);$_SESSION=[];session_regenerate_id(true);redirect('/admin/login');}
    if($path==='/api/contact'){
        rate_limit('contact',6,900);if(!empty($_POST['website']))json_response(['ok'=>true,'message'=>'Your message has been received.']);
        $name=clean($_POST['name']??'',120);$email=clean($_POST['email']??'',200);$message=clean($_POST['message']??'',6000);$subject=clean($_POST['subject']??'General inquiry',160);
        if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($message)<10)throw new RuntimeException('Enter your name, a valid email and a message of at least 10 characters.',422);
        $q=db()->prepare('INSERT INTO inquiries(id,name,email,subject,message,status,created_at) VALUES(?,?,?,?,?,?,?)');$q->execute([identifier(),$name,$email,$subject,$message,'new',date(DATE_ATOM)]);
        if(setting('notify_alerts')!==false)send_mail(setting('email')?:'hr@pexdel.com','New website message: '.$subject.' from '.$name,"A new message was sent from the PEXDEL website.\n\nName: $name\nEmail: $email\nTopic: $subject\n\n$message\n\nReply to this email to answer $name directly, or open the admin inbox:\n".site_base()."/admin/messages\n",$email);
        json_response(['ok'=>true,'message'=>'Thank you. Your message has been received by PEXDEL.']);
    }
    if($path==='/api/apply'){
        rate_limit('apply',5,1800);if(!empty($_POST['website']))json_response(['ok'=>true,'message'=>'Your application has been received.']);
        $job=entry(clean($_POST['job_id']??'',80),true);if(!$job||$job['kind']!=='job'||!accepts_applications($job))throw new RuntimeException('This role is not accepting applications.',422);
        $name=clean($_POST['name']??'',120);$email=clean($_POST['email']??'',200);$phone=clean($_POST['phone']??'',60);$city=clean($_POST['city']??'',120);
        $role=clean($_POST['current_role']??'',160);$experience=clean($_POST['experience']??'',40);$salary=clean($_POST['salary']??'',80);$availability=clean($_POST['availability']??'',40);
        $linkedin=safe_url($_POST['linkedin']??'');$portfolio=safe_url($_POST['portfolio']??'');$cover=clean($_POST['cover_letter']??'',8000);$message=clean($_POST['message']??'',6000);
        if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter your full name and a valid email address.',422);
        if(!preg_match('/^\+?[0-9 ()\-]{7,20}$/',$phone))throw new RuntimeException('Enter a valid phone number, for example +92 300 1234567.',422);
        if(!$city)throw new RuntimeException('Enter the city you live in.',422);
        if(!in_array($experience,APPLY_EXPERIENCE,true))throw new RuntimeException('Choose your years of experience.',422);
        if(!in_array($availability,APPLY_AVAILABILITY,true))throw new RuntimeException('Choose when you could start.',422);
        foreach(['linkedin'=>$linkedin,'portfolio'=>$portfolio]as $k=>$v)if(trim((string)($_POST[$k]??''))!==''&&!$v)throw new RuntimeException('Enter a full link starting with https:// for your '.($k==='linkedin'?'LinkedIn profile':'portfolio').'.',422);
        if(empty($_POST['consent']))throw new RuntimeException('Confirm the application consent to continue.',422);
        $cvFiles=uploaded_files('resume');if(!$cvFiles)throw new RuntimeException('Attach your CV as a PDF or Word file under 5 MB.',422);
        $coverFiles=uploaded_files('cover_file');if(!$coverFiles&&mb_strlen($cover)<30)throw new RuntimeException('Add a cover letter: write at least a few sentences or upload a file.',422);
        $extra=uploaded_files('documents');if(count($extra)>3)throw new RuntimeException('Attach up to 3 additional documents.',422);
        $resume=store_document($cvFiles[0],'CV');$coverDoc=$coverFiles?store_document($coverFiles[0],'cover letter'):null;$docs=[];foreach($extra as $f)$docs[]=store_document($f,'additional document',true);
        $q=db()->prepare('INSERT INTO applications(id,job_id,job_title,name,email,phone,portfolio,message,resume_path,status,created_at,city,current_role,experience,salary,availability,linkedin,cover_letter,cover_path,documents) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $q->execute([identifier(),$job['id'],$job['title'].(!empty($job['sample'])?' (sample role)':''),$name,$email,$phone,$portfolio,$message,$resume['path'],'new',date(DATE_ATOM),$city,$role,$experience,$salary,$availability,$linkedin,$cover,$coverDoc['path']??'',json_encode($docs,JSON_UNESCAPED_UNICODE)]);
        $files=1+($coverDoc?1:0)+count($docs);
        if(setting('notify_alerts')!==false)send_mail(($job['apply_email']??'')?:(setting('careers_email')?:(setting('email')?:'hr@pexdel.com')),'New application: '.$job['title'].' — '.$name,
          "A new job application was sent from the PEXDEL website.\n\nRole: {$job['title']}".(!empty($job['sample'])?' (sample role)':'')."\nName: $name\nEmail: $email\nPhone: $phone\nCity: $city\nCurrent role: ".($role?:'—')."\nExperience: $experience\nExpected salary: ".($salary?'PKR '.$salary:'—')."\nCan start: $availability\nLinkedIn: ".($linkedin?:'—')."\nPortfolio: ".($portfolio?:'—')."\nFiles attached in the admin: $files\n\nCover letter:\n".($cover?:'(uploaded as a file)')."\n\nOpen the application, CV and documents in the admin:\n".site_base()."/admin/applications\n",$email);
        if(setting('applicant_autoreply')!==false)send_mail($email,'We received your application for '.$job['title'],
          "Dear $name,\n\nThank you for applying for the {$job['title']} role at PEXDEL. We have received your application and documents.\n\nOur HR team reviews every application carefully. If your profile matches what we are looking for, we will contact you by email or phone to arrange the next step.\n\nIf you have any questions, reply to this email or write to ".(setting('careers_email')?:'hr@pexdel.com').".\n\nKind regards,\nHR Team, PEXDEL\n".site_base()."\n",setting('careers_email')?:'hr@pexdel.com');
        json_response(['ok'=>true,'message'=>'Thank you, '.$name.'. Your application for '.$job['title'].' has been received. Our HR team will review it and contact you if your profile is shortlisted.']);
    }
    if(str_starts_with($path,'/admin/'))require_admin();
    if($path==='/admin/save'){
        $kind=clean($_POST['kind']??'',30);$allowed=['page','post','job','team','section','media'];if(!in_array($kind,$allowed,true))throw new RuntimeException('Unsupported content type.',422);
        $id=clean($_POST['id']??'',80)?:null;$current=$id?entry($id):null;if($id&&(!$current||$current['kind']!==$kind))throw new RuntimeException('Content not found.',404);
        $fields=[
          'page'=>['eyebrow'=>120,'title'=>180,'intro'=>1200,'section_title'=>180,'body'=>10000],
          'post'=>['title'=>180,'summary'=>1000,'body'=>20000,'category'=>80,'date'=>20,'location'=>200,'media_id'=>80],
          'job'=>['title'=>180,'department'=>100,'employment'=>60,'location'=>160,'workplace'=>80,'summary'=>1000,'body'=>16000,'responsibilities'=>8000,'requirements'=>8000,'benefits'=>8000,'closing_date'=>20,'apply_email'=>200,'status'=>30],
          'team'=>['name'=>120,'title'=>180,'department'=>100,'bio'=>5000,'media_id'=>80,'linkedin'=>1800],
          'section'=>['title'=>180,'body'=>12000,'page'=>60,'type'=>30,'media_id'=>80,'button_label'=>80,'button_url'=>200],
          'media'=>['title'=>180,'alt'=>200,'page'=>60,'section'=>50],
        ];$payload=$current?:[];unset($payload['id'],$payload['kind'],$payload['slug'],$payload['deleted_at']);
        foreach($fields[$kind] as $field=>$limit)$payload[$field]=clean($_POST[$field]??'',$limit);
        $payload['published']=isset($_POST['published']);$payload['sample']=isset($_POST['sample']);$payload['featured']=isset($_POST['featured']);$payload['sort']=(int)($_POST['sort']??0);
        if($kind==='page')$payload['published']=true;
        $pageSlugs=['home','about-us','life-at-pexdel','career','team','contact-us'];
        if(in_array($kind,['section','media'],true)&&!in_array($payload['page'],array_merge($pageSlugs,['library']),true))throw new RuntimeException('Choose a page for this content.',422);
        if($kind==='section'&&!in_array($payload['type'],['text-image','gallery','call-to-action'],true))throw new RuntimeException('Choose a valid section type.',422);
        if($kind==='section'&&$payload['button_url']&&!in_array($payload['button_url'],['/','/about-us','/life-at-pexdel','/career','/team','/contact-us'],true))throw new RuntimeException('Choose one of the six website pages for the button.',422);
        if($kind==='media'&&!in_array($payload['section'],['hero','gallery','events','team','general','feature','scroll-strip'],true))throw new RuntimeException('Choose an image section.',422);
        if($kind==='media')validate_photo_placement($payload['page'],$payload['section']);
        if($kind==='job'){
            if(!in_array($payload['status'],['open','closed'],true))$payload['status']='open';
            if($payload['apply_email']&&!filter_var($payload['apply_email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid application contact email.',422);
            if($payload['closing_date']&&!valid_date($payload['closing_date']))throw new RuntimeException('Choose a valid closing date.',422);
            if($payload['published']&&!$payload['sample'])foreach(['department','location','employment','body','requirements']as $required)if(empty($payload[$required]))throw new RuntimeException('Add the department, location, job type, description and requirements before publishing a live job.',422);
        }
        if($kind==='post'&&$payload['date']&&!valid_date($payload['date']))throw new RuntimeException('Choose a valid post or event date.',422);
        if($kind==='team')$payload['linkedin']=safe_url($payload['linkedin']);
        if(empty($payload['title'])&&empty($payload['name']))throw new RuntimeException('Add a title or name before saving.',422);
        if($kind==='page'&&(!$current||!in_array($current['slug'],array_merge($pageSlugs,['privacy-policy']),true)))throw new RuntimeException('Choose an existing page.',422);
        $savedId=save_entry($kind,$payload,$id);log_activity(($current?'Edited ':'Added ').['page'=>'page','post'=>'story','job'=>'job','team'=>'team profile','section'=>'page section','media'=>'photo'][$kind].($payload['published']?'':' (draft)'),(string)($payload['title']??$payload['name']??''));flash('Saved. '.($payload['published']?'The published content is available on the website.':'This item is saved as a draft.'));
        redirect('/admin/'.(['page'=>'pages?page='.($current['slug']??'home'),'post'=>'posts','job'=>'jobs','team'=>'team','section'=>'sections','media'=>'media'][$kind]));
    }
    if($path==='/admin/media/upload'){
        $page=clean($_POST['page']??'library',60);$section=clean($_POST['section']??'gallery',50);
        if(!in_array($page,['home','about-us','life-at-pexdel','career','team','contact-us','library'],true)||!in_array($section,['hero','gallery','events','team','general','feature','scroll-strip'],true))throw new RuntimeException('Choose a valid page and image section.',422);
        validate_photo_placement($page,$section);
        $file=upload_file('image');if(!$file)throw new RuntimeException('Choose an image to upload.',422);
        save_entry('media',['title'=>clean($_POST['title']??'',180)?:$file['name'],'alt'=>clean($_POST['alt']??'',200)?:'PEXDEL photo','image'=>$file['path'],'page'=>$page,'section'=>$section,'published'=>isset($_POST['published']),'sample'=>false,'sort'=>(int)($_POST['sort']??0)],null);log_activity('Uploaded photo',$page.' / '.$section.': '.($file['name']??''));
        flash('Image uploaded. Its page and section placement have been saved.');redirect('/admin/media');
    }
    if($path==='/admin/archive'||$path==='/admin/restore'){
        $id=clean($_POST['id']??'',80);$q=db()->prepare('SELECT kind FROM entries WHERE id=?');$q->execute([$id]);$kind=$q->fetchColumn();if(!$kind||$kind==='page')throw new RuntimeException('That item cannot be archived.',422);
        $q=db()->prepare('UPDATE entries SET deleted_at=?,updated_at=? WHERE id=?');$q->execute([$path==='/admin/archive'?date(DATE_ATOM):null,date(DATE_ATOM),$id]);entries('',flush:true);$it=entry($id)?:[];if(!$it){$p=db()->prepare('SELECT payload FROM entries WHERE id=?');$p->execute([$id]);$it=json_decode((string)$p->fetchColumn(),true)?:[];}log_activity(($path==='/admin/archive'?'Archived ':'Restored ').$kind,(string)($it['title']??$it['name']??$id));flash($path==='/admin/archive'?'Item archived. You can restore it from the archived list.':'Item restored.');redirect('/admin/'.(['post'=>'posts','job'=>'jobs','team'=>'team','section'=>'sections','media'=>'media'][$kind]??''));
    }
    if($path==='/admin/inbox/status'){
        $type=($_POST['type']??'')==='application'?'applications':'inquiries';$allowed=$type==='applications'?['new','reviewing','shortlisted','not-selected']:['new','read','replied'];$status=clean($_POST['status']??'',30);if(!in_array($status,$allowed,true))throw new RuntimeException('Choose a valid status.',422);
        $q=db()->prepare('UPDATE '.$type.' SET status=? WHERE id=?');$q->execute([$status,clean($_POST['id']??'',80)]);$n=db()->prepare('SELECT name FROM '.$type.' WHERE id=?');$n->execute([clean($_POST['id']??'',80)]);log_activity('Set '.($type==='applications'?'application':'message').' status to '.$status,(string)$n->fetchColumn());flash('Status updated.');redirect('/admin/'.($type==='applications'?'applications':'messages'));
    }
    if($path==='/admin/settings/save'){
        foreach(['email','careers_email'] as $field){$value=clean($_POST[$field]??'',200);if($value&&!filter_var($value,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email address.',422);setting($field,$value,true);}
        foreach(['phone','whatsapp','address','tagline'] as $field)setting($field,clean($_POST[$field]??'',400),true);
        foreach(['instagram_url','facebook_url','pinterest_url','threads_url','linkedin_url'] as $field)setting($field,safe_url($_POST[$field]??''),true);
        foreach(['yellow','orange','charcoal'] as $field){$value=clean($_POST[$field]??'',10);if(!preg_match('/^#[0-9a-f]{6}$/i',$value))throw new RuntimeException('Choose a valid brand color.',422);setting($field,$value,true);}
        $from=clean($_POST['mail_from']??'',200);if($from&&!filter_var($from,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid sender email address.',422);setting('mail_from',$from,true);
        setting('notify_alerts',isset($_POST['notify_alerts']),true);setting('applicant_autoreply',isset($_POST['applicant_autoreply']),true);
        log_activity('Updated company settings');flash('Company details and brand colors saved.');redirect('/admin/settings');
    }
    if($path==='/admin/password'){
        $q=db()->prepare('SELECT * FROM users WHERE id=?');$q->execute([$_SESSION['admin_id']]);$user=$q->fetch();$password=(string)($_POST['password']??'');if(!password_verify((string)($_POST['current_password']??''),$user['password_hash'])||strlen($password)<12)throw new RuntimeException('Enter your current password and a new password of at least 12 characters.',422);
        if($weak=strong_password($password))throw new RuntimeException($weak,422);
        $q=db()->prepare('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?');$q->execute([password_hash($password,PASSWORD_DEFAULT),$user['id']]);$_SESSION['session_version']=(int)$user['session_version']+1;session_regenerate_id(true);log_activity('Changed own password');flash('Password updated. Other devices signed in to this account have been signed out.');redirect('/admin/settings');
    }
    if($path==='/admin/profile'){
        $u=current_user();$name=clean($_POST['name']??'',80);$username=strtolower(clean($_POST['username']??'',40));$email=strtolower(clean($_POST['email']??'',200));
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email address.',422);
        if($username&&!preg_match('/^[a-z0-9._-]{3,40}$/',$username))throw new RuntimeException('Usernames use 3–40 letters, numbers, dots, dashes or underscores.',422);
        $dup=db()->prepare("SELECT COUNT(*) FROM users WHERE id<>? AND (email=? OR (?<>'' AND username=?))");$dup->execute([$u['id'],$email,$username,$username]);if($dup->fetchColumn())throw new RuntimeException('That email or username is already used by another account.',422);
        db()->prepare('UPDATE users SET name=?,username=?,email=? WHERE id=?')->execute([$name,$username,$email,$u['id']]);log_activity('Updated own profile',$email);flash('Your profile is saved.');redirect('/admin/settings');
    }
    // Users & access: super admins only
    if(str_starts_with($path,'/admin/users/')){
        require_super();$me=current_user();
        $target=null;if($path!=='/admin/users/save'){$q=db()->prepare('SELECT * FROM users WHERE id=?');$q->execute([(int)($_POST['id']??0)]);$target=$q->fetch();if(!$target)throw new RuntimeException('Account not found.',404);}
        $supers=fn()=>(int)db()->query("SELECT COUNT(*) FROM users WHERE role='super' AND active=1")->fetchColumn();
        if($path==='/admin/users/save'){
            $name=clean($_POST['name']??'',80);$username=strtolower(clean($_POST['username']??'',40));$email=strtolower(clean($_POST['email']??'',200));$password=(string)($_POST['password']??'');$role=($_POST['role']??'')==='super'?'super':'admin';
            if(!$name)throw new RuntimeException('Enter the person’s name.',422);
            if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email address.',422);
            if(!preg_match('/^[a-z0-9._-]{3,40}$/',$username))throw new RuntimeException('Usernames use 3–40 letters, numbers, dots, dashes or underscores.',422);
            if($weak=strong_password($password))throw new RuntimeException($weak,422);
            $dup=db()->prepare('SELECT COUNT(*) FROM users WHERE email=? OR username=?');$dup->execute([$email,$username]);if($dup->fetchColumn())throw new RuntimeException('That email or username already has an account.',422);
            db()->prepare('INSERT INTO users(email,password_hash,created_at,name,username,role,active,created_by) VALUES(?,?,?,?,?,?,1,?)')->execute([$email,password_hash($password,PASSWORD_DEFAULT),date(DATE_ATOM),$name,$username,$role,user_label($me)]);
            log_activity('Added '.($role==='super'?'super admin':'admin').' account',"$name ($email)");flash("$name can now sign in with $email or the username $username.");redirect('/admin/users');
        }
        if($path==='/admin/users/reset'){
            $password=(string)($_POST['password']??'');if($weak=strong_password($password))throw new RuntimeException($weak,422);
            db()->prepare('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$target['id']]);
            if((int)$target['id']===(int)$me['id'])$_SESSION['session_version']=(int)$target['session_version']+1;
            log_activity('Reset password',user_label($target).' ('.$target['email'].')');flash('Password reset for '.user_label($target).'. They have been signed out everywhere; share the new password with them privately.');redirect('/admin/users');
        }
        if($path==='/admin/users/toggle'){
            if((int)$target['id']===(int)$me['id'])throw new RuntimeException('You cannot disable your own account.',422);
            $enable=!(int)$target['active'];if(!$enable&&$target['role']==='super'&&$supers()<=1)throw new RuntimeException('Keep at least one active super admin.',422);
            db()->prepare('UPDATE users SET active=?,session_version=session_version+1 WHERE id=?')->execute([$enable?1:0,$target['id']]);
            log_activity(($enable?'Enabled':'Disabled').' account',user_label($target).' ('.$target['email'].')');flash(user_label($target).($enable?' can sign in again.':' can no longer sign in.'));redirect('/admin/users');
        }
        if($path==='/admin/users/role'){
            $role=($_POST['role']??'')==='super'?'super':'admin';if((int)$target['id']===(int)$me['id']&&$role!=='super')throw new RuntimeException('You cannot remove your own super admin access.',422);
            if($target['role']==='super'&&$role==='admin'&&$supers()<=1)throw new RuntimeException('Keep at least one active super admin.',422);
            db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$target['id']]);log_activity('Changed role to '.($role==='super'?'super admin':'admin'),user_label($target).' ('.$target['email'].')');flash(user_label($target).' is now '.($role==='super'?'a super admin.':'an admin.'));redirect('/admin/users');
        }
        if($path==='/admin/users/delete'){
            if((int)$target['id']===(int)$me['id'])throw new RuntimeException('You cannot delete your own account.',422);
            if($target['role']==='super'&&(int)$target['active']&&$supers()<=1)throw new RuntimeException('Keep at least one active super admin.',422);
            db()->prepare('DELETE FROM users WHERE id=?')->execute([$target['id']]);log_activity('Deleted account',user_label($target).' ('.$target['email'].')');flash('Account deleted. Their past activity stays in the activity log.');redirect('/admin/users');
        }
        throw new RuntimeException('Action not found.',404);
    }
    if($path==='/admin/social/save'){
        $version=clean($_POST['graph_version']??'',20);if(!preg_match('/^v\d+\.\d+$/',$version))throw new RuntimeException('Enter the API version shown in your Meta app, for example v25.0.',422);
        setting('graph_version',$version,true);setting('ig_mode',($_POST['ig_mode']??'')==='facebook'?'facebook':'instagram',true);
        foreach(['ig_account_id','fb_page_id']as $field){$value=clean($_POST[$field]??'',80);if($value&&!ctype_digit($value))throw new RuntimeException('Account and Page IDs must contain digits only.',422);setting($field,$value,true);}
        foreach(['ig_token','fb_token']as $field){$token=clean($_POST[$field]??'',8192);if($token)setting($field,encrypt_secret($token),true);if(isset($_POST['clear_'.$field]))setting($field,'',true);}
        setting('social_interval',max(5,min(1440,(int)($_POST['social_interval']??15))),true);setting('social_last_attempt',0,true);log_activity('Updated social connection settings');flash('Connection settings saved. Use Sync now to test the accounts.');redirect('/admin/social');
    }
    if($path==='/admin/settings/test-mail'){$to=current_user()['email'];$ok=send_mail($to,'PEXDEL website test email',"This is a test email from the PEXDEL website.

If you can read this, email alerts are working.

Sent: ".date('d M Y, H:i')."
");log_activity('Sent test email',$to);flash($ok?'Test email sent to '.$to.'. Check the inbox (and spam folder).':'The server could not send the email. Check the sender address in the settings below.',$ok?'success':'warning');redirect('/admin/settings');}
    if($path==='/admin/social/sync'){$result=social_sync(true);log_activity('Ran social sync');flash($result['status']==='not_connected'?'Add an account token to connect the feed.':(($result['message']??'')?:'Social posts updated.'),in_array($result['status'],['error','partial','not_connected'],true)?'warning':'success');redirect('/admin/social');}
    throw new RuntimeException('Action not found.',404);
}
