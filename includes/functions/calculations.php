<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/settings.php';

const STOCK_BRANDS = [
    'HP',
    'Dell',
    'Toshiba',
    'Asus',
    'Lenovo',
    'Acer',
    'Samsung',
    'Sony',
    'Apple',
];

function getStockByBrand(PDO $db): array
{
    $deliveryCounts = [];
    $stmt = $db->query('SELECT brand, COUNT(*) AS total FROM deliveries GROUP BY brand');
    foreach ($stmt->fetchAll() as $row) {
        $deliveryCounts[normalizeBrand($row['brand'])] = (int) $row['total'];
    }

    $issuedCounts = [];
    $stmt = $db->query(
        "SELECT d.brand, COUNT(*) AS issued
         FROM management_records m
         JOIN deliveries d ON d.id = m.delivery_id
         WHERE m.status = 'ISSUED'
         GROUP BY d.brand"
    );
    foreach ($stmt->fetchAll() as $row) {
        $issuedCounts[normalizeBrand($row['brand'])] = (int) $row['issued'];
    }

    $stock = [];
    foreach (STOCK_BRANDS as $brand) {
        $total = 0;
        $issued = 0;

        foreach ($deliveryCounts as $deliveryBrand => $count) {
            if (brandMatches($deliveryBrand, $brand)) {
                $total += $count;
            }
        }

        foreach ($issuedCounts as $issuedBrand => $count) {
            if (brandMatches($issuedBrand, $brand)) {
                $issued += $count;
            }
        }

        $stock[] = [
            'type' => $brand,
            'total_in_stock' => $total,
            'issued_out' => $issued,
            'available' => max(0, $total - $issued),
        ];
    }

    return $stock;
}

function getStockMap(PDO $db): array
{
    $map = [];
    foreach (getStockByBrand($db) as $row) {
        $map[normalizeBrand($row['type'])] = $row;
    }

    return $map;
}

function getBrandAvailable(PDO $db, string $brand): int
{
    $map = getStockMap($db);
    $key = normalizeBrand($brand);

    return (int) ($map[$key]['available'] ?? 0);
}

function isLaptopCurrentlyIssued(PDO $db, int $deliveryId, ?int $excludeRecordId = null): bool
{
    $sql = "SELECT COUNT(*) FROM management_records WHERE delivery_id = :delivery_id AND status = 'ISSUED'";
    $params = ['delivery_id' => $deliveryId];

    if ($excludeRecordId !== null) {
        $sql .= ' AND id != :exclude_id';
        $params['exclude_id'] = $excludeRecordId;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}

function canIssueLaptop(PDO $db, int $deliveryId, string $brand): array
{
    if (isLaptopCurrentlyIssued($db, $deliveryId)) {
        return ['ok' => false, 'message' => 'This laptop is already issued out and has not been returned.'];
    }

    if (getBrandAvailable($db, $brand) <= 0) {
        return ['ok' => false, 'message' => 'No available stock for this brand. Issuance blocked.'];
    }

    return ['ok' => true, 'message' => ''];
}

function getAvailability(string $brand, array $stockMap): string
{
    $key = normalizeBrand($brand);
    $available = $stockMap[$key]['available'] ?? 0;

    return $available > 0 ? 'AVAILABLE' : 'NOT AVAILABLE';
}

function getLaptopOutHours(string $timeOut, string $timeIn): float
{
    $outParts = explode(':', $timeOut);
    $inParts = explode(':', $timeIn);

    $outSeconds = ((int) $outParts[0] * 3600) + ((int) $outParts[1] * 60) + (int) ($outParts[2] ?? 0);
    $inSeconds = ((int) $inParts[0] * 3600) + ((int) $inParts[1] * 60) + (int) ($inParts[2] ?? 0);

    $diff = $inSeconds - $outSeconds;
    if ($diff < 0) {
        $diff += 86400;
    }

    return $diff / 3600;
}

function getPenalty(PDO $db, float $hours, string $brand): array
{
    $limit = getSettingInt($db, 'penalty_hours', 8);
    $fee = getSettingInt($db, 'penalty_fee', 100);
    $appleFee = getSettingInt($db, 'apple_penalty_fee', 200);

    if ($hours > $limit) {
        $amount = brandMatches($brand, 'Apple') ? $appleFee : $fee;

        return [
            'status' => 'PENALTY',
            'fee' => 'K' . $amount,
            'fee_amount' => $amount,
        ];
    }

    return [
        'status' => 'NO PENALTY',
        'fee' => 'k0',
        'fee_amount' => 0,
    ];
}

function enrichManagementRecord(array $record, PDO $db, array $stockMap): array
{
    $record['stock_status'] = getAvailability($record['brand'], $stockMap);

    if ($record['status'] === 'ISSUED') {
        $record['laptop_out_hours'] = 0;
        $record['laptop_out_display'] = '—';
        $record['penalty_status'] = 'OUT';
        $record['penalty_fee'] = '—';
        $record['penalty_amount'] = 0;
        $record['is_overdue'] = $record['date_issued_out'] < date('Y-m-d');

        return $record;
    }

    $hours = getLaptopOutHours($record['time_issued_out'], $record['time_issued_in']);
    $penalty = getPenalty($db, $hours, $record['brand']);

    $record['laptop_out_hours'] = $hours;
    $record['laptop_out_display'] = formatLaptopOutTime($hours);
    $record['penalty_status'] = $penalty['status'];
    $record['penalty_fee'] = $penalty['fee'];
    $record['penalty_amount'] = $penalty['fee_amount'];
    $record['is_overdue'] = false;

    return $record;
}

function getLectureAlerts(PDO $db): array
{
    $threshold = getSettingInt($db, 'lecture_alert_threshold', 2);

    $stmt = $db->query(
        "SELECT member_of_staff AS name, COUNT(*) AS pc_count
         FROM management_records
         WHERE status = 'ISSUED'
         GROUP BY member_of_staff
         ORDER BY pc_count DESC, member_of_staff"
    );

    $alerts = [];
    foreach ($stmt->fetchAll() as $row) {
        $count = (int) $row['pc_count'];
        $alerts[] = [
            'name' => $row['name'],
            'pc_count' => $count,
            'is_alert' => $count > $threshold,
        ];
    }

    return $alerts;
}

function getStoresAlerts(PDO $db): array
{
    $storesThreshold = getSettingInt($db, 'stores_alert_threshold', 4);
    $managerThreshold = getSettingInt($db, 'manager_alert_threshold', 6);

    $stmt = $db->query(
        "SELECT stores_personnel AS name, COUNT(*) AS pc_count
         FROM management_records
         WHERE status = 'ISSUED'
         GROUP BY stores_personnel
         ORDER BY pc_count DESC, stores_personnel"
    );

    $alerts = [];
    foreach ($stmt->fetchAll() as $row) {
        $count = (int) $row['pc_count'];
        $name = $row['name'];
        $threshold = (stripos($name, 'MANAGER') !== false && stripos($name, 'ASSISTANT') === false)
            ? $managerThreshold
            : $storesThreshold;

        $alerts[] = [
            'name' => $name,
            'pc_count' => $count,
            'is_alert' => $count > $threshold,
        ];
    }

    return $alerts;
}

function getDashboardStats(PDO $db): array
{
    $totalDeliveries = (int) $db->query('SELECT COUNT(*) FROM deliveries')->fetchColumn();
    $laptopsOutNow = (int) $db->query("SELECT COUNT(*) FROM management_records WHERE status = 'ISSUED'")->fetchColumn();
    $overdueReturns = (int) $db->query(
        "SELECT COUNT(*) FROM management_records WHERE status = 'ISSUED' AND date_issued_out < CURDATE()"
    )->fetchColumn();

    $stock = getStockByBrand($db);
    $available = array_sum(array_column($stock, 'available'));
    $lowStockBrands = array_values(array_filter($stock, fn(array $row) => $row['available'] <= 1));

    $stockMap = getStockMap($db);
    $stmt = $db->query(
        "SELECT m.*, d.brand
         FROM management_records m
         JOIN deliveries d ON d.id = m.delivery_id
         WHERE m.status = 'RETURNED'"
    );

    $penaltyTotal = 0;
    foreach ($stmt->fetchAll() as $row) {
        $enriched = enrichManagementRecord($row, $db, $stockMap);
        $penaltyTotal += $enriched['penalty_amount'];
    }

    return [
        'total_deliveries' => $totalDeliveries,
        'laptops_out_now' => $laptopsOutNow,
        'overdue_returns' => $overdueReturns,
        'available_stock' => $available,
        'low_stock_count' => count($lowStockBrands),
        'low_stock_brands' => $lowStockBrands,
        'penalty_total' => $penaltyTotal,
    ];
}

function getDashboardNotifications(PDO $db): array
{
    $notifications = [];
    $stats = getDashboardStats($db);

    if ($stats['overdue_returns'] > 0) {
        $notifications[] = [
            'type' => 'warning',
            'message' => $stats['overdue_returns'] . ' laptop(s) overdue for return.',
        ];
    }

    foreach (getLectureAlerts($db) as $alert) {
        if ($alert['is_alert']) {
            $notifications[] = [
                'type' => 'danger',
                'message' => $alert['name'] . ' has ' . $alert['pc_count'] . ' active PC(s) issued.',
            ];
        }
    }

    foreach (getStoresAlerts($db) as $alert) {
        if ($alert['is_alert']) {
            $notifications[] = [
                'type' => 'danger',
                'message' => $alert['name'] . ' exceeded issuance threshold (' . $alert['pc_count'] . ').',
            ];
        }
    }

    if ($stats['low_stock_count'] > 0) {
        $notifications[] = [
            'type' => 'warning',
            'message' => $stats['low_stock_count'] . ' brand(s) at low stock level.',
        ];
    }

    return $notifications;
}

function getDaysInStore(string $deliveryDate): int
{
    $delivery = new DateTime($deliveryDate);
    $today = new DateTime('today');

    return (int) $delivery->diff($today)->format('%r%a');
}

function getAvailableDeliveries(PDO $db): array
{
    return $db->query(
        "SELECT d.*
         FROM deliveries d
         WHERE NOT EXISTS (
             SELECT 1 FROM management_records m
             WHERE m.delivery_id = d.id AND m.status = 'ISSUED'
         )
         ORDER BY d.laptop_no"
    )->fetchAll();
}

function getIssuedRecords(PDO $db): array
{
    return $db->query(
        "SELECT m.*, d.laptop_no, d.brand, d.serial_no, d.model
         FROM management_records m
         JOIN deliveries d ON d.id = m.delivery_id
         WHERE m.status = 'ISSUED'
         ORDER BY m.date_issued_out DESC"
    )->fetchAll();
}
