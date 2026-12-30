<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/functions/auth.php';

logout_user();

session_start();
set_flash('info', 'Anda telah keluar dari sistem.');
redirect('index.php');
