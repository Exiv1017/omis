<?php
// dts/config/db.php
// BASE_URL remains for backward compatibility and points to OMS.

function dtsEnv(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    if (($value === false || $value === null || $value === '') && array_key_exists($key, $_ENV)) {
        $value = $_ENV[$key];
    }
    if (($value === false || $value === null || $value === '') && array_key_exists($key, $_SERVER)) {
        $value = $_SERVER[$key];
    }
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return $value;
}

function dtsNormalizePath(string $path): string {
    $path = '/' . trim($path, '/');
    return $path === '/' ? '' : $path;
}

function dtsDetectScheme(): string {
    $https = (string)($_SERVER['HTTPS'] ?? '');
    $proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($https === 'on' || $https === '1' || $proto === 'https') {
        return 'https';
    }
    return 'http';
}

function dtsDetectHost(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        return trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
    }
    return (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function dtsDetectAppBasePath(): string {
    $default = '/dts';
    $docRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($docRoot === '') {
        return $default;
    }

    $docRootReal = realpath($docRoot);
    $appRootReal = realpath(__DIR__ . '/..');
    if ($docRootReal === false || $appRootReal === false) {
        return $default;
    }

    $docRootNorm = str_replace('\\', '/', rtrim($docRootReal, '/\\'));
    $appRootNorm = str_replace('\\', '/', rtrim($appRootReal, '/\\'));

    if (stripos($appRootNorm, $docRootNorm) !== 0) {
        return $default;
    }

    $relative = substr($appRootNorm, strlen($docRootNorm));
    if ($relative === false) {
        return $default;
    }

    return dtsNormalizePath($relative);
}

function dtsBuildBaseUrl(string $path): string {
    return dtsDetectScheme() . '://' . dtsDetectHost() . dtsNormalizePath($path);
}

$dtsPath = dtsEnv('DTS_BASE_PATH', dtsDetectAppBasePath());
$omsPath = preg_replace('#/dts$#i', '/oms', dtsNormalizePath((string)$dtsPath));
if (!is_string($omsPath) || $omsPath === '') {
    $omsPath = '/oms';
}

define('DTS_BASE_URL', rtrim((string)dtsEnv('DTS_BASE_URL', dtsBuildBaseUrl((string)$dtsPath)), '/'));
define('OMS_BASE_URL', rtrim((string)dtsEnv('OMS_BASE_URL', dtsBuildBaseUrl($omsPath)), '/'));
define('IMS_BASE_URL', rtrim((string)dtsEnv('IMS_BASE_URL', OMS_BASE_URL), '/'));

define('BASE_URL', OMS_BASE_URL);
define('APP_NAME', 'OM Title Trail System');
define('APP_ORG',  'Office of the Mayor — LGU Siniloan, Laguna');

define('DB_HOST', (string)dtsEnv('OMIS_DB_HOST', '127.0.0.1'));
define('DB_PORT', (string)dtsEnv('OMIS_DB_PORT', '3306'));
define('DB_USER', (string)dtsEnv('OMIS_DB_USER', 'root'));
define('DB_PASS', (string)dtsEnv('OMIS_DB_PASS', ''));
define('DB_NAME', (string)dtsEnv('OMIS_DB_NAME', 'omis_db'));

class Database {
    private static ?PDO $instance = null;
    public static function connect(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 5,
                ]);
            } catch (PDOException $e) {
                error_log('DB Connection failed: ' . $e->getMessage());
                http_response_code(500);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'A system error occurred.']);
                exit;
            }
        }
        return self::$instance;
    }
}