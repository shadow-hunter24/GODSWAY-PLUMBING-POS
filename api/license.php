<?php
declare(strict_types=1);
require __DIR__ . '/../config.php';
header('Content-Type: application/json');

// Dev short-circuit
if ($LICENSE_CONFIG['client_id'] === 'dev') {
    echo json_encode(['active' => true, 'reason' => 'dev']);
    exit;
}

$cacheFile = __DIR__ . '/../data/license_cache.json';

// Allow forced cache bypass via ?force=1 (used by Retry button)
$force = ($_GET['force'] ?? '') === '1';
if ($force && file_exists($cacheFile)) {
    unlink($cacheFile);
}

try {
    $ctx = stream_context_create(['http' => ['timeout' => 6]]);
    $raw = @file_get_contents($LICENSE_CONFIG['gist_url'], false, $ctx);

    if ($raw === false) {
        throw new \RuntimeException('fetch_failed');
    }

    $data    = json_decode($raw, true);
    $clients = $data['clients'] ?? [];
    $clientId = $LICENSE_CONFIG['client_id'];

    if (!isset($clients[$clientId])) {
        echo json_encode(['active' => false, 'reason' => 'unregistered']);
        exit;
    }

    $entry = $clients[$clientId];
    $isActive = (bool)($entry['active'] ?? false);

    $cache = [
        'client_id' => $clientId,
        'active'    => $isActive,
        'cached_at' => (new \DateTime())->format(\DateTime::ATOM),
        'name'      => $entry['name'] ?? '',
    ];
    file_put_contents($cacheFile, json_encode($cache));

    echo json_encode(['active' => $isActive, 'reason' => 'live']);
    exit;
} catch (\Throwable $e) {
    error_log('license.php: fetch error: ' . $e->getMessage());

    // Fall back to cache
    if (file_exists($cacheFile)) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached) && isset($cached['cached_at'])) {
            $age = time() - strtotime($cached['cached_at']);
            if ($age < $LICENSE_CONFIG['grace_hours'] * 3600) {
                echo json_encode(['active' => (bool)($cached['active'] ?? true), 'reason' => 'cache']);
                exit;
            }
        }
        // Cache too old
        echo json_encode(['active' => true, 'reason' => 'grace_expired_fail_open']);
        exit;
    }

    // No cache at all
    echo json_encode(['active' => true, 'reason' => 'no_cache_fail_open']);
    exit;
}
