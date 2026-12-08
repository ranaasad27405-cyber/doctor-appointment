<?php
date_default_timezone_set('Asia/Karachi');

// The database lives outside the web folder so nobody can download it
define('DATA_DIR', getenv('CLINIC_DATA') ?: '/var/lib/clinic');

function db(): PDO {
    $db = new PDO('sqlite:' . DATA_DIR . '/clinic.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE IF NOT EXISTS appointments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        doctor TEXT NOT NULL,
        date TEXT NOT NULL,
        time TEXT NOT NULL,
        token TEXT NOT NULL UNIQUE,
        UNIQUE (doctor, date, time)
    )');
    return $db;
}
