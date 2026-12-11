<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';
require __DIR__ . '/../includes/rekapitulasi.php';
require_admin();

$currentYear = (int) date('Y');
$currentMonthNumber = (int) date('n');
$requestedMonth = $_GET['month'] ?? null;
$requestedYear = $_GET['year'] ?? $currentYear;
$requestedMonthNumber = $_GET['month_number'] ?? $requestedMonth ?? $currentMonthNumber;
if (is_string($requestedMonth) && preg_match('/^\d{4}-\d{2}$/', $requestedMonth) === 1) {
    [$requestedYear, $requestedMonthNumber] = explode('-', $requestedMonth, 2);
}
$requestedYear = is_string($requestedYear) || is_int($requestedYear) ? (string) $requestedYear : '';
$requestedMonthNumber = is_string($requestedMonthNumber) || is_int($requestedMonthNumber)
    ? (string) $requestedMonthNumber
    : '';
$firstReportDateQuery = db()->prepare(
    'SELECT MIN(created_at) FROM documents WHERE type IN (?, ?, ?)'
);
$firstReportDateQuery->execute(['Pencatatan Baru', 'Perpanjangan', 'EPO']);
$firstReportDate = $firstReportDateQuery->fetchColumn();
$firstReportYear = is_string($firstReportDate) && $firstReportDate !== ''
    ? min($currentYear, (int) substr($firstReportDate, 0, 4))
    : $currentYear;
$firstReportYear = max(2000, $firstReportYear);
$reportYears = range($firstReportYear, $currentYear);
$monthError = null;
if (
    preg_match('/^\d{4}$/', $requestedYear) !== 1
    || preg_match('/^(?:[1-9]|1[0-2])$/', $requestedMonthNumber) !== 1
    || (int) $requestedYear < $firstReportYear
    || (int) $requestedYear > $currentYear
) {
    http_response_code(400);
    $monthError = 'Bulan atau tahun laporan tidak valid. Silakan pilih periode yang tersedia.';
    $requestedYear = (string) $currentYear;
    $requestedMonthNumber = (string) $currentMonthNumber;
}
$month = sprintf('%04d-%02d', (int) $requestedYear, (int) $requestedMonthNumber);
$monthStart = new DateTimeImmutable($month . '-01');

$monthEndDate = $monthStart->modify('last day of this month')->format('Y-m-d');
$monthStartDateTime = $monthStart->format('Y-m-01 00:00:00');
$monthEndDateTime = $monthEndDate . ' 23:59:59';
$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$monthLabel = $monthNames[(int) $monthStart->format('n')] . ' ' . $monthStart->format('Y');
$monthlyServiceTypes = [
    'Pencatatan Baru',
    'Perpanjangan',
    'EPO',
    'Pencatatan Kunjungan WNA',
    'Program Partners/Kerjasama',
];
$monthlyServiceDocumentTypes = array_merge($monthlyServiceTypes, ['Pencatatan Lainnya']);
$yearStartDateTime = $monthStart->format('Y-01-01 00:00:00');
$nextMonthStartDateTime = $monthStart->modify('first day of next month')->format('Y-m-d 00:00:00');
$serviceTypePlaceholders = implode(', ', array_fill(0, count($monthlyServiceDocumentTypes), '?'));
$serviceCountQuery = db()->prepare(
    'SELECT CASE WHEN type = ? THEN ? ELSE type END AS service_type,
            SUM(CASE WHEN created_at < ? THEN 1 ELSE 0 END) AS previous_count,
            SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS selected_count
     FROM documents
     WHERE type IN (' . $serviceTypePlaceholders . ')
       AND created_at >= ? AND created_at < ?
     GROUP BY service_type'
);
$serviceCountQuery->execute(array_merge(
    ['Pencatatan Lainnya', 'Pencatatan Kunjungan WNA', $monthStartDateTime, $monthStartDateTime],
    $monthlyServiceDocumentTypes,
    [$yearStartDateTime, $nextMonthStartDateTime]
));
$monthlyServiceCounts = array_fill_keys($monthlyServiceTypes, ['previous' => 0, 'selected' => 0]);
foreach ($serviceCountQuery->fetchAll() as $serviceCount) {
    $monthlyServiceCounts[$serviceCount['service_type']] = [
        'previous' => (int) $serviceCount['previous_count'],
        'selected' => (int) $serviceCount['selected_count'],
    ];
}
$previousServiceTotal = array_sum(array_column($monthlyServiceCounts, 'previous'));
$selectedServiceTotal = array_sum(array_column($monthlyServiceCounts, 'selected'));
$previousMonthNumber = (int) $monthStart->format('n') - 1;
$previousPeriodLabel = $previousMonthNumber > 0
    ? 'KONDISI BULAN JAN s.d ' . strtoupper($monthNames[$previousMonthNumber]) . ' ' . $monthStart->format('Y')
    : 'KONDISI BULAN SEBELUMNYA';
$selectedPeriodLabel = 'KONDISI BULAN ' . strtoupper($monthNames[(int) $monthStart->format('n')]) . ' ' . $monthStart->format('Y');

$query = db()->prepare(
    'SELECT d.id, d.type, d.user_id, d.created_at, u.perusahaan AS account_company,
            u.alamat_perusahaan AS account_company_address,
            u.kab_kota_perusahaan, u.kecamatan_perusahaan, u.desa_kelurahan_perusahaan,
            a.fields_json
     FROM documents d
     LEFT JOIN users u ON u.id = d.user_id
     LEFT JOIN tka_applications a ON a.document_id = d.id
     WHERE d.type IN (?, ?, ?) AND d.created_at <= ?
     ORDER BY d.created_at ASC, d.id ASC'
);
$query->execute(['Pencatatan Baru', 'Perpanjangan', 'EPO', $monthEndDateTime]);
$documents = $query->fetchAll();

$reminderQuery = db()->prepare(
    'SELECT d.id, d.type, d.name, d.user_id, d.status, d.created_at, d.completion_document_stored_name,
            u.perusahaan AS account_company, a.fields_json
     FROM documents d
     LEFT JOIN users u ON u.id = d.user_id
     LEFT JOIN tka_applications a ON a.document_id = d.id
     WHERE d.type IN (?, ?, ?)
     ORDER BY d.user_id ASC, d.created_at DESC, d.id DESC'
);
$reminderQuery->execute(['Pencatatan Baru', 'Perpanjangan', 'EPO']);
$reminderDocuments = $reminderQuery->fetchAll();
$reminderFieldsByDocument = [];
foreach ($reminderDocuments as $index => $reminderDocument) {
    $fields = json_decode((string) ($reminderDocument['fields_json'] ?? ''), true);
    if (!is_array($fields)) {
        $fields = [];
    }
    $reminderFieldsByDocument[$reminderDocument['id']] = $fields;
    $accountCompany = trim((string) ($reminderDocument['account_company'] ?? ''));
    $savedSponsor = trim((string) ($fields['sponsor'] ?? ''));
    $reminderDocuments[$index]['company'] = $reminderDocument['type'] === 'EPO'
        ? $accountCompany
        : ($savedSponsor !== '' ? $savedSponsor : $accountCompany);
}
$upcomingStayExpirations = tka_upcoming_stay_expirations(
    $reminderDocuments,
    $reminderFieldsByDocument,
    new DateTimeImmutable('today')
);

$activities = [];
$personStates = [];
$unmatchedEvents = [];
$monthlyApplicationEvents = [];
$totals = ['Pencatatan Baru' => 0, 'Perpanjangan' => 0, 'EPO' => 0];
$monthAbbreviations = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];
$monthlyActivityChart = ['labels' => [], 'new' => [], 'extensions' => [], 'epo' => []];
$chartMonthIndexes = [];
for ($offset = 11; $offset >= 0; $offset--) {
    $chartMonth = $monthStart->modify('-' . $offset . ' months');
    $monthKey = $chartMonth->format('Y-m');
    $chartMonthIndexes[$monthKey] = count($monthlyActivityChart['labels']);
    $monthlyActivityChart['labels'][] = $monthAbbreviations[(int) $chartMonth->format('n')] . ' ' . $chartMonth->format('y');
    $monthlyActivityChart['new'][] = 0;
    $monthlyActivityChart['extensions'][] = 0;
    $monthlyActivityChart['epo'][] = 0;
}

foreach ($documents as $document) {
    $fields = json_decode((string) ($document['fields_json'] ?? ''), true);
    if (!is_array($fields)) {
        $fields = [];
    }
    foreach (['kab_kota_perusahaan', 'kecamatan_perusahaan', 'desa_kelurahan_perusahaan'] as $profileField) {
        if (trim((string) ($fields[$profileField] ?? '')) === '') {
            $fields[$profileField] = (string) ($document[$profileField] ?? '');
        }
    }

    $accountCompany = trim((string) ($document['account_company'] ?? ''));
    $savedSponsor = trim((string) ($fields['sponsor'] ?? ''));
    $companyName = $document['type'] === 'EPO'
        ? $accountCompany
        : ($savedSponsor !== '' ? $savedSponsor : $accountCompany);
    if ($companyName === '') {
        $companyName = 'Perusahaan belum tercatat';
    }
    $companyKey = recap_company_key($companyName);
    $documentType = (string) $document['type'];
    $documentDate = (string) $document['created_at'];
    $monthKey = substr($documentDate, 0, 7);
    if (isset($chartMonthIndexes[$monthKey])) {
        $chartIndex = $chartMonthIndexes[$monthKey];
        if ($documentType === 'Pencatatan Baru') {
            $monthlyActivityChart['new'][$chartIndex]++;
        } elseif ($documentType === 'Perpanjangan') {
            $monthlyActivityChart['extensions'][$chartIndex]++;
        } elseif ($documentType === 'EPO') {
            $monthlyActivityChart['epo'][$chartIndex]++;
        }
    }

    if (!isset($activities[$companyKey])) {
        $activities[$companyKey] = [
            'company' => $companyName,
            'new' => 0,
            'extensions' => 0,
            'epo' => 0,
            'active' => 0,
            'expiring' => 0,
        ];
    }

    $passportKey = recap_passport_key($fields);
    $personKey = $companyKey . "\0" . $passportKey;
    $expiry = trim((string) ($fields['menetap_sampai'] ?? ''));
    if ($expiry !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) {
        $expiry = '';
    }

    if ($documentType === 'Pencatatan Baru' && $passportKey !== '') {
        $personStates[$personKey] = [
            'company_key' => $companyKey,
            'company' => $companyName,
            'company_address' => (string) ($document['account_company_address'] ?? ''),
            'name' => trim((string) ($fields['nama_tka'] ?? 'Nama tidak tersedia')),
            'passport' => $passportKey,
            'active' => true,
            'expiry' => $expiry,
            'last_type' => $documentType,
            'fields' => $fields,
            'last_date' => $documentDate,
        ];
    } elseif ($documentType === 'Pencatatan Baru' && $monthKey === $month) {
        $unmatchedEvents[] = [
            'company' => $companyName,
            'name' => trim((string) ($fields['nama_tka'] ?? 'Nama tidak tersedia')),
            'type' => $documentType,
            'date' => $documentDate,
            'reason' => 'Nomor paspor kosong',
        ];
    } elseif ($documentType === 'Perpanjangan' && $passportKey !== '' && isset($personStates[$personKey])) {
        $personStates[$personKey]['expiry'] = $expiry;
        $personStates[$personKey]['name'] = trim((string) ($fields['nama_tka'] ?? $personStates[$personKey]['name']));
        $personStates[$personKey]['company_address'] = (string) ($document['account_company_address'] ?? $personStates[$personKey]['company_address']);
        $personStates[$personKey]['last_type'] = $documentType;
        $personStates[$personKey]['fields'] = $fields;
        $personStates[$personKey]['last_date'] = $documentDate;
    } elseif ($documentType === 'Perpanjangan' && $monthKey === $month) {
        $unmatchedEvents[] = [
            'company' => $companyName,
            'name' => trim((string) ($fields['nama_tka'] ?? 'Nama tidak tersedia')),
            'type' => $documentType,
            'date' => $documentDate,
            'reason' => $passportKey === '' ? 'Nomor paspor kosong' : 'Belum ada Pencatatan Baru yang cocok',
        ];
    } elseif ($documentType === 'EPO' && $passportKey !== '' && isset($personStates[$personKey])) {
        $personStates[$personKey]['active'] = false;
        $personStates[$personKey]['last_type'] = $documentType;
    } elseif ($documentType === 'EPO' && $monthKey === $month) {
        $unmatchedEvents[] = [
            'company' => $companyName,
            'name' => trim((string) ($fields['nama_tka'] ?? 'Nama tidak tersedia')),
            'type' => $documentType,
            'date' => $documentDate,
            'reason' => $passportKey === '' ? 'Nomor paspor kosong' : 'Belum ada Pencatatan Baru yang cocok',
        ];
    }

    if ($monthKey !== $month) {
        continue;
    }

    if ($documentType === 'Pencatatan Baru') {
        $activities[$companyKey]['new']++;
    } elseif ($documentType === 'Perpanjangan') {
        $activities[$companyKey]['extensions']++;
    } elseif ($documentType === 'EPO') {
        $activities[$companyKey]['epo']++;
    }
    $totals[$documentType]++;
    $monthlyApplicationEvents[] = [
        'company' => $companyName,
        'company_address' => (string) ($document['account_company_address'] ?? ''),
        'date' => $documentDate,
        'fields' => $fields,
        'type' => $documentType,
    ];
}

$expiringPeople = $upcomingStayExpirations;
foreach ($personStates as $person) {
    if (!$person['active']) {
        continue;
    }
    $companyKey = $person['company_key'];
    if (!isset($activities[$companyKey])) {
        $activities[$companyKey] = [
            'company' => $person['company'],
            'new' => 0,
            'extensions' => 0,
            'epo' => 0,
            'active' => 0,
            'expiring' => 0,
        ];
    }
    $activities[$companyKey]['active']++;
}
foreach ($upcomingStayExpirations as $person) {
    $companyName = trim((string) $person['company']) ?: 'Perusahaan belum tercatat';
    $companyKey = recap_company_key($companyName);
    if (isset($activities[$companyKey])) {
        $activities[$companyKey]['expiring']++;
    }
}

$companyRows = array_values(array_filter($activities, static fn (array $row): bool => $row['new'] > 0));
usort($companyRows, static function (array $left, array $right): int {
    $byNewCount = $right['new'] <=> $left['new'];
    return $byNewCount !== 0 ? $byNewCount : strcasecmp($left['company'], $right['company']);
});
$companyRows = array_slice($companyRows, 0, 10);
$activeTotal = count(array_filter($personStates, static fn (array $person): bool => $person['active']));
$expiringTotal = count($expiringPeople);
$summaryRows = [];
foreach ($companyRows as $index => $row) {
    $summaryRows[] = [
        (string) ($index + 1),
        $row['company'],
        (string) $row['new'],
        (string) $row['extensions'],
        (string) $row['active'],
        (string) $row['expiring'],
    ];
}
$expiringRows = [];
foreach ($expiringPeople as $person) {
    $expiringRows[] = [$person['company'], $person['name'], $person['expiration'], $person['type']];
}
$activePeople = array_values(array_filter($personStates, static fn (array $person): bool => $person['active']));
usort($activePeople, static function (array $left, array $right): int {
    $byCompany = strcasecmp($left['company'], $right['company']);
    return $byCompany !== 0 ? $byCompany : strcasecmp($left['name'], $right['name']);
});
$rosterRows = [];
foreach ($activePeople as $index => $person) {
    $fields = $person['fields'];
    $rosterRows[] = recap_template_record(
        $fields,
        $person['company'],
        $person['company_address'],
        $person['last_date'],
        $index + 1,
        'AKTIF - BELUM EPO'
    );
}
$monthlyApplicationRows = [];
$epoRows = [];
$epoExportRows = [];
foreach ($monthlyApplicationEvents as $event) {
    if ($event['type'] === 'EPO') {
        $fields = $event['fields'];
        $epoRows[] = [
            $event['date'],
            $event['company'],
            (string) ($fields['nama_tka'] ?? ''),
            (string) ($fields['no_passport'] ?? ''),
            (string) ($fields['warga_negara'] ?? ''),
            (string) ($fields['jabatan'] ?? ''),
            (string) ($fields['termination_date'] ?? ''),
            (string) ($fields['must_leave_indonesia'] ?? ''),
            (string) ($fields['nomor_surat_pencatatan'] ?? ''),
            (string) ($fields['nomor_epo_imigrasi'] ?? ''),
        ];
        $epoExportRows[] = [
            (string) (count($epoExportRows) + 1),
            $event['date'],
            $event['company'],
            (string) ($fields['nama_tka'] ?? ''),
            (string) ($fields['no_passport'] ?? ''),
            (string) ($fields['warga_negara'] ?? ''),
            (string) ($fields['jabatan'] ?? ''),
            (string) ($fields['termination_date'] ?? ''),
            (string) ($fields['must_leave_indonesia'] ?? ''),
            (string) ($fields['nomor_surat_pencatatan'] ?? ''),
            (string) ($fields['nomor_epo_imigrasi'] ?? ''),
        ];
        continue;
    }
    $status = match ($event['type']) {
        'Pencatatan Baru' => 'PENCATATAN BARU',
        'Perpanjangan' => 'PERPANJANGAN',
        default => $event['type'],
    };
    $monthlyApplicationRows[] = recap_template_record(
        $event['fields'],
        $event['company'],
        $event['company_address'],
        $event['date'],
        count($monthlyApplicationRows) + 1,
        $status
    );
}
$unmatchedRows = [];
$unmatchedCounts = ['Pencatatan Baru' => 0, 'Perpanjangan' => 0, 'EPO' => 0];
$unmatchedTkaEvents = [];
foreach ($unmatchedEvents as $event) {
    if ($event['type'] === 'EPO') {
        continue;
    }
    $unmatchedTkaEvents[] = $event;
    $unmatchedCounts[$event['type']]++;
    $unmatchedRows[] = [$event['company'], $event['name'], $event['type'], $event['date'], $event['reason']];
}

$requestedExport = $_GET['export'] ?? '';
$export = is_string($requestedExport) ? trim($requestedExport) : '';
$reportDocumentQuery = null;
if (in_array($export, ['kerjasama-xlsx', 'kunjungan-xlsx'], true)) {
    $reportTypes = $export === 'kerjasama-xlsx'
        ? ['Program Partners/Kerjasama']
        : ['Pencatatan Kunjungan WNA', 'Pencatatan Lainnya'];
    $placeholders = implode(', ', array_fill(0, count($reportTypes), '?'));
    $reportDocumentQuery = db()->prepare(
        'SELECT d.type, d.created_at, d.user_name, u.perusahaan, a.fields_json
         FROM documents d
         LEFT JOIN users u ON u.id = d.user_id
         LEFT JOIN tka_applications a ON a.document_id = d.id
         WHERE d.type IN (' . $placeholders . ') AND d.created_at BETWEEN ? AND ?
         ORDER BY d.created_at ASC, d.id ASC'
    );
    $reportDocumentQuery->execute(array_merge($reportTypes, [$monthStartDateTime, $monthEndDateTime]));
    $reportDocuments = $reportDocumentQuery->fetchAll();

    if ($export === 'kerjasama-xlsx') {
        $rows = [];
        foreach ($reportDocuments as $reportDocument) {
            $fields = json_decode((string) ($reportDocument['fields_json'] ?? ''), true);
            if (!is_array($fields)) {
                $fields = [];
            }
            $people = is_array($fields['_daftar_tka'] ?? null)
                ? array_values(array_filter($fields['_daftar_tka'], 'is_array'))
                : [$fields];
            foreach ($people as $person) {
                $rows[] = [
                    (string) (count($rows) + 1),
                    (string) $reportDocument['created_at'],
                    (string) ($reportDocument['perusahaan'] ?? ''),
                    (string) ($person['nama_tka'] ?? ''),
                    (string) ($person['jenis_kelamin'] ?? ''),
                    (string) ($person['warga_negara'] ?? ''),
                    (string) ($person['no_passport'] ?? ''),
                    (string) ($person['tempat_penugasan'] ?? ''),
                    (string) ($person['tempat_tinggal'] ?? ''),
                    (string) ($person['tanggal_kedatangan'] ?? ''),
                    (string) ($person['tanggal_keluar'] ?? ''),
                ];
            }
        }
        recap_download_rows_xlsx(
            'rekapitulasi-kerjasama',
            'REKAP KERJASAMA',
            'REKAPITULASI KERJASAMA',
            $month,
            $monthLabel,
            ['No', 'Tanggal Pengajuan', 'Perusahaan', 'Nama TKA/WNA', 'Jenis Kelamin', 'Warga Negara', 'Nomor Paspor', 'Tempat Penugasan', 'Alamat Tempat Tinggal', 'Tanggal Kedatangan', 'Tanggal Keluar'],
            $rows
        );
    }

    $rows = [];
    foreach ($reportDocuments as $reportDocument) {
        $fields = json_decode((string) ($reportDocument['fields_json'] ?? ''), true);
        if (!is_array($fields)) {
            $fields = [];
        }
        $rows[] = [
            (string) (count($rows) + 1),
            (string) $reportDocument['created_at'],
            (string) $reportDocument['type'],
            (string) ($reportDocument['user_name'] ?? ''),
            (string) ($reportDocument['perusahaan'] ?? ''),
            (string) ($fields['tujuan_kunjungan'] ?? ''),
            (string) ($fields['tujuan_kunjungan_lainnya'] ?? ''),
            (string) ($fields['tanggal_mulai'] ?? ''),
            (string) ($fields['tanggal_selesai'] ?? ''),
        ];
    }
    recap_download_rows_xlsx(
        'rekapitulasi-kunjungan',
        'REKAP KUNJUNGAN',
        'REKAPITULASI KUNJUNGAN WNA',
        $month,
        $monthLabel,
        ['No', 'Tanggal Pengajuan', 'Jenis Pengajuan', 'Nama Pemohon', 'Perusahaan/Akomodasi', 'Tujuan Kunjungan', 'Tujuan Lainnya', 'Tanggal Mulai', 'Tanggal Selesai'],
        $rows
    );
}
if ($export === 'epo-xlsx') {
    recap_download_epo_xlsx($month, $monthLabel, $epoExportRows);
}
if ($export === 'xlsx') {
    recap_download_db_template_xlsx(
        $month,
        $monthLabel,
        $rosterRows,
        $monthNames[(int) $monthStart->format('n')],
        $monthlyApplicationRows,
        $summaryRows,
        $expiringRows,
        $unmatchedRows,
        $totals,
        $activeTotal,
        $expiringTotal
    );
}

$adminName = (string) (db()->query("SELECT name FROM users WHERE role = 'super_admin' ORDER BY created_at ASC LIMIT 1")->fetchColumn() ?: 'Super Admin');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Bulanan | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="../assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin.css">
    <link rel="stylesheet" href="../assets/modern.css">
    <link rel="stylesheet" href="../assets/ui-refresh.css">
    <link rel="stylesheet" href="../assets/rekapitulasi.css">
</head>
<body class="admin-shell">
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-symbol">B</span><span><strong>BAKESBANGPOL</strong><small>Ruang Kendali</small></span></a>
    <nav class="admin-nav" aria-label="Navigasi admin">
        <a href="dokumen.php">Dokumen</a>
        <a href="rekapitulasi.php" aria-current="page">Rekapitulasi</a>
    </nav>
    <div class="topbar-user"><span class="avatar admin-avatar">SA</span><span><?= e($adminName) ?></span><a href="index.php?logout=1" class="logout-link">Keluar</a></div>
</header>
<main class="report-wrap">
    <div class="report-heading">
        <div>
            <p class="eyebrow">Analisis layanan TKA</p>
            <h1>Rekapitulasi bulanan</h1>
            <p class="muted">Laporan pengajuan, TKA tercatat belum EPO, dan batas masa menetap.</p>
        </div>
        <a class="report-back-link" href="dokumen.php">← Kembali ke dokumen</a>
    </div>

    <?php if ($monthError !== null): ?><div class="alert error"><?= e($monthError) ?></div><?php endif; ?>

    <section class="report-toolbar">
        <form method="get" class="report-month-form">
            <label for="report-month">Bulan laporan</label>
            <select id="report-month" name="month_number">
                <?php foreach ($monthNames as $monthNumber => $monthName): ?>
                    <option value="<?= e((string) $monthNumber) ?>" <?= $monthNumber === (int) $monthStart->format('n') ? 'selected' : '' ?>><?= e($monthName) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="report-year">Tahun</label>
            <select id="report-year" name="year">
                <?php foreach (array_reverse($reportYears) as $reportYear): ?>
                    <option value="<?= e((string) $reportYear) ?>" <?= $reportYear === (int) $monthStart->format('Y') ? 'selected' : '' ?>><?= e((string) $reportYear) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button button-primary">Tampilkan</button>
        </form>
        <div class="report-downloads" aria-label="Unduh laporan">
            <a class="button report-export-button" href="?month_number=<?= urlencode((string) $monthStart->format('n')) ?>&year=<?= urlencode((string) $monthStart->format('Y')) ?>&export=xlsx">Excel DB TKA</a>
            <a class="button report-export-button" href="?month_number=<?= urlencode((string) $monthStart->format('n')) ?>&year=<?= urlencode((string) $monthStart->format('Y')) ?>&export=epo-xlsx">Excel EPO</a>
            <a class="button report-export-button" href="?month_number=<?= urlencode((string) $monthStart->format('n')) ?>&year=<?= urlencode((string) $monthStart->format('Y')) ?>&export=kerjasama-xlsx">Excel Kerjasama</a>
            <a class="button report-export-button" href="?month_number=<?= urlencode((string) $monthStart->format('n')) ?>&year=<?= urlencode((string) $monthStart->format('Y')) ?>&export=kunjungan-xlsx">Excel Kunjungan</a>
        </div>
    </section>

    <p class="report-period">Periode aktivitas: <strong><?= e($monthLabel) ?></strong>. Rekap DB TKA hanya memuat Pencatatan Baru dan Perpanjangan. EPO disajikan dan diunduh pada laporan tersendiri.</p>
    <?php if ($unmatchedTkaEvents): ?>
        <div class="report-match-warning">
            <strong><?= count($unmatchedTkaEvents) ?> pengajuan belum dapat dicocokkan.</strong>
            <span>Pengajuan ini tidak mengubah jumlah TKA menetap. Periksa kecocokan nomor paspor dan nama perusahaan.</span>
            <ul>
                <?php foreach ($unmatchedCounts as $type => $count): ?>
                    <?php if ($count > 0): ?><li><?= e($type) ?>: <?= $count ?></li><?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="report-stat-grid" aria-label="Ringkasan bulanan">
        <article class="report-stat"><span>Pencatatan Baru</span><strong><?= $totals['Pencatatan Baru'] ?></strong><small>Laporan pada bulan terpilih</small></article>
        <article class="report-stat"><span>Perpanjangan</span><strong><?= $totals['Perpanjangan'] ?></strong><small>Tidak dihitung sebagai TKA baru</small></article>
        <article class="report-stat"><span>EPO (rekap terpisah)</span><strong><?= $totals['EPO'] ?></strong><small>Laporan keluar pada bulan terpilih</small></article>
        <article class="report-stat"><span>TKA tercatat belum EPO</span><strong><?= $activeTotal ?></strong><small>Akumulasi sampai akhir bulan</small></article>
        <article class="report-stat report-stat-alert"><span>Hampir habis</span><strong><?= $expiringTotal ?></strong><small>Dari hari ini hingga 30 hari ke depan</small></article>
    </section>

    <section class="report-card">
        <div class="report-section-heading">
            <div><p class="eyebrow">Rekapitulasi layanan</p><h2>Jumlah pengajuan</h2></div>
            <p class="muted">Berdasarkan seluruh input dokumen pada tahun <?= e($monthStart->format('Y')) ?>.</p>
        </div>
        <div class="report-table-wrap">
            <table class="report-table monthly-service-table">
                <thead><tr><th>No</th><th>Jenis Pelayanan</th><th><?= e($previousPeriodLabel) ?></th><th><?= e($selectedPeriodLabel) ?></th><th>Jumlah</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php foreach ($monthlyServiceTypes as $index => $serviceType): ?>
                    <?php $serviceCount = $monthlyServiceCounts[$serviceType]; ?>
                    <tr>
                        <td><?= $index + 1 ?>.</td>
                        <td class="report-company"><?= e($serviceType) ?></td>
                        <td><?= $serviceCount['previous'] ?></td>
                        <td><?= $serviceCount['selected'] ?></td>
                        <td><?= $serviceCount['previous'] + $serviceCount['selected'] ?></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="monthly-service-total">
                        <td></td>
                        <td class="report-company">TOTAL</td>
                        <td><?= $previousServiceTotal ?></td>
                        <td><?= $selectedServiceTotal ?></td>
                        <td><?= $previousServiceTotal + $selectedServiceTotal ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="report-card report-chart-card">
        <div class="report-section-heading">
            <div><p class="eyebrow">Tren aktivitas</p><h2>Pengajuan 12 bulan terakhir</h2></div>
            <p class="muted">Jumlah Pencatatan Baru, Perpanjangan, dan EPO per bulan hingga <?= e($monthLabel) ?>.</p>
        </div>
        <div class="report-chart-wrap">
            <canvas id="monthlyActivityChart" role="img" aria-label="Grafik jumlah Pencatatan Baru, Perpanjangan, dan EPO dalam 12 bulan terakhir"></canvas>
        </div>
        <p class="report-chart-note">Pilih periode di atas untuk memperbarui rentang grafik.</p>
    </section>

    <section class="report-card">
        <div class="report-section-heading">
            <div><p class="eyebrow">Peringkat bulan ini</p><h2>Top 10 perusahaan</h2></div>
            <p class="muted">Diurutkan berdasarkan laporan Pencatatan Baru bulan ini.</p>
        </div>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead><tr><th>#</th><th>Perusahaan</th><th>Pencatatan Baru</th><th>Perpanjangan</th><th>TKA belum EPO</th><th>Hampir habis</th></tr></thead>
                <tbody>
                <?php foreach ($companyRows as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td class="report-company"><?= e($row['company']) ?></td>
                        <td><?= $row['new'] ?></td>
                        <td><?= $row['extensions'] ?></td>
                        <td><?= $row['active'] ?></td>
                        <td><?= $row['expiring'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$companyRows): ?><tr><td colspan="6" class="report-empty">Belum ada laporan Pencatatan Baru pada periode ini.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="report-card">
        <div class="report-section-heading">
            <div><p class="eyebrow">Laporan terpisah</p><h2>Rekapitulasi EPO</h2></div>
            <p class="muted">EPO tidak dimasukkan ke file DB_TKA.</p>
        </div>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead><tr><th>Tanggal</th><th>Perusahaan</th><th>Nama TKA</th><th>Nomor Paspor</th><th>Warga Negara</th><th>Jabatan</th><th>Termination Date</th><th>Must Leave Indonesia</th></tr></thead>
                <tbody>
                <?php foreach ($epoRows as $row): ?>
                    <tr>
                        <td><?= e(format_date($row[0])) ?></td>
                        <td><?= e($row[1]) ?></td>
                        <td class="report-company"><?= e($row[2]) ?></td>
                        <td><?= e($row[3]) ?></td>
                        <td><?= e($row[4]) ?></td>
                        <td><?= e($row[5]) ?></td>
                        <td><?= e($row[6]) ?></td>
                        <td><?= e($row[7]) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$epoRows): ?><tr><td colspan="8" class="report-empty">Belum ada pengajuan EPO pada periode ini.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="report-card">
        <div class="report-section-heading">
            <div><p class="eyebrow">Tindak lanjut</p><h2>Masa menetap mendekati habis</h2></div>
            <p class="muted">Daftar TKA dengan tanggal menetap dari hari ini sampai 30 hari ke depan.</p>
        </div>
        <div class="report-table-wrap">
            <table class="report-table">
                <thead><tr><th>Perusahaan</th><th>Nama TKA</th><th>Menetap sampai</th><th>Catatan terakhir</th></tr></thead>
                <tbody>
                <?php foreach ($upcomingStayExpirations as $person): ?>
                    <tr><td><?= e($person['company']) ?></td><td class="report-company"><?= e($person['name']) ?></td><td><?= e($person['expiration']) ?></td><td><?= e($person['type']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$upcomingStayExpirations): ?><tr><td colspan="4" class="report-empty">Tidak ada TKA yang mendekati batas menetap dalam 30 hari ke depan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($unmatchedTkaEvents): ?>
        <section class="report-card">
            <div class="report-section-heading">
                <div><p class="eyebrow">Perlu pemeriksaan data</p><h2>Pengajuan belum cocok</h2></div>
                <p class="muted">Tidak mengubah jumlah TKA sampai data paspor dan perusahaan cocok.</p>
            </div>
            <div class="report-table-wrap">
                <table class="report-table">
                    <thead><tr><th>Perusahaan</th><th>Nama TKA</th><th>Jenis pengajuan</th><th>Tanggal laporan</th><th>Alasan</th></tr></thead>
                    <tbody>
                    <?php foreach ($unmatchedTkaEvents as $event): ?>
                        <tr><td><?= e($event['company']) ?></td><td class="report-company"><?= e($event['name']) ?></td><td><?= e($event['type']) ?></td><td><?= e(format_date($event['date'])) ?></td><td><?= e($event['reason']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const monthlyActivityCanvas = document.getElementById('monthlyActivityChart');
if (monthlyActivityCanvas && typeof Chart !== 'undefined') {
    new Chart(monthlyActivityCanvas, {
        type: 'bar',
        data: {
            labels: <?= json_encode($monthlyActivityChart['labels'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            datasets: [
                {
                    label: 'Pencatatan Baru',
                    data: <?= json_encode($monthlyActivityChart['new'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                    backgroundColor: 'rgba(37, 99, 235, .82)',
                    hoverBackgroundColor: '#1d4ed8',
                    borderRadius: 6,
                    maxBarThickness: 26
                },
                {
                    label: 'Perpanjangan',
                    data: <?= json_encode($monthlyActivityChart['extensions'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                    backgroundColor: 'rgba(13, 148, 136, .82)',
                    hoverBackgroundColor: '#0f766e',
                    borderRadius: 6,
                    maxBarThickness: 26
                },
                {
                    label: 'EPO',
                    data: <?= json_encode($monthlyActivityChart['epo'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                    backgroundColor: 'rgba(245, 158, 11, .84)',
                    hoverBackgroundColor: '#d97706',
                    borderRadius: 6,
                    maxBarThickness: 26
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'rectRounded',
                        padding: 22,
                        color: '#526a7c',
                        font: { size: 13 }
                    }
                },
                tooltip: {
                    backgroundColor: '#173c55',
                    padding: 12,
                    titleFont: { size: 13, weight: '600' },
                    bodyFont: { size: 12 },
                    callbacks: {
                        label: function (context) {
                            return context.dataset.label + ': ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#718392', maxRotation: 0, autoSkip: true, maxTicksLimit: 12 }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: '#718392',
                        padding: 10
                    },
                    grid: { color: 'rgba(148, 163, 184, .18)' },
                    border: { display: false }
                }
            }
        }
    });
}
</script>
</body>
</html>
