<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    $base = defined('BASE_PATH') ? BASE_PATH : '';
    if ($path === '' || $path === '/') {
        return ($base === '' ? '/' : $base . '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function consumeFlash(): ?array
{
    if (!isset($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function isActive(string $page): bool
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    return $current === $page;
}

/** Compte des notifications non lues (mis en cache pour la requête courante). */
function unreadNotificationsCount(): int
{
    static $count = null;
    if ($count !== null) return $count;
    if (!class_exists('ApiClient') || !class_exists('Auth') || !Auth::token()) {
        return $count = 0;
    }
    try {
        $api = new ApiClient(Auth::token());
        $res = $api->get('/api/notifications/count');
        return $count = (int)($res['body']['nonLues'] ?? 0);
    } catch (\Throwable $e) {
        return $count = 0;
    }
}

/** Formate un nombre d'heures en "X j Y h" / "X h" / "X min". */
function formatDureeHeures(float $heures): string
{
    if ($heures <= 0) return '—';
    if ($heures < 1) {
        $min = (int)round($heures * 60);
        return $min . ' min';
    }
    $jours = (int)floor($heures / 24);
    $reste = (int)round($heures - $jours * 24);
    if ($jours > 0) {
        return $jours . ' j' . ($reste > 0 ? ' ' . $reste . ' h' : '');
    }
    return (int)round($heures) . ' h';
}