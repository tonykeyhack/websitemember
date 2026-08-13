<?php
require_once dirname(__DIR__) . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
function j($s,$m,$e=array(),$h=200){http_response_code($h);echo json_encode(array_merge(array('status'=>$s,'message'=>$m),$e),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$hdsn=strtoupper(trim(isset($_GET['hdsn'])?(string)$_GET['hdsn']:''));
if(!preg_match('/^RLBX-[A-Z0-9]{5}-[A-Z0-9]{5}$/',$hdsn))j('invalid_request','Kode RLBX tidak valid.',array(),400);
$db=null;if(isset($konek)&&$konek instanceof mysqli)$db=$konek;elseif(isset($conn)&&$conn instanceof mysqli)$db=$conn;elseif(isset($mysqli)&&$mysqli instanceof mysqli)$db=$mysqli;
if(!$db)j('server_config_error','Koneksi database tidak ditemukan.',array(),500);
$stmt=mysqli_prepare($db,'SELECT nama,hdsn,status,expired,roblox_user_id,roblox_username,roblox_bound_at FROM member WHERE hdsn=? LIMIT 1');
if(!$stmt)j('database_error','Query gagal.',array(),500);mysqli_stmt_bind_param($stmt,'s',$hdsn);mysqli_stmt_execute($stmt);$r=mysqli_stmt_get_result($stmt);$m=$r?mysqli_fetch_assoc($r):null;mysqli_stmt_close($stmt);
if(!$m)j('not_found','Kode RLBX tidak ditemukan.',array(),404);
j('ok','OK',$m);
