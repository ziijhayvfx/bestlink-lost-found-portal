<?php
require_once __DIR__.'/config.php';
echo "<h2>Bestlink Lost & Found - Setup</h2>";
try{
  $pdo->exec("SELECT 1");
  echo "<p>Database connected: ".DB_NAME."</p>";
  $u=$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'];
  echo "<p>Users: $u</p>";
  echo "<p>Default logins:<br><b>Admin:</b> admin@bestlink.edu.ph / admin123<br><b>OSAS:</b> osas@bestlink.edu.ph / osas123</p>";
  echo "<p><a href='index.php'>Go to login</a></p>";
}catch(Exception $e){
  echo "<p>Error: ".htmlspecialchars($e->getMessage())."</p>";
  echo "<p>1. Start Laragon (Apache + MySQL)<br>2. Create DB <b>bestlink_lost_found</b> via HeidiSQL<br>3. Import <b>database.sql</b><br>4. Put this folder in <b>C:\\laragon\\www\\lost_found</b></p>";
}
