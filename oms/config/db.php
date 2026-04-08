<?php
function omisEnv(string $key, ?string $default = null): ?string {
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

function omisNormalizePath(string $path): string {
    $path = '/' . trim($path, '/');
    return $path === '/' ? '' : $path;
}

function omisDetectScheme(): string {
    $https = (string)($_SERVER['HTTPS'] ?? '');
    $proto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($https === 'on' || $https === '1' || $proto === 'https') {
        return 'https';
    }
    return 'http';
}

function omisDetectHost(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        return trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
    }
    return (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function omisDetectAppBasePath(): string {
    $default = '/oms';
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

    return omisNormalizePath($relative);
}

function omisBuildBaseUrl(string $path): string {
    return omisDetectScheme() . '://' . omisDetectHost() . omisNormalizePath($path);
}

$omsPath = omisEnv('OMS_BASE_PATH', omisDetectAppBasePath());
$dtsPath = preg_replace('#/oms$#i', '/dts', omisNormalizePath((string)$omsPath));
if (!is_string($dtsPath) || $dtsPath === '') {
    $dtsPath = '/dts';
}

define('BASE_URL', rtrim((string)omisEnv('OMS_BASE_URL', omisBuildBaseUrl((string)$omsPath)), '/'));
define('DTS_BASE_URL', rtrim((string)omisEnv('DTS_BASE_URL', omisBuildBaseUrl($dtsPath)), '/'));
define('APP_NAME', 'OMIS');
define('APP_FULL', 'Office of the Mayor Information System');
define('APP_ORG',  'LGU Siniloan, Laguna');
define('DB_HOST', (string)omisEnv('OMIS_DB_HOST', '127.0.0.1'));
define('DB_PORT', (string)omisEnv('OMIS_DB_PORT', '3306'));
define('DB_USER', (string)omisEnv('OMIS_DB_USER', 'root'));
define('DB_PASS', (string)omisEnv('OMIS_DB_PASS', ''));
define('DB_NAME', (string)omisEnv('OMIS_DB_NAME', 'omis_db'));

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
                error_log('OMIS DB Error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'A system error occurred.']);
                exit;
            }
        }
        return self::$instance;
    }
}
