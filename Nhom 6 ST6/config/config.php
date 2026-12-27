<?php
// Cấu hình kết nối MySQL cho WampServer
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

const DB_HOST = 'localhost';
const DB_NAME = 'task_management';
const DB_USER = 'root';
const DB_PASS = '';
const APP_NAME = 'TaskFlow - Quản lý công việc';

require_once __DIR__ . '/database.php';
