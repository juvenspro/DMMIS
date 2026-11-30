<?php
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function fail($m,$code=400){http_response_code($code);echo json_encode(['error'=>$m]);exit;}
function amount($v,$zero=false){if(!preg_match('/^\d{1,12}$/',(string)$v)||(!$zero && (int)$v<1))throw new Exception('Enter a positive whole RWF amount (maximum 999,999,999,999).');return (int)$v;}
function validdate($v){$d=DateTime::createFromFormat('!Y-m-d',(string)$v);if(!$d||$d->format('Y-m-d')!==$v)throw new Exception('Invalid date.');return $v;}
function query($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function existsid($table,$id){if(!query("SELECT id FROM $table WHERE id=?",[$id])->fetch())throw new Exception('The selected record does not exist.');return (int)$id;}
try {
$c=require __DIR__.'/config/database.php';
$db=new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4",$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
} catch(Throwable $e){fail('Database connection unavailable. Import database/dmmis.sql and check config/database.php.',503);}
$action=$_GET['action']??'state';
$input=json_decode(file_get_contents('php://input'),true)??[];
$ispost=$_SERVER['REQUEST_METHOD']==='POST';
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
if($ispost && !hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??''))fail('Session expired. Refresh and try again.',403);
try{
if($action==='session'){echo json_encode(['setup'=>!query('SELECT id FROM users LIMIT 1')->fetch(),'user'=>$_SESSION['user']??null,'csrf'=>$_SESSION['csrf']]);exit;}
if(in_array($action,['setup','login'],true)){
 if(!$ispost)fail('POST required.',405);
 if($action==='setup'){
  $db->beginTransaction(); query('SELECT id FROM users FOR UPDATE');
  if(query('SELECT id FROM users LIMIT 1')->fetch())throw new Exception('Owner already exists.');
  if(strlen($input['password']??'')<10)throw new Exception('Use at least 10 characters for your password.');
  $name=trim($input['name']??'');$username=trim($input['username']??'');if(!$name||!$username)throw new Exception('Name and username are required.');
  query('INSERT INTO users(name,username,password_hash) VALUES(?,?,?)',[$name,$username,password_hash($input['password'],PASSWORD_DEFAULT)]);$db->commit();
 }
 if(($_SESSION['failures']??0)>=10 && time()-($_SESSION['last_failure']??0)<300)fail('Too many attempts. Wait five minutes.',429);
 $u=query('SELECT * FROM users WHERE username=?',[$input['username']??''])->fetch();
 if(!$u||!password_verify($input['password']??'',$u['password_hash'])){$_SESSION['failures']=($_SESSION['failures']??0)+1;$_SESSION['last_failure']=time();fail('Incorrect username or password.',401);}
 session_regenerate_id(true);$_SESSION['failures']=0;$_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'username'=>$u['username']];echo json_encode(['ok'=>true]);exit;
}
if(empty($_SESSION['user']))fail('Please sign in.',401);
if($action==='state'){
 $out=[];foreach(['businesses','accounts','loans','units','charges','transactions'] as $t)$out[$t]=query("SELECT * FROM $t ORDER BY id DESC")->fetchAll();
 $out['audit']=query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 100')->fetchAll();echo json_encode($out);exit;
}
if(!$ispost)fail('POST required.',405);
if($action==='logout'){$_SESSION=[];session_destroy();echo json_encode(['ok'=>true]);exit;}
if($action==='profile'){
 $name=trim($input['name']??'');$username=trim($input['username']??'');
 if(!$name||!$username||strlen($name)>120||strlen($username)>80)throw new Exception('Enter a name (up to 120 characters) and username (up to 80 characters).');
 $u=query('SELECT * FROM users WHERE id=?',[$_SESSION['user']['id']])->fetch();
 if(!password_verify($input['current']??'',$u['password_hash']))throw new Exception('Current password is incorrect.');
 query('UPDATE users SET name=?,username=? WHERE id=?',[$name,$username,$u['id']]);
 $_SESSION['user']=['id'=>$u['id'],'name'=>$name,'username'=>$username];
 echo json_encode(['ok'=>true,'user'=>$_SESSION['user']]);exit;
}
if($action==='password'){
 $u=query('SELECT * FROM users WHERE id=?',[$_SESSION['user']['id']])->fetch();if(!password_verify($input['current']??'',$u['password_hash']))throw new Exception('Current password is incorrect.');
 if(strlen($input['password']??'')<10)throw new Exception('Use at least 10 characters.');query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($input['password'],PASSWORD_DEFAULT),$u['id']]);echo json_encode(['ok'=>true]);exit;
}
$db->beginTransaction();
// Serialize financial mutations so simultaneous submissions cannot overpay a debt.
query('SELECT id FROM users WHERE id=? FOR UPDATE',[$_SESSION['user']['id']]);
$table=$input['table']??'';$id=(int)($input['id']??0);
$allowed=['businesses'=>['name','sector','notes'],'accounts'=>['name','kind','opening'],'units'=>['business_id','name','tenant','phone','rent','start_date','end_date']];
if($action==='save'){
 if(!isset($allowed[$table]))throw new Exception('Unsupported record type.');
 $v=[];foreach($allowed[$table] as $f)$v[$f]=trim((string)($input[$f]??''));
 if(empty($v['name']))throw new Exception('Name is required.');
 if($table==='businesses' && !$v['sector'])throw new Exception('Sector is required.');
 if($table==='accounts'){$v['opening']=amount($v['opening'],true);if(!$v['kind'])throw new Exception('Account type is required.');}
 if($table==='units'){$v['business_id']=existsid('businesses',$v['business_id']);$v['rent']=amount($v['rent']);$v['start_date']=validdate($v['start_date']);$v['end_date']=$v['end_date']?validdate($v['end_date']):null;if($v['end_date'] && $v['end_date']<$v['start_date'])throw new Exception('End date precedes start date.');}
 if($id){existsid($table,$id);query("UPDATE $table SET ".implode(',',array_map(fn($f)=>"$f=?",array_keys($v))).' WHERE id=?',[...array_values($v),$id]);}
 else{query("INSERT INTO $table (".implode(',',array_keys($v)).') VALUES('.implode(',',array_fill(0,count($v),'?')).')',array_values($v));$id=(int)$db->lastInsertId();}
}elseif($action==='loan'){
 $dir=$input['direction']??'';if(!in_array($dir,['borrowed','lent']))throw new Exception('Invalid loan direction.');
 $person=trim($input['person']??'');if(!$person)throw new Exception('Person or lender name is required.');
 $p=amount($input['principal']??'');$i=amount($input['interest']??0,true);$date=validdate($input['date']??'');$due=validdate($input['due']??'');if($due<$date)throw new Exception('Due date cannot precede issue date.');$a=existsid('accounts',$input['account_id']??0);
 query('INSERT INTO loans(direction,person,phone,principal,interest,due,notes) VALUES(?,?,?,?,?,?,?)',[$dir,$person,$input['phone']??'',$p,$i,$due,$input['notes']??'']);$id=(int)$db->lastInsertId();
 query('INSERT INTO transactions(date,type,amount,account_id,loan_id,description) VALUES(?,?,?,?,?,?)',[$date,$dir==='borrowed'?'borrow':'lend',$p,$a,$id,'Loan issued: '.$person]);$table='loans';
}elseif($action==='transaction'){
 $type=$input['type']??'';if(!in_array($type,['income','expense','personal','transfer','capital_in','capital_out','repay','collect','rent']))throw new Exception('Invalid transaction type.');
 $date=validdate($input['date']??'');$a=existsid('accounts',$input['account_id']??0);$to=null;$b=null;$l=null;$ch=null;$p=0;$i=0;$amt=amount($input['amount']??'');
 if(in_array($type,['income','expense']))$b=existsid('businesses',$input['business_id']??0);
 if($type==='transfer'){$to=existsid('accounts',$input['to_account_id']??0);if($to===$a)throw new Exception('Choose two different accounts.');}
 if(in_array($type,['repay','collect'])){
  $l=existsid('loans',$input['loan_id']??0);$loan=query('SELECT * FROM loans WHERE id=?',[$l])->fetch();if(($type==='repay' && $loan['direction']!=='borrowed')||($type==='collect' && $loan['direction']!=='lent'))throw new Exception('Wrong repayment direction.');
  $p=amount($input['principal']??0,true);$i=amount($input['interest']??0,true);$amt=$p+$i;if(!$amt)throw new Exception('Enter principal or interest paid.');
  $paid=query("SELECT COALESCE(SUM(principal),0) p, COALESCE(SUM(interest),0) i FROM transactions WHERE loan_id=? AND type IN ('repay','collect')",[$l])->fetch();if($p+$paid['p']>$loan['principal']||$i+$paid['i']>$loan['interest'])throw new Exception('Payment exceeds the remaining principal or agreed interest.');
  $issued=query("SELECT date FROM transactions WHERE loan_id=? AND type IN ('borrow','lend')",[$l])->fetchColumn();if($date<$issued)throw new Exception('Payment cannot precede the loan issue date.');
 }
 if($type==='rent'){$ch=existsid('charges',$input['charge_id']??0);$charge=query('SELECT c.*,u.business_id FROM charges c JOIN units u ON u.id=c.unit_id WHERE c.id=?',[$ch])->fetch();$b=(int)$charge['business_id'];$paid=query('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE charge_id=?',[$ch])->fetchColumn();if($amt+$paid>$charge['amount'])throw new Exception('Payment exceeds unpaid rent.');}
 query('INSERT INTO transactions(date,type,amount,category,description,account_id,to_account_id,business_id,loan_id,charge_id,principal,interest) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',[$date,$type,$amt,trim($input['category']??''),trim($input['description']??''),$a,$to,$b,$l,$ch,$p,$i]);$id=(int)$db->lastInsertId();$table='transactions';
}elseif($action==='charges'){
 $period=$input['period']??'';if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$period))throw new Exception('Invalid month.');$first=$period.'-01';$last=date('Y-m-t',strtotime($first));
 foreach(query("SELECT * FROM units WHERE tenant<>'' AND start_date<=? AND (end_date IS NULL OR end_date>=?)",[$last,$first])->fetchAll() as $u)query('INSERT IGNORE INTO charges(unit_id,period,amount) VALUES(?,?,?)',[$u['id'],$period,$u['rent']]);$table='charges';
}elseif($action==='delete'){
 if(!in_array($table,['businesses','accounts','units','charges','transactions','loans']))throw new Exception('Unsupported table.');existsid($table,$id);
 if($table==='transactions'){$t=query('SELECT * FROM transactions WHERE id=?',[$id])->fetch();if(in_array($t['type'],['borrow','lend']))throw new Exception('Delete the loan record instead. First remove its repayments.');}
 if($table==='loans'){if(query("SELECT id FROM transactions WHERE loan_id=? AND type IN ('repay','collect')",[$id])->fetch())throw new Exception('Remove repayments before deleting this loan.');query('DELETE FROM transactions WHERE loan_id=?',[$id]);}
 query("DELETE FROM $table WHERE id=?",[$id]);
}else{throw new Exception('Unknown action.');}
query('INSERT INTO audit_log(action,details) VALUES(?,?)',[$action,$table.' #'.$id]);$db->commit();echo json_encode(['ok'=>true]);
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException){fail($e->getCode()==='23000'?'This record is linked to other records. Remove those links first.':'Could not save this record. Check your database configuration.');}fail($e->getMessage());}
