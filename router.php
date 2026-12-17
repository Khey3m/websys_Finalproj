<?php
// PHP development server router. Protect source, configuration, and private uploads.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$pages = ['login.php','creatuser.php','dashboard.php','studentlist.php','register.php','profile.php','settings.php','get_student.php','export_students.php','download_document.php','logout.php'];
if ($path === '/') { header('Location: login.php'); exit; }
if (in_array(ltrim($path, '/'), $pages, true)) return false;
if (in_array($path, ['/style.css','/assets/app.css','/assets/app.js'], true)) return false;
http_response_code(404); echo 'Not found';
