<?php
require_once __DIR__ . '/includes/auth.php';
redirect(user() ? home_for(user()['role']) : 'login.php');
