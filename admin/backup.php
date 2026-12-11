<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  audit($pdo,'db_backup',"Database backup downloaded");
  $nl="\n";
  $out="-- Bestlink Lost & Found Portal - Database Backup$nl-- Generated: ".date('Y-m-d H:i:s')."$nl-- Database: ".DB_NAME."$nl$nl";
  $out.="SET FOREIGN_KEY_CHECKS=0;$nl$nl";
  $tables=$pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
  foreach($tables as $t){
    $row=$pdo->query("SHOW CREATE TABLE `$t`")->fetch();
    $out.="DROP TABLE IF EXISTS `$t`;".$nl.$row['Create Table'].";".$nl.$nl;
    $rows=$pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC);
    if($rows){
      $colNames=array_map(fn($c)=>"`$c`",array_keys($rows[0]));
      $out.="INSERT INTO `$t` (".implode(',',$colNames).") VALUES".$nl;
      $chunks=[];
      foreach($rows as $r){
        $vals=array_map(fn($v)=>$v===null?'NULL':$pdo->quote($v),array_values($r));
        $chunks[]="(".implode(',',$vals).")";
      }
      $out.=implode(",".$nl,$chunks).";".$nl.$nl;
    }
  }
  $out.="SET FOREIGN_KEY_CHECKS=1;$nl";
  $fname='bestlink_lostfound_backup_'.date('Ymd_His').'.sql';
  header('Content-Type: application/sql; charset=utf-8');
  header('Content-Disposition: attachment; filename="'.$fname.'"');
  header('Content-Length: '.strlen($out));
  echo $out; exit;
}
require_once __DIR__.'/header.php';
?>
<h2>Database Backup</h2>
<p class="muted">Download a full SQL backup of the portal database. Store backups securely and regularly.</p>
<div class="form-card" style="text-align:center;max-width:520px">
<p style="font-size:3rem;margin-bottom:8px"><?=icon('box',48)?></p>
<p class="muted">The backup includes all tables, settings, users, reports, and claims.</p>
<form method="POST" style="margin-top:14px">
<?=csrf_field()?>
<button class="btn-primary" type="submit"><?=icon('upload',16)?> Download Backup (.sql)</button>
</form>
</div>
<?php require_once __DIR__.'/footer.php'; ?>
