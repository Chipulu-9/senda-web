<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatLongDate(string $date): string
{
    $dt = new DateTime($date);
    return $dt->format('l, F j, Y');
}

function formatTimeDisplay(string $time): string
{
    $parts = explode(':', $time);
    if (count($parts) < 2) {
        return $time;
    }

    return sprintf('%s:%s:%s', $parts[0], $parts[1], $parts[2] ?? '00');
}

function formatLaptopOutTime(float $hours): string
{
    $totalMinutes = (int) round($hours * 60);
    $h = intdiv($totalMinutes, 60);
    $m = $totalMinutes % 60;

    return sprintf('%d:%02d', $h, $m);
}

function normalizeBrand(string $brand): string
{
    return strtoupper(trim($brand));
}

function brandMatches(string $a, string $b): bool
{
    return normalizeBrand($a) === normalizeBrand($b);
}

function currentPage(): string
{
    return basename($_SERVER['PHP_SELF'] ?? 'index.php');
}

function isActivePage(string $page): bool
{
    return currentPage() === $page;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function getQueryInt(string $key, int $default = 1): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);

    return ($value !== false && $value !== null && $value > 0) ? $value : $default;
}

function getSearchTerm(): string
{
    return trim((string) ($_GET['q'] ?? ''));
}

function paginate(int $total, int $page, int $perPage): array
{
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $totalPages);
    $offset = ($page - 1) * $perPage;

    return [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'offset' => $offset,
    ];
}

function validateSerialNo(string $serial): ?string
{
    if (!preg_match('/^\d{10}$/', $serial)) {
        return 'Serial number must be exactly 10 digits.';
    }

    return null;
}

function validateWorkTime(string $time): ?string
{
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
        return 'Invalid time format.';
    }

    $parts = explode(':', $time);
    $seconds = ((int) $parts[0] * 3600) + ((int) $parts[1] * 60) + (int) ($parts[2] ?? 0);
    $morningStart = 8 * 3600;
    $morningEnd = 12 * 3600 + 30 * 60;
    $afternoonStart = 14 * 3600;
    $afternoonEnd = 17 * 3600;

    $inMorning = $seconds >= $morningStart && $seconds <= $morningEnd;
    $inAfternoon = $seconds >= $afternoonStart && $seconds <= $afternoonEnd;

    if (!$inMorning && !$inAfternoon) {
        return 'Time must be within 08:00-12:30 or 14:00-17:00.';
    }

    return null;
}

function exportCsv(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    if ($output === false) {
        exit;
    }

    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}
