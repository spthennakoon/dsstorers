<?php
require 'config.php'; require_role();
$from=$_GET['from']??''; $to=$_GET['to']??''; $st=$_GET['status']??''; $div=$_GET['division']??'';
$rows=report_rows($from,$to,$st,user()['role']==='user'?user()['id']:null,$div);
$head=['Req No','Date','Requested by','Division','Item code','Item','Unit','Requested','Approved','Status','Approver','Planned issue time','Issued at'];
$data=array_map(fn($r)=>[$r['req_no'],$r['req_date'],$r['requester'],$r['division'],$r['code'],$r['item'],$r['unit'],$r['qty_requested'],$r['qty_approved'],$r['status'],$r['approver'],$r['issue_at'],$r['issued_at']],$rows);
$name='store_report_'.date('Ymd_His');
$fmt=$_GET['format']??'csv';

if($fmt==='csv'){
  header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=$name.csv");
  echo "\xEF\xBB\xBF"; $o=fopen('php://output','w'); fputcsv($o,$head); foreach($data as $d) fputcsv($o,$d); fclose($o); exit;
}

if($fmt==='xlsx'){
  if(!class_exists('ZipArchive')) exit('Enable the zip extension in php.ini (extension=zip) to export Excel.');
  $col=function($i){$s='';$i++;while($i>0){$m=($i-1)%26;$s=chr(65+$m).$s;$i=intdiv($i-$m-1,26);}return $s;};
  $x='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
  foreach(array_merge([$head],$data) as $ri=>$row){
    $x.='<row r="'.($ri+1).'">';
    foreach($row as $ci=>$v){
      $ref=$col($ci).($ri+1);
      if(is_numeric($v) && $ri>0 && in_array($ci,[7,8])) $x.='<c r="'.$ref.'"><v>'.$v.'</v></c>';
      else $x.='<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars((string)$v,ENT_XML1|ENT_QUOTES,'UTF-8').'</t></is></c>';
    }
    $x.='</row>';
  }
  $x.='</sheetData></worksheet>';
  $tmp=tempnam(sys_get_temp_dir(),'xl'); $z=new ZipArchive; $z->open($tmp,ZipArchive::OVERWRITE);
  $z->addFromString('[Content_Types].xml','<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
  $z->addFromString('_rels/.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
  $z->addFromString('xl/workbook.xml','<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
  $z->addFromString('xl/_rels/workbook.xml.rels','<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
  $z->addFromString('xl/worksheets/sheet1.xml',$x); $z->close();
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header("Content-Disposition: attachment; filename=$name.xlsx");
  header('Content-Length: '.filesize($tmp)); readfile($tmp); unlink($tmp); exit;
}

if($fmt==='pdf'){
  // Compact report columns for A4 landscape. NOTE: standard PDF fonts are Latin-only (Sinhala text shows as '?').
  $cols=[['Req No',72,0],['Date',78,1],['Requested by',110,2],['Item',160,5],['Unit',40,6],['Req',30,7],['Appr',30,8],['Status',55,9],['Approver',100,10],['Issue time',78,11]];
  $esc=function($s){$s=mb_convert_encoding((string)$s,'Windows-1252','UTF-8');return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);};
  $pw=842;$ph=595;$m=28;$lh=13;$total=array_sum(array_column($cols,1));
  $hdr=function($y) use($cols,$m,$esc,$total){
    $o="0.85 g $m ".($y-3)." $total 12 re f 0 g "; $x=$m;
    foreach($cols as $c){$o.="BT /F2 8 Tf $x $y Td (".$esc($c[0]).") Tj ET ";$x+=$c[1];} return $o;};
  $pages=[]; $title='Galgamuwa Divisional Secretariat - Store Report ('.($from?:'start').' to '.($to?:'today').')';
  $c="BT /F2 11 Tf $m ".($ph-$m)." Td (".$esc($title).") Tj ET "; $y=$ph-$m-22; $c.=$hdr($y); $y-=$lh+2;
  foreach($data as $d){
    if($y<$m){$pages[]=$c;$y=$ph-$m;$c=$hdr($y);$y-=$lh+2;}
    $x=$m; foreach($cols as $col){ $t=(string)$d[$col[2]]; $max=max(3,(int)floor($col[1]/4.1)); if(mb_strlen($t)>$max)$t=mb_substr($t,0,$max-1).'~';
      $c.="BT /F1 8 Tf $x $y Td (".$esc($t).") Tj ET "; $x+=$col[1]; }
    $y-=$lh;
  }
  if(!$data) $c.="BT /F1 9 Tf $m $y Td (No records.) Tj ET ";
  $pages[]=$c;
  $objs=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
  $kids=[]; $n=5;
  foreach($pages as $pc){
    $kids[]="$n 0 R";
    $objs[$n]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $pw $ph] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ".($n+1)." 0 R >>";
    $objs[$n+1]='<< /Length '.strlen($pc)." >>\nstream\n$pc\nendstream"; $n+=2;
  }
  $objs[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($kids).' >>'; ksort($objs);
  $out="%PDF-1.4\n"; $off=[];
  foreach($objs as $i=>$o){$off[$i]=strlen($out);$out.="$i 0 obj\n$o\nendobj\n";}
  $xr=strlen($out); $out.="xref\n0 ".(count($objs)+1)."\n0000000000 65535 f \n";
  foreach($off as $o) $out.=sprintf("%010d 00000 n \n",$o);
  $out.="trailer\n<< /Size ".(count($objs)+1)." /Root 1 0 R >>\nstartxref\n$xr\n%%EOF";
  header('Content-Type: application/pdf'); header("Content-Disposition: attachment; filename=$name.pdf"); header('Content-Length: '.strlen($out)); echo $out; exit;
}
http_response_code(400); echo 'Unknown format';
