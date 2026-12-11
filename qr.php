<?php
$code=isset($_GET['code'])?trim((string)$_GET['code']):'';
if(!preg_match('/^[A-Z0-9\-]{4,32}$/i',$code)){http_response_code(400);header('Content-Type: text/plain');exit('Invalid code');}
if(!function_exists('imagepng')){http_response_code(500);header('Content-Type: text/plain');exit('QR unavailable: enable the PHP GD extension');}
require __DIR__.'/includes/phpqrcode/qrlib.php';
header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
QRcode::png($code,false,QR_ECLEVEL_M,4,2);
