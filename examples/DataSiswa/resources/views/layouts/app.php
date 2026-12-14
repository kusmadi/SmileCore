<?php

use SmileCore\Theme\Aurora\Aurora;

/**
 * Layout tipis di atas template Aurora: hanya data aplikasi yang disiapkan di sini.
 * Shell, sidebar, topbar, dan escaping ada di `templates/layout.php` milik paket.
 */
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$onStudents = str_starts_with(is_string($path) ? $path : '/', '/students');

$brand = 'DataSiswa';
$title = trim($this->section('title', 'SmileCore'));
$nav = [
    ['label' => 'Beranda', 'href' => $this->route('home'), 'active' => !$onStudents],
    ['label' => 'Data Siswa', 'href' => $this->route('students.index'), 'active' => $onStudents],
];
$footer = sprintf(
    'SmileCore %s · PHP %s · server-rendered, tanpa build step',
    (string) ($version ?? ''),
    PHP_VERSION,
);

require Aurora::from()->template('layout');
