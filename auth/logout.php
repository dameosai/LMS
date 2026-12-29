<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

logout_user();
session_start();
flash('success', 'You have been signed out.');
redirect('auth/login.php');
