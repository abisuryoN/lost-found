<?php

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];

$settings = [
    'host' => getenv('LF_DB_HOST') ?: ($localConfig['host'] ?? 'localhost'),
    'name' => getenv('LF_DB_NAME') ?: ($localConfig['name'] ?? ''),
    'user' => getenv('LF_DB_USER') ?: ($localConfig['user'] ?? ''),
    'port' => (int) (getenv('LF_DB_PORT') ?: ($localConfig['port'] ?? 3306)),
];
$password = getenv('LF_DB_PASSWORD');
$password = $password === false ? ($localConfig['password'] ?? '') : $password;

try {
    $conn = new mysqli(
        $settings['host'],
        $settings['user'],
        $password,
        $settings['name'],
        $settings['port']
    );
    if ($conn->connect_errno || !$conn->set_charset('utf8mb4')) {
        throw new RuntimeException('Konfigurasi koneksi MySQL gagal.');
    }
} catch (mysqli_sql_exception | RuntimeException $exception) {
    http_response_code(500);
    exit('Koneksi database gagal.');
}
