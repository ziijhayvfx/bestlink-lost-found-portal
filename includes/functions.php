<?php
function current_user() {
    return $_SESSION['user'] ?? null;
}
function require_login() {
    if (!current_user()) { header("Location: index.php"); exit; }
}
function require_role($roles) {
    require_login();
    $roles = (array)$roles;
    if (!in_array(current_user()['role'], $roles)) {
        die("Access denied. Requires: " . implode(',', $roles));
    }
}
function esc($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
function notify_user($pdo, $user_id, $title, $message, $link=null){
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id,title,message,link) VALUES (?,?,?,?)");
    $stmt->execute([$user_id,$title,$message,$link]);
}
function get_setting($pdo, $key, $default=null){
    static $cache=[];
    if(isset($cache[$key])) return $cache[$key];
    if(!$pdo || !($pdo instanceof PDO)){ $cache[$key]=$default; return $default; }
    try{
        $st=$pdo->prepare("SELECT `value` FROM settings WHERE `key`=?");
        $st->execute([$key]);
        $v=$st->fetchColumn();
        $cache[$key]=$v!==false?$v:$default;
    }catch(Exception $e){ $cache[$key]=$default; }
    return $cache[$key];
}
function get_lookup($pdo, $table, $order=""){
    static $caches=[];
    $k=$table.$order;
    if(isset($caches[$k])) return $caches[$k];
    try{
        if(!$pdo || !($pdo instanceof PDO)) throw new Exception("no db");
        $caches[$k]=$pdo->query("SELECT * FROM $table $order")->fetchAll();
        if(!$caches[$k]) throw new Exception("empty");
    }catch(Throwable $e){
        $fb=[
            'roles'=>[['key'=>'student','label'=>'Student'],['key'=>'osas','label'=>'OSAS Staff'],['key'=>'admin','label'=>'Admin']],
            'user_statuses'=>[['key'=>'pending','label'=>'Pending Approval','color'=>'yellow'],['key'=>'approved','label'=>'Approved','color'=>'green'],['key'=>'rejected','label'=>'Rejected','color'=>'red']],
            'item_statuses'=>[['key'=>'pending','label'=>'Pending Approval','color'=>'yellow','sort_order'=>1],['key'=>'listed','label'=>'Listed','color'=>'blue','sort_order'=>2],['key'=>'at_office','label'=>'Please Claim at the Office','color'=>'orange','sort_order'=>3],['key'=>'claimed','label'=>'Claimed','color'=>'orange','sort_order'=>4],['key'=>'returned','label'=>'Returned','color'=>'green','sort_order'=>5],['key'=>'rejected','label'=>'Rejected','color'=>'red','sort_order'=>6]],
            'claim_statuses'=>[['key'=>'pending','label'=>'Pending Verification','color'=>'yellow'],['key'=>'need_proof','label'=>'Need More Proof','color'=>'orange'],['key'=>'approved','label'=>'Approved','color'=>'green'],['key'=>'rejected','label'=>'Rejected','color'=>'red']],
            'report_types'=>[['key'=>'lost','label'=>'Lost'],['key'=>'found','label'=>'Found']],
        ];
        $caches[$k]=$fb[$table]??[];
    }
    return $caches[$k];
}
function get_roles($pdo){ return get_lookup($pdo,'roles'); }
function get_user_statuses($pdo){ return get_lookup($pdo,'user_statuses'); }
function get_item_statuses($pdo){ return get_lookup($pdo,'item_statuses','ORDER BY sort_order'); }
function get_claim_statuses($pdo){ return get_lookup($pdo,'claim_statuses'); }
function get_report_types($pdo){ return get_lookup($pdo,'report_types'); }
function lookup_label($pdo,$table,$key){
    foreach(get_lookup($pdo,$table) as $r) if($r['key']==$key) return $r['label'];
    return ucfirst($key);
}
function allowed_upload_exts($pdo){
    $s=get_setting($pdo,'upload_allowed_ext','jpg,jpeg,png,webp');
    return array_map('trim',explode(',',$s));
}
function get_categories($pdo, $active_only=true){
    static $cache=null;
    if($cache!==null) return $cache;
    try{
        if(!$pdo || !($pdo instanceof PDO)) throw new Exception("no db");
        $sql="SELECT name, icon FROM categories ".($active_only?"WHERE is_active=1 ":"")."ORDER BY name";
        $cache=$pdo->query($sql)->fetchAll();
        if(!$cache) throw new Exception("empty");
    }catch(Throwable $e){
        $cache=[
            ['name'=>'Wallet','icon'=>'wallet'],['name'=>'ID / Cards','icon'=>'file'],
            ['name'=>'Bottle / Tumbler','icon'=>'box'],['name'=>'Electronics','icon'=>'dashboard'],
            ['name'=>'Phone','icon'=>'box'],['name'=>'Keys','icon'=>'key'],
            ['name'=>'Umbrella','icon'=>'umbrella'],['name'=>'Bag','icon'=>'box'],
            ['name'=>'Clothing','icon'=>'box'],['name'=>'Books','icon'=>'book'],
            ['name'=>'Calculator','icon'=>'box'],['name'=>'Accessories','icon'=>'box'],
            ['name'=>'Documents','icon'=>'file'],['name'=>'Others','icon'=>'box'],
        ];
    }
    return $cache;
}
function category_icon_map($pdo){
    $map=[];
    foreach(get_categories($pdo) as $c) $map[$c['name']]=$c['icon'];
    return $map;
}
function tokenize($text){
    $text = strtolower($text ?? '');
    $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
    $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    $stop = ['the','a','an','and','or','of','in','on','at','to','for','with','my','is','it','this','that','near','from','sa','ng','ang','ko','na'];
    $words = array_diff($words, $stop);
    $words = array_map(fn($w)=> strlen($w)>4 ? rtrim($w,'s') : $w, $words);
    return array_unique($words);
}
function keyword_score($lost, $found, $max=30){
    $lt = tokenize(($lost['title']??'').' '.($lost['description']??''));
    $ft = tokenize(($found['title']??'').' '.($found['description']??''));
    if (!$lt || !$ft) return [0, []];
    $inter = array_intersect($lt,$ft);
    $union = array_unique(array_merge($lt,$ft));
    $jaccard = count($union) ? count($inter)/count($union) : 0;
    $score = round($jaccard * $max);
    return [$score, array_values($inter)];
}
function location_score($locA, $locB, $max=20){
    $a = strtolower(trim($locA ?? '')); $b = strtolower(trim($locB ?? ''));
    if ($a===''||$b==='') return [0,''];
    if ($a===$b) return [$max,'Same location'];
    $ba = strtolower(trim(explode(',',$a)[0])); $bb = strtolower(trim(explode(',',$b)[0]));
    if ($ba===$bb && $ba!=='') return [round($max*0.75),'Same building'];
    if (strpos($a,$bb)!==false || strpos($b,$ba)!==false) return [round($max*0.6),'Overlapping location'];
    $wa = tokenize($a); $wb = tokenize($b);
    if (count(array_intersect($wa,$wb))>0) return [round($max*0.4),'Similar area'];
    return [0,''];
}
function date_score($dateA, $dateB, $max=20){
    try {
        $da = new DateTime($dateA); $db = new DateTime($dateB);
        $diff = abs($da->diff($db)->days);
        if ($diff<=1) return [$max,'1 day apart'];
        if ($diff<=3) return [round($max*0.75),'Few days apart'];
        if ($diff<=7) return [round($max*0.5),'Within a week'];
        if ($diff<=14) return [round($max*0.25),'Within 2 weeks'];
        return [0,''];
    } catch(Exception $e){ return [0,'']; }
}
function calculate_match($lost, $found, $pdo=null){
    $wCat = (int)get_setting($pdo,'match_category_weight',30);
    $wKw  = (int)get_setting($pdo,'match_keyword_weight',30);
    $wLoc = (int)get_setting($pdo,'match_location_weight',20);
    $wDate= (int)get_setting($pdo,'match_date_weight',20);
    $breakdown=[]; $total=0;
    $catScore = (strtolower(trim($lost['category']??'')) === strtolower(trim($found['category']??'')) && !empty($lost['category'])) ? $wCat : 0;
    $total+=$catScore;
    $breakdown['category']=['score'=>$catScore,'label'=>$catScore?'Same category':'Different category'];
    [$kwScore,$kwMatch]=keyword_score($lost,$found,$wKw);
    $total+=$kwScore;
    $breakdown['keywords']=['score'=>$kwScore,'label'=>$kwMatch?'Matched: '.implode(', ',$kwMatch):'No keyword overlap'];
    [$locScore,$locLabel]=location_score($lost['location']??'',$found['location']??'',$wLoc);
    $total+=$locScore;
    $breakdown['location']=['score'=>$locScore,'label'=>$locLabel?:'Different location'];
    [$dScore,$dLabel]=date_score($lost['date_event']??'',$found['date_event']??'',$wDate);
    $total+=$dScore;
    $breakdown['date']=['score'=>$dScore,'label'=>$dLabel?:'Dates far apart'];
    $total=max(0,min(100,$total));
    return ['score'=>$total,'breakdown'=>$breakdown,'weights'=>['category'=>$wCat,'keywords'=>$wKw,'location'=>$wLoc,'date'=>$wDate]];
}
function find_matches_for_lost($pdo, $lostReport, $limit=5){
    $threshold=(int)get_setting($pdo,'match_threshold',40);
    $dismissed=[];
    try{ $dismissed=$pdo->query("SELECT found_id FROM dismissed_matches WHERE lost_id=".(int)$lostReport['id'])->fetchAll(PDO::FETCH_COLUMN); }catch(Throwable $e){}
    $stmt=$pdo->query("SELECT * FROM items WHERE report_type='found' AND status='listed' ORDER BY created_at DESC LIMIT 200");
    $scored=[];
    foreach($stmt->fetchAll() as $f){
        if(in_array($f['id'],$dismissed)) continue;
        $m=calculate_match($lostReport,$f,$pdo);
        if($m['score']>=$threshold){ $f['_match']=$m; $scored[]=$f; }
    }
    usort($scored, fn($a,$b)=> $b['_match']['score'] <=> $a['_match']['score']);
    return array_slice($scored,0,$limit);
}
function find_matches_for_found($pdo, $foundReport, $limit=5){
    $threshold=(int)get_setting($pdo,'match_threshold',40);
    $stmt=$pdo->query("SELECT * FROM items WHERE report_type='lost' AND status='listed' ORDER BY created_at DESC LIMIT 200");
    $scored=[];
    foreach($stmt->fetchAll() as $l){
        $m=calculate_match($l,$foundReport,$pdo);
        if($m['score']>=$threshold){ $l['_match']=$m; $scored[]=$l; }
    }
    usort($scored, fn($a,$b)=> $b['_match']['score'] <=> $a['_match']['score']);
    return array_slice($scored,0,$limit);
}
function smtp_send($toEmail,$subject,$body,$pdo=null){
    $host=get_setting($pdo,'smtp_host','smtp.gmail.com');
    $port=(int)get_setting($pdo,'smtp_port','587');
    $user=get_setting($pdo,'smtp_user','');
    $pass=get_setting($pdo,'smtp_pass','');
    $from=get_setting($pdo,'smtp_from','osas@bestlink.edu.ph');
    $fromName=get_setting($pdo,'smtp_from_name','Bestlink OSAS - Lost & Found');
    if($user===''||$pass==='') return false;
    $read=function($fp){
        $r='';
        while($l=fgets($fp,515)){
            $r.=$l;
            if(preg_match('/^\d{3} /',$l)) break;
        }
        return $r;
    };
    $cmd=function($fp,$c) use ($read){ fwrite($fp,$c."\r\n"); return $read($fp); };
    try{
        $fp=@stream_socket_client('tcp://'.$host.':'.$port,$en,$es,15);
        if(!$fp) return false;
        $g=$read($fp);
        if(substr($g,0,3)!=='220'){ fclose($fp); return false; }
        $hn=gethostname()?:'localhost';
        $r=$cmd($fp,'EHLO '.$hn);
        if(substr($r,0,3)!=='250'){ fclose($fp); return false; }
        if(stripos($r,'STARTTLS')!==false){
            $r=$cmd($fp,'STARTTLS');
            if(substr($r,0,3)!=='220'){ fclose($fp); return false; }
            if(!@stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)){ fclose($fp); return false; }
            $r=$cmd($fp,'EHLO '.$hn);
            if(substr($r,0,3)!=='250'){ fclose($fp); return false; }
        }
        $r=$cmd($fp,'AUTH LOGIN');
        if(substr($r,0,3)!=='334'){ fclose($fp); return false; }
        $r=$cmd($fp,base64_encode($user));
        if(substr($r,0,3)!=='334'){ fclose($fp); return false; }
        $r=$cmd($fp,base64_encode($pass));
        if(substr($r,0,3)!=='235'){ fclose($fp); return false; }
        $r=$cmd($fp,'MAIL FROM:<'.$from.'>');
        if(substr($r,0,3)!=='250'){ fclose($fp); return false; }
        $r=$cmd($fp,'RCPT TO:<'.$toEmail.'>');
        if(substr($r,0,3)!=='250'&&substr($r,0,3)!=='251'){ fclose($fp); return false; }
        $r=$cmd($fp,'DATA');
        if(substr($r,0,3)!=='354'){ fclose($fp); return false; }
        $safe=trim(preg_replace('/[\r\n]+/',' ',$subject));
        $data='From: '.$fromName.' <'.$from.'>'."\r\n"
            .'To: <'.$toEmail.'>'."\r\n"
            .'Subject: '.$safe."\r\n"
            .'MIME-Version: 1.0'."\r\n"
            .'Content-Type: text/plain; charset=UTF-8'."\r\n"
            .'Content-Transfer-Encoding: 8bit'."\r\n\r\n"
            .str_replace("\n","\r\n",str_replace(["\r\n","\r"],"\n",$body));
        $data=preg_replace('/^\./m','..',$data);
        fwrite($fp,$data."\r\n.\r\n");
        $r=$read($fp);
        $cmd($fp,'QUIT');
        fclose($fp);
        return substr($r,0,3)==='250';
    }catch(Throwable $e){ return false; }
}
function http_post_json($url,$headers,$payload){
    $json=json_encode($payload);
    if(function_exists('curl_init')){
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_HTTPHEADER=>array_merge(['Content-Type: application/json'],$headers),CURLOPT_TIMEOUT=>15]);
        curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        return $code>=200&&$code<300;
    }
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n".implode("\r\n",$headers),'content'=>$json,'timeout'=>15,'ignore_errors'=>true]]);
    $resp=@file_get_contents($url,false,$ctx);
    if($resp===false) return false;
    $code=0; if(isset($http_response_header[0])&&preg_match('/\s(\d{3})\s/',$http_response_header[0],$m)) $code=(int)$m[1];
    return $code>=200&&$code<300;
}
function resend_send($toEmail,$subject,$body,$pdo=null){
    $key=get_setting($pdo,'resend_api_key','');
    if($key==='') return false;
    $from=get_setting($pdo,'smtp_from','osas@bestlink.edu.ph');
    $fromName=get_setting($pdo,'smtp_from_name','Bestlink OSAS - Lost & Found');
    return http_post_json('https://api.resend.com/emails',['Authorization: Bearer '.$key],['from'=>$fromName.' <'.$from.'>','to'=>[$toEmail],'subject'=>$subject,'text'=>$body]);
}
function brevo_send($toEmail,$subject,$body,$pdo=null){
    $key=get_setting($pdo,'brevo_api_key','');
    if($key==='') return false;
    $from=get_setting($pdo,'smtp_from','osas@bestlink.edu.ph');
    $fromName=get_setting($pdo,'smtp_from_name','Bestlink OSAS - Lost & Found');
    return http_post_json('https://api.brevo.com/v3/smtp/email',['api-key: '.$key],['sender'=>['name'=>$fromName,'email'=>$from],'to'=>[['email'=>$toEmail]],'subject'=>$subject,'textContent'=>$body]);
}
function mailer_send($toEmail,$subject,$body,$pdo=null){
    $provider=get_setting($pdo,'mail_provider','auto');
    $map=['resend'=>['resend'],'brevo'=>['brevo'],'gmail'=>['gmail'],'phpmail'=>['phpmail']];
    $try=$map[$provider]??['resend','brevo','gmail','phpmail'];
    foreach($try as $t){
        if($t==='resend'&&resend_send($toEmail,$subject,$body,$pdo)) return 'resend';
        if($t==='brevo'&&brevo_send($toEmail,$subject,$body,$pdo)) return 'brevo';
        if($t==='gmail'&&get_setting($pdo,'smtp_enabled','0')==='1'&&smtp_send($toEmail,$subject,$body,$pdo)) return 'gmail';
        if($t==='phpmail'){
            $from=get_setting($pdo,'smtp_from','osas@bestlink.edu.ph');
            if(@mail($toEmail,$subject,$body,"From: $from\r\n")) return 'phpmail';
        }
    }
    return false;
}
function site_base_url(){
    $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
    $host=$_SERVER['HTTP_HOST']??'localhost';
    $path=rtrim(dirname($_SERVER['SCRIPT_NAME']??''),'/\\');
    if(substr($path,-6)==='/admin') $path=substr($path,0,-6);
    return $scheme.'://'.$host.$path;
}
function send_approval_email($toEmail, $fullName, $approved, $pdo=null, $user=null){
    if($pdo){
        $siteUrl=site_base_url();
        $username=is_array($user)&&!empty($user['student_id'])?$user['student_id']:$toEmail;
        $loginLink='';
        if($approved&&is_array($user)&&!empty($user['id'])){
            try{
                $token=bin2hex(random_bytes(32));
                $pdo->prepare("INSERT INTO password_resets (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))")->execute([$user['id'],hash('sha256',$token)]);
                $loginLink=$siteUrl.'/reset.php?token='.$token;
            }catch(Throwable $e){ $loginLink=''; }
        }
        $subject=get_setting($pdo,'email_approval_subject','Bestlink Lost & Found - Account Approved');
        $body=get_setting($pdo,'email_approval_body',"Hi {name},\n\nYour account has been APPROVED.");
        $body=str_replace(['{name}','{email}','{username}','{student ID}','{student_id}','{site_url}','{website}','{website link}','{login_link}','{link}','{reset link}','{password link}'],[$fullName,$toEmail,$username,$username,$username,$siteUrl,$siteUrl,$siteUrl,$loginLink,$loginLink,$loginLink,$loginLink],$body);
    } else {
        $subject=$approved?"Bestlink Lost & Found - Account Approved":"Bestlink Lost & Found - Account Update";
        $body=$approved
            ?"Hi $fullName,\n\nYour Bestlink Lost & Found Portal account has been APPROVED by OSAS/Admin.\nYou can now log in with your Student ID or email.\n\n- OSAS Office"
            :"Hi $fullName,\n\nYour account status was updated. Please contact OSAS for details.\n";
    }
    $body=str_replace('\n',"\n",$body);
    return mailer_send($toEmail,$subject,$body,$pdo);
}
$CATEGORIES = ['Wallet','ID / Cards','Bottle / Tumbler','Electronics','Phone','Keys','Umbrella','Bag','Clothing','Books','Calculator','Accessories','Documents','Others'];
function csrf_token(){
    if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(){
    return '<input type="hidden" name="csrf" value="'.htmlspecialchars(csrf_token()).'">';
}
function verify_csrf(){
    $t=$_POST['csrf']??'';
    if(!$t||!hash_equals($_SESSION['csrf']??'',$t)) die("Invalid request token. Please go back and try again.");
}
function audit($pdo,$action,$details=''){
    try{
        $uid=$_SESSION['user']['id']??null;
        $pdo->prepare("INSERT INTO audit_logs (user_id,action,details) VALUES (?,?,?)")->execute([$uid,$action,mb_substr($details,0,255)]);
    }catch(Throwable $e){}
}
function gen_claim_code($pdo){
    for($i=0;$i<10;$i++){
        $code='BLF-'.date('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));
        $st=$pdo->prepare("SELECT id FROM claims WHERE claim_code=?"); $st->execute([$code]);
        if(!$st->fetch()) return $code;
    }
    return 'BLF-'.date('ymd').'-'.strtoupper(uniqid());
}
function auto_archive($pdo){
    try{
        $days=max(1,(int)get_setting($pdo,'archive_days','30'));
        $st=$pdo->prepare("UPDATE items SET status='archived' WHERE status='listed' AND report_type='found' AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY) AND id NOT IN (SELECT item_id FROM claims WHERE status IN ('pending','approved'))");
        $st->execute([$days]);
        return $st->rowCount();
    }catch(Throwable $e){ return 0; }
}
function remember_user($pdo,$userId){
    try{
        $selector=bin2hex(random_bytes(9));
        $validator=bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO remember_tokens (user_id,selector,validator_hash,expires_at) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))")->execute([$userId,$selector,hash('sha256',$validator)]);
        $secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'; Secure':'';
        header('Set-Cookie: bl_remember='.rawurlencode($selector.':'.$validator).'; expires='.gmdate('D, d M Y H:i:s T',time()+30*86400).'; Path=/; HttpOnly'.$secure.'; SameSite=Lax',false);
    }catch(Throwable $e){}
}
function try_remember_login($pdo){
    if(!empty($_SESSION['user'])) return $_SESSION['user'];
    if(empty($_COOKIE['bl_remember'])) return null;
    $parts=explode(':',$_COOKIE['bl_remember'],2);
    if(count($parts)!==2) return null;
    [$selector,$validator]=$parts;
    try{
        $st=$pdo->prepare("SELECT rt.*, u.* FROM remember_tokens rt JOIN users u ON u.id=rt.user_id WHERE rt.selector=? AND rt.expires_at>NOW() AND u.status='approved'");
        $st->execute([$selector]); $row=$st->fetch();
        if($row && hash_equals($row['validator_hash'],hash('sha256',$validator))){
            $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$selector]);
            unset($row['password_hash']);
            $_SESSION['user']=$row;
            remember_user($pdo,$row['id']);
            return $row;
        }
        $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$selector]);
    }catch(Throwable $e){}
    return null;
}
function forget_remember($pdo){
    try{
        if(!empty($_COOKIE['bl_remember'])){
            $parts=explode(':',$_COOKIE['bl_remember'],2);
            if(count($parts)===2) $pdo->prepare("DELETE FROM remember_tokens WHERE selector=?")->execute([$parts[0]]);
        }
    }catch(Throwable $e){}
    header('Set-Cookie: bl_remember=; expires='.gmdate('D, d M Y H:i:s T',time()-3600).'; Path=/; HttpOnly; SameSite=Lax',false);
}

function blf_pagination($total,$page,$perPage,$baseUrl,$baseParams){
    $pages=max(1,(int)ceil($total/max(1,$perPage)));
    if($pages<=1) return '';
    $page=max(1,min($pages,$page));
    $link=function($p) use ($baseUrl,$baseParams){ return esc($baseUrl.'?'.http_build_query(array_merge($baseParams,['page'=>$p]))); };
    $h='<div class="pagination">';
    if($page>1) $h.='<a href="'.$link($page-1).'">Prev</a>';
    $from=max(1,$page-2); $to=min($pages,$page+2);
    if($from>1) $h.='<a href="'.$link(1).'">1</a>'.($from>2?'<span>...</span>':'');
    for($p=$from;$p<=$to;$p++) $h.='<a href="'.$link($p).'"'.($p==$page?' class="on"':'').'>'.$p.'</a>';
    if($to<$pages) $h.=($to<$pages-1?'<span>...</span>':'').'<a href="'.$link($pages).'">'.$pages.'</a>';
    if($page<$pages) $h.='<a href="'.$link($page+1).'">Next</a>';
    return $h.'</div>';
}
