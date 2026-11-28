<?php
session_start();
date_default_timezone_set('Asia/Colombo');
const DB_HOST='localhost'; const DB_NAME='ds_store'; const DB_USER='root'; const DB_PASS='';

function db(){
  static $p;
  if(!$p){
    $p=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,
      [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $p->exec("SET time_zone='+05:30'");
  }
  return $p;
}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function user(){return $_SESSION['user']??null;}
function require_role(array $roles=[]){
  if(!user()){header('Location: index.php');exit;}
  if($roles && !in_array(user()['role'],$roles,true)){http_response_code(403);exit('අවසර නැත / Access denied');}
}
function csrf_field(){ if(empty($_SESSION['t']))$_SESSION['t']=bin2hex(random_bytes(16)); return '<input type="hidden" name="_t" value="'.$_SESSION['t'].'">'; }
function csrf_check(){
  if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['t']??'',$_POST['_t']??'')) exit('Invalid token');
}
function flash($m=null){ if($m!==null){$_SESSION['f']=$m;return;} $x=$_SESSION['f']??''; unset($_SESSION['f']); return $x; }
function setting($k,$d=''){ $s=db()->prepare('SELECT sval FROM settings WHERE skey=?'); $s->execute([$k]); $r=$s->fetchColumn(); return $r===false?$d:$r; }
function set_setting($k,$v){ db()->prepare('REPLACE INTO settings (skey,sval) VALUES (?,?)')->execute([$k,$v]); }
function request_window_open(){
  $d=(int)date('j');
  return $d>=(int)setting('req_start_day',1) && $d<=(int)setting('req_end_day',10);
}
function status_label($s){
  return ['pending'=>'Pending / පොරොත්තුවෙන්','approved'=>'Approved / අනුමතයි','rejected'=>'Rejected / ප්‍රතික්ෂේපිතයි','issued'=>'Issued / නිකුත් කළා'][$s]??$s;
}
function request_lines($id){
  $s=db()->prepare('SELECT ri.*,i.code,i.name,i.unit,i.stock_qty FROM request_items ri JOIN items i ON i.id=ri.item_id WHERE ri.request_id=?');
  $s->execute([$id]); return $s->fetchAll();
}
/* Report rows (one row per requested item) */
function report_rows($from,$to,$status,$uid=null,$division=''){
  $sql='SELECT r.req_no,DATE_FORMAT(r.req_date,"%Y-%m-%d %H:%i") req_date,u.full_name requester,u.division,
        i.code,i.name item,i.unit,ri.qty_requested,ri.qty_approved,r.status,a.full_name approver,
        DATE_FORMAT(r.issue_at,"%Y-%m-%d %H:%i") issue_at,DATE_FORMAT(r.issued_at,"%Y-%m-%d %H:%i") issued_at
        FROM requests r JOIN users u ON u.id=r.user_id JOIN request_items ri ON ri.request_id=r.id
        JOIN items i ON i.id=ri.item_id LEFT JOIN users a ON a.id=r.approver_id WHERE 1=1';
  $p=[];
  if($from){$sql.=' AND DATE(r.req_date)>=?';$p[]=$from;}
  if($to){$sql.=' AND DATE(r.req_date)<=?';$p[]=$to;}
  if($status){$sql.=' AND r.status=?';$p[]=$status;}
  if($uid){$sql.=' AND r.user_id=?';$p[]=$uid;}
  if($division!==''){$sql.=' AND u.division=?';$p[]=$division;}
  $sql.=' ORDER BY r.req_date DESC,r.id DESC';
  $s=db()->prepare($sql);$s->execute($p);return $s->fetchAll();
}
