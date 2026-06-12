<?php
require_once __DIR__ . '/gate.php';
worst_gate_check();
session_name('worst_session');
session_start();
session_destroy();
header('Location: /worst/login.php');
exit;
