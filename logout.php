<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

logout_user();
session_start();
flash_set('info', 'You have been signed out safely.');
redirect('index.php');
