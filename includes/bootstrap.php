<?php
declare(strict_types=1);
require_once __DIR__.'/helpers.php';
$configFile=__DIR__.'/../config/config.php';
if (!file_exists($configFile)) { http_response_code(500); exit('Copy config/config.example.php to config/config.php'); }
$config=require $configFile;
if (session_status()!==PHP_SESSION_ACTIVE) {
 $secure=!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
 session_set_cookie_params(['httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
 session_start();
}
try {
 $dsn='mysql:host='.$config['db']['host'].';dbname='.$config['db']['name'].';charset='.($config['db']['charset']??'utf8mb4');
 $pdo=new PDO($dsn,$config['db']['user'],$config['db']['password'],[
  PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES=>false
 ]);
} catch(PDOException $e) { http_response_code(500); exit('Database connection failed. Check config/config.php and MySQL.'); }
