<?php
declare(strict_types=1);

function enquiryKinds(): array { return ['quote'=>'Project quote','business'=>'Business enquiry','support'=>'App support','privacy'=>'Privacy request','deletion'=>'Deletion request']; }
function enquiryStates(): array { return ['new'=>'New','contacted'=>'Contacted','quoted'=>'Quoted','won'=>'Won','lost'=>'Lost','closed'=>'Closed']; }
function enquiryApps(): array { return [''=>'Not applicable','pdf-master'=>'PDF Master','cv-maker'=>'CV Maker','touchx'=>'TouchX','unravel'=>'Unravel','doodlejoy'=>'DoodleJoy','fruit-fusion'=>'Fruit Fusion','brick-rush'=>'Brick Rush','driveready-uk'=>'DriveReady UK','website'=>'Website']; }
function enquiryServices(): array { return ['website-development'=>'Website development','android-development'=>'Android app development','maintenance'=>'Website & app maintenance','custom-software'=>'Custom software & automation','other'=>'Something else']; }
function enquiryBudgets(): array { return ['Not sure yet','Under £250','£250–£500','£500–£1,000','£1,000–£2,500','£2,500+']; }
function enquiryText(array $d,string $key,int $max): string {
    $v=$d[$key]??'';
    if (!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$max) throw new InvalidArgumentException('Invalid field.');
    return trim($v);
}
function enquiryData(array $d): array {
    $a=[];
    foreach (['request_id'=>32,'kind'=>16,'name'=>100,'email'=>180,'app'=>40,'business'=>120,'service'=>40,'budget'=>40,'timeline'=>120,'details'=>1500] as $k=>$max) $a[$k]=enquiryText($d,$k,$max);
    if (!preg_match('/^[a-f0-9]{32}$/D',$a['request_id']) || !isset(enquiryKinds()[$a['kind']]) || $a['name']==='' || $a['details']==='' || !filter_var($a['email'],FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/',$a['email'])) throw new InvalidArgumentException('Invalid enquiry.');
    if ($a['kind']==='quote') {
        if (!isset(enquiryServices()[$a['service']]) || !in_array($a['budget'],enquiryBudgets(),true)) throw new InvalidArgumentException('Invalid quote.');
        $a['app']='';
    } else {
        if (!isset(enquiryApps()[$a['app']])) throw new InvalidArgumentException('Invalid app.');
        foreach (['business','service','budget','timeline'] as $key) $a[$key]='';
    }
    return $a;
}
function enquiryTable(PDO $p): void {
    $p->exec("CREATE TABLE IF NOT EXISTS bt_enquiries (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        request_id CHAR(32) NOT NULL UNIQUE,
        payload_hash CHAR(64) NOT NULL,
        kind VARCHAR(16) NOT NULL,
        name VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL,
        app VARCHAR(40) NOT NULL DEFAULT '', business VARCHAR(120) NOT NULL DEFAULT '',
        service VARCHAR(40) NOT NULL DEFAULT '', budget VARCHAR(40) NOT NULL DEFAULT '',
        timeline VARCHAR(120) NOT NULL DEFAULT '', details TEXT NOT NULL,
        status VARCHAR(16) NOT NULL DEFAULT 'new', delivery VARCHAR(16) NOT NULL DEFAULT 'pending',
        notes TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX status_date (status,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
function enquiryStore(PDO $p,array $d): bool {
    $a=enquiryData($d);
    $hash=hash('sha256',json_encode($a,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    $s=$p->prepare("INSERT INTO bt_enquiries(request_id,kind,name,email,app,business,service,budget,timeline,details,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id");
    $s->execute([...array_values($a),$hash]);
    $created=$s->rowCount()===1;
    $s=$p->prepare('SELECT payload_hash FROM bt_enquiries WHERE request_id=?'); $s->execute([$a['request_id']]);
    $existing=$s->fetchColumn();
    if (!is_string($existing)||!hash_equals($existing,$hash)) throw new InvalidArgumentException('Request identifier conflict.');
    return $created;
}
function enquiryDelivery(PDO $p,string $requestId,string $delivery): void {
    if (!preg_match('/^[a-f0-9]{32}$/D',$requestId)||!in_array($delivery,['sent','failed'],true)) throw new InvalidArgumentException('Invalid delivery state.');
    $s=$p->prepare("UPDATE bt_enquiries SET delivery=? WHERE request_id=? AND delivery='pending'"); $s->execute([$delivery,$requestId]);
}
function enquirySigned(string $secret,string $timestamp,string $sig,string $raw,int $now): bool {
    return strlen($secret)>=48 && preg_match('/^\d{10}$/D',$timestamp)===1 && abs($now-(int)$timestamp)<=300 && preg_match('/^[a-f0-9]{64}$/D',$sig)===1 && hash_equals(hash_hmac('sha256',$timestamp.'.'.$raw,$secret),$sig);
}
function enquirySaveNotes(PDO $p,int $id,string $status,string $notes): void {
    if ($id<1 || !isset(enquiryStates()[$status]) || mb_strlen($notes)>10000) throw new InvalidArgumentException('Invalid enquiry update.');
    $s=$p->prepare('UPDATE bt_enquiries SET status=?,notes=? WHERE id=?'); $s->execute([$status,$notes,$id]);
}
function enquiryAdmin(PDO $p): never {
    enquiryTable($p);
    $nav='<p><a href="/cms/admin.php">Articles</a> · <a href="/cms/admin.php?pages=1">App and service pages</a> · <a href="/cms/admin.php?enquiries=1">Enquiries</a></p>';
    if (isset($_GET['request'])) {
        $s=$p->prepare('SELECT * FROM bt_enquiries WHERE id=?'); $s->execute([(int)$_GET['request']]); $a=$s->fetch();
        if (!$a) { http_response_code(404); adminPage($nav.'<h1>Enquiry not found</h1>'); }
        $body=$nav.'<h1>'.esc(enquiryKinds()[$a['kind']]??$a['kind']).' #'.(int)$a['id'].'</h1><p class="muted">'.esc($a['created_at']).' UTC · Email notification: '.esc($a['delivery']).'</p><section class="panel"><h2>Contact and request</h2><dl>';
        foreach (['name'=>'Name','email'=>'Email','app'=>'App','business'=>'Business','service'=>'Service','budget'=>'Budget','timeline'=>'Timeline'] as $k=>$label) if ($a[$k]!=='') $body.='<dt>'.esc($label).'</dt><dd>'.esc($a[$k]).'</dd>';
        $body.='</dl><h2>Message</h2><p>'.nl2br(esc($a['details'])).'</p></section><form method="post" class="panel editor">'.token().'<input type="hidden" name="action" value="save_enquiry"><input type="hidden" name="id" value="'.(int)$a['id'].'"><label>Status<select name="status">';
        foreach(enquiryStates() as $k=>$label) $body.='<option value="'.esc($k).'"'.($a['status']===$k?' selected':'').'>'.esc($label).'</option>';
        $body.='</select></label><label>Internal notes<textarea name="notes" rows="6" maxlength="10000">'.esc((string)$a['notes']).'</textarea></label><button>Save enquiry</button></form>';
        adminPage($body);
    }
    $status=is_string($_GET['status']??null)?$_GET['status']:'';
    $sql='SELECT id,kind,name,app,business,service,status,delivery,created_at FROM bt_enquiries'; $args=[];
    if (isset(enquiryStates()[$status])) { $sql.=' WHERE status=?'; $args[]=$status; }
    $sql.=' ORDER BY created_at DESC,id DESC LIMIT 200'; $s=$p->prepare($sql); $s->execute($args); $rows=$s->fetchAll();
    $body=$nav.'<h1>Enquiries</h1><form method="get" class="panel"><input type="hidden" name="enquiries" value="1"><label>Status<select name="status"><option value="">All statuses</option>';
    foreach(enquiryStates() as $k=>$label) $body.='<option value="'.esc($k).'"'.($status===$k?' selected':'').'>'.esc($label).'</option>';
    $body.='</select></label><button>Filter</button></form><div class="panel table-wrap"><table><thead><tr><th>Received (UTC)</th><th>Type</th><th>Contact</th><th>Status</th><th>Email</th><th>Action</th></tr></thead><tbody>';
    foreach($rows as $a) $body.='<tr><td>'.esc($a['created_at']).'</td><td>'.esc(enquiryKinds()[$a['kind']]??$a['kind']).'</td><td>'.esc($a['name']).'</td><td>'.esc(enquiryStates()[$a['status']]??$a['status']).'</td><td>'.esc($a['delivery']).'</td><td><a href="?enquiries=1&amp;request='.(int)$a['id'].'">Open</a></td></tr>';
    adminPage($body.'</tbody></table>'.(!$rows?'<p>No enquiries found.</p>':'').'</div>');
}
