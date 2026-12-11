<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';
$admin = current_user();
if (!$admin || ($admin['role'] ?? '') !== 'super_admin') {
    header('Location: index.php');
    exit;
}

$documentId = trim($_GET['id'] ?? '');
$requestedType = $_GET['type'] ?? 'Pencatatan Baru';
if (!in_array($requestedType, ['Pencatatan Baru', 'Perpanjangan', 'Pencatatan Lainnya', 'Pencatatan Kunjungan WNA', 'EPO', 'Program Partners/Kerjasama'], true)) {
    http_response_code(404);
    exit('Jenis formulir tidak ditemukan.');
}
$query = db()->prepare('SELECT id, type, name, user_name, created_at FROM documents WHERE id = ? AND type = ?');
$query->execute([$documentId, $requestedType]);
$document = $query->fetch();
$fields = $document ? tka_application_for_document($documentId) : null;
if (!$document || !$fields) {
    http_response_code(404);
    exit('Data formulir pencatatan tidak ditemukan.');
}
$applicationType = isset($document['type']) && is_string($document['type']) ? $document['type'] : 'Pencatatan Baru';
$expiredRecord = $fields['_surat_pencatatan_lama'] ?? null;
$multiplePeople = [];
if ($applicationType === 'Program Partners/Kerjasama' && is_array($fields['_daftar_tka'] ?? null)) {
    $multiplePeople = array_values(array_filter($fields['_daftar_tka'], 'is_array'));
    unset($fields['_daftar_tka']);
    if (count($multiplePeople) > 1) {
        foreach (['nama_tka', 'jenis_kelamin', 'warga_negara', 'no_passport', 'tempat_penugasan', 'tempat_tinggal', 'tanggal_kedatangan', 'tanggal_keluar'] as $personField) {
            unset($fields[$personField]);
        }
    }
}
unset($fields['_surat_pencatatan_lama']);
if (in_array($applicationType, ['Pencatatan Lainnya', 'Pencatatan Kunjungan WNA'], true) && ($fields['tujuan_kunjungan'] ?? '') !== 'Lainnya') {
    unset($fields['tujuan_kunjungan_lainnya']);
}

$labels = $applicationType === 'Program Partners/Kerjasama' ? [
    'jumlah_tka' => 'Jumlah TKA/WNA',
    'nama_tka' => 'Nama TKA/WNA',
    'jenis_kelamin' => 'Jenis Kelamin',
    'warga_negara' => 'Warga Negara',
    'no_passport' => 'Nomor Passpor',
    'tempat_penugasan' => 'Tempat Penugasan di Indonesia',
    'tempat_tinggal' => 'Alamat Tempat Tinggal di Indonesia',
    'tanggal_kedatangan' => 'Tanggal Kedatangan di Indonesia',
    'tanggal_keluar' => 'Tanggal Keluar dari Indonesia',
] : ($applicationType === 'EPO' ? [
    'nama_tka' => 'Nama TKA',
    'warga_negara' => 'Warga Negara',
    'no_passport' => 'Nomor Passpor',
    'jabatan' => 'Jabatan',
    'nomor_epo_imigrasi' => 'Nomor EPO Imigrasi',
    'termination_date' => 'Termination Date',
    'must_leave_indonesia' => 'Must Leave Indonesia',
    'nomor_surat_pencatatan' => 'Nomor Surat Pencatatan Badan Kesatuan Bangsa dan Politik Kabupaten Bogor',
] : (in_array($applicationType, ['Pencatatan Lainnya', 'Pencatatan Kunjungan WNA'], true) ? [
    'tujuan_kunjungan' => 'Tujuan kunjungan ke Kabupaten Bogor',
    'tujuan_kunjungan_lainnya' => 'Tujuan kunjungan lainnya',
    'tanggal_mulai' => 'Tanggal mulai menginap',
    'tanggal_selesai' => 'Tanggal selesai menginap',
] : [
    'nama_tka' => 'Nama TKA',
    'jenis_kelamin' => 'Jenis kelamin',
    'tempat_lahir' => 'Tempat lahir',
    'tanggal_lahir' => 'Tanggal lahir',
    'warga_negara' => 'Warga negara',
    'jabatan_pekerjaan' => 'Jabatan dalam pekerjaan',
    'no_passport' => 'Nomor paspor',
    'no_visa_kitas_kitap' => 'Nomor VISA / KITAS / KITAP',
    'masa_berlaku_passport' => 'Masa berlaku paspor',
    'no_ikta_imta_rptka' => 'Nomor IKTA / IMTA / RPTKA',
    'menetap_sampai' => 'Menetap sampai dengan',
    'maksud_kedatangan' => 'Maksud kedatangan',
    'alamat_rumah_kantor' => 'Alamat rumah / kantor di Indonesia',
    'sponsor' => 'Sponsor',
    'alamat_pt' => 'Alamat perusahaan',
]));
$applicationLetterLabels = [
    'nomor_surat_perusahaan' => 'Nomor Surat Perusahaan',
    'tanggal_surat' => 'Tanggal Surat',
    'perihal_surat' => 'Perihal Surat',
];
$renderedFieldLabels = $labels;
foreach ($fields as $key => $value) {
    if (!isset($renderedFieldLabels[$key]) && !str_starts_with((string) $key, '_')) {
        $renderedFieldLabels[$key] = preg_replace('/[_-]+/', ' ', ucfirst((string) $key));
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Formulir <?= e($applicationType) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin.css">
    <link rel="stylesheet" href="../assets/modern.css">
    <style>
        .application-detail-wrap{max-width:980px;margin:auto;padding:38px 24px 65px}.application-detail-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:9px;box-shadow:0 12px 28px rgba(25,69,112,.07)}.application-detail-head{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin-bottom:24px}.application-detail-head h1{font-size:34px;color:#0b376d}.application-detail-head a{color:#1559a6;font-size:12px;font-weight:800}.application-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 25px}.application-detail-grid div{padding:14px 0;border-bottom:1px solid #e4ebf2}.application-detail-grid dt{font:10px 'DM Mono',monospace;text-transform:uppercase;color:#758493;margin-bottom:6px}.application-detail-grid dd{margin:0;color:#15304d;font-weight:700;line-height:1.6;overflow-wrap:anywhere}.application-document-link{display:inline-flex;margin-top:25px;padding:12px 16px;background:#1559a6;color:#fff;border-radius:5px;font-size:12px;font-weight:800}@media(max-width:620px){.application-detail-wrap{padding:25px 15px}.application-detail-card{padding:20px}.application-detail-head{display:block}.application-detail-head a{display:inline-block;margin-top:10px}.application-detail-grid{grid-template-columns:1fr}}
    </style>
    <link rel="stylesheet" href="../assets/ui-refresh.css">
</head>
<body class="admin-shell">
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-symbol">B</span><span><strong>BAKESBANGPOL</strong><small>Ruang Kendali</small></span></a>
    <nav class="admin-nav" aria-label="Navigasi admin">
        <a href="dokumen.php" aria-current="page">Dokumen</a>
        <a href="rekapitulasi.php">Rekapitulasi</a>
    </nav>
    <div class="topbar-user"><span class="avatar admin-avatar">SA</span><span>Super Admin</span><a href="index.php?logout=1" class="logout-link">Keluar</a></div>
</header>
<main class="application-detail-wrap">
    <section class="application-detail-card">
        <div class="application-detail-head"><div><p class="eyebrow">Data pengajuan · <?= e($document['user_name']) ?></p><h1><?= e($applicationType) ?></h1><p class="muted">Dikirim <?= e(format_date($document['created_at'])) ?> · <?= e($document['name']) ?></p></div><a href="dokumen.php">← Kembali ke dokumen</a></div>
        <?php if (in_array($applicationType, ['Pencatatan Baru', 'Perpanjangan'], true)): ?>
            <h2>Data Surat Permohonan Resmi</h2>
            <dl class="application-detail-grid">
                <?php foreach ($applicationLetterLabels as $key => $label): ?>
                    <div><dt><?= e($label) ?></dt><dd><?= nl2br(e($fields[$key] ?? '—')) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <?php if (count($multiplePeople) > 1): ?>
            <h2>Data TKA/WNA</h2>
            <?php foreach ($multiplePeople as $index => $person): ?>
                <h3>Orang <?= $index + 1 ?></h3>
                <dl class="application-detail-grid">
                    <?php foreach ([
                        'nama_tka' => 'Nama TKA/WNA',
                        'jenis_kelamin' => 'Jenis Kelamin',
                        'warga_negara' => 'Warga Negara',
                        'no_passport' => 'Nomor Passpor',
                        'tempat_penugasan' => 'Tempat Penugasan di Indonesia',
                        'tempat_tinggal' => 'Alamat Tempat Tinggal di Indonesia',
                        'tanggal_kedatangan' => 'Tanggal Kedatangan di Indonesia',
                        'tanggal_keluar' => 'Tanggal Keluar dari Indonesia',
                    ] as $key => $label): ?>
                        <div><dt><?= e($label) ?></dt><dd><?= nl2br(e($person[$key] ?? '')) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            <?php endforeach; ?>
        <?php endif; ?>
        <dl class="application-detail-grid">
            <?php foreach ($renderedFieldLabels as $key => $label): ?>
                <div><dt><?= e($label) ?></dt><dd><?= nl2br(e((string) ($fields[$key] ?? ''))) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <a class="application-document-link" href="../document.php?id=<?= urlencode($document['id']) ?>" target="_blank" rel="noopener"><?= in_array($applicationType, ['Pencatatan Lainnya', 'Pencatatan Kunjungan WNA'], true) ? 'Lihat dokumen pendukung PDF' : 'Lihat surat permohonan PDF' ?> →</a>
        <?php if (in_array($applicationType, ['EPO', 'Pencatatan Kunjungan WNA', 'Program Partners/Kerjasama'], true)): ?>
            <a class="application-document-link" href="cetak-tanda-terima.php?id=<?= urlencode($document['id']) ?>&type=<?= urlencode($applicationType) ?>" target="_blank" rel="noopener">Cetak Tanda Terima →</a>
        <?php endif; ?>
        <?php if (is_array($fields['_foto_tka'] ?? null) && !empty($fields['_foto_tka']['stored_name'])): ?>
            <a class="application-document-link" href="../document.php?id=<?= urlencode($document['id']) ?>&photo=1" target="_blank" rel="noopener">Lihat Foto TKA →</a>
            <a class="application-document-link" href="../document.php?id=<?= urlencode($document['id']) ?>&photo=1&download=1">Download Foto TKA →</a>
        <?php endif; ?>
        <?php if (in_array($applicationType, ['Pencatatan Baru', 'Perpanjangan'], true)): ?>
            <a class="application-document-link" href="cetak-pengajuan.php?id=<?= urlencode($document['id']) ?>&format=pdf" target="_blank" rel="noopener">Cetak PDF TKA →</a>
        <?php endif; ?>
        <?php if (is_array($expiredRecord) && !empty($expiredRecord['stored_name'])): ?>
            <a class="application-document-link" href="lampiran-perpanjangan.php?id=<?= urlencode($documentId) ?>">Unduh <?= e($expiredRecord['original_name'] ?? 'surat pencatatan lama') ?> →</a>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
