<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use TelegramDrive\Auth;

Auth::logout();
header('Location: /');
exit;
