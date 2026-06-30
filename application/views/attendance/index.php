<?php
$ci  = get_instance();
$suc = $ci->session->flashdata('success');
$err = $ci->session->flashdata('error');

$hasOpenSession  = false;
$totalTodayHours = 0;
foreach ($todaySessions as $s) {
    if (!$s['clock_out']) $hasOpenSession = true;
    $totalTodayHours += (float)$s['work_hours'];
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Absensi & Waktu Kerja</h4>
        <p class="text-muted small mb-0">Kelola absensi dan catatan jam kerja</p>
    </div>
</div>

<?php if ($suc): ?>
<div class="alert alert-success alert-dismissible fade show rounded-3">
    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($suc) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($err): ?>
<div class="alert alert-danger alert-dismissible fade show rounded-3">
    <i class="bi bi-exclamation-circle-fill me-2"></i><?= htmlspecialchars($err) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Clock In / Out Card -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h5 class="fw-bold mb-0">Status Absensi Hari Ini</h5>
                    <?php if ($hasOpenSession): ?>
                    <span class="badge bg-success-subtle text-success px-2 py-1" style="font-size:.7rem">
                        <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Sedang Aktif
                    </span>
                    <?php elseif (!empty($todaySessions)): ?>
                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1" style="font-size:.7rem">Selesai</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted small mb-3" id="attDateText">--</p>

                <?php if (!empty($todaySessions)): ?>
                <div class="table-responsive mb-0">
                    <table class="table table-sm align-middle mb-0" style="font-size:.855rem">
                        <thead class="table-light">
                            <tr>
                                <th class="fw-semibold" style="width:2rem">#</th>
                                <th class="fw-semibold">Clock In</th>
                                <th class="fw-semibold">Clock Out</th>
                                <th class="fw-semibold">Durasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todaySessions as $i => $s): ?>
                            <tr>
                                <td class="text-muted"><?= $i + 1 ?></td>
                                <td><span class="text-success fw-semibold"><?= date('H:i', strtotime($s['clock_in'])) ?></span></td>
                                <td>
                                    <?php if ($s['clock_out']): ?>
                                        <span class="text-danger fw-semibold"><?= date('H:i', strtotime($s['clock_out'])) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Sedang berjalan...</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($s['clock_out']): ?>
                                        <?= number_format($s['work_hours'], 2) ?> jam
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-semibold">
                                <td colspan="3" class="text-muted border-top">Total Hari Ini</td>
                                <td class="text-primary border-top"><?= number_format($totalTodayHours, 2) ?> jam</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-warning rounded-3 mb-0 py-2">
                    <i class="bi bi-exclamation-triangle me-2"></i>Belum ada absensi hari ini.
                </div>
                <?php endif; ?>
            </div>

            <div class="col-md-5 d-flex flex-column gap-2 justify-content-center align-items-md-end">
                <?php if (!$hasOpenSession): ?>
                <a href="<?= site_url('attendance/clock_in') ?>" class="btn btn-success rounded-3 px-4">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Clock In
                </a>
                <?php if (!empty($todaySessions)): ?>
                <small class="text-muted text-md-end"><i class="bi bi-info-circle me-1"></i>Sesi <?= count($todaySessions) + 1 ?> — tambah sesi baru?</small>
                <?php endif; ?>
                <?php else: ?>
                <a href="<?= site_url('attendance/clock_out') ?>" class="btn btn-danger rounded-3 px-4">
                    <i class="bi bi-box-arrow-right me-2"></i>Clock Out
                </a>
                <small class="text-muted text-md-end"><i class="bi bi-clock me-1"></i>Sesi <?= count($todaySessions) ?> sedang berjalan</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<!-- Ringkasan Bulan Ini -->
<?php if (!empty($summary)): ?>
<div class="row g-3 mb-4">
    <?php
    $statMap = ['hadir' => ['Hadir', 'success'], 'izin' => ['Izin', 'warning'], 'sakit' => ['Sakit', 'info'], 'alpha' => ['Alpha', 'danger']];
    $totalJam = 0;
    foreach ($summary as $s) $totalJam += $s['jam_kerja'];
    ?>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-3">
                <div class="fs-2 fw-bold text-primary"><?= number_format($totalJam, 1) ?></div>
                <div class="text-muted small">Total Jam Kerja</div>
            </div>
        </div>
    </div>
    <?php foreach ($summary as $s):
        $info = $statMap[$s['status']] ?? [$s['status'], 'secondary'];
    ?>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-3">
                <div class="fs-2 fw-bold text-<?= $info[1] ?>"><?= $s['total'] ?></div>
                <div class="text-muted small"><?= $info[0] ?> Bulan Ini</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Filter & History -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 pt-4 pb-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="fw-bold mb-0">
                Riwayat Absensi
                <?php if (!in_array($user['role'], ['admin','pimpinan'])): ?>
                    (Anda)
                <?php elseif ($name_search): ?>
                    <span class="text-muted fw-normal">— "<?= htmlspecialchars($name_search) ?>"</span>
                <?php else: ?>
                    (Semua Staf)
                <?php endif; ?>
            </h6>
            <form class="d-flex gap-2 align-items-center flex-wrap" method="GET">
                <?php if (in_array($user['role'], ['admin','pimpinan'])): ?>
                <div class="input-group input-group-sm" style="width:180px">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted" style="font-size:.8rem"></i></span>
                    <input type="text" name="name_search"
                           class="form-control form-control-sm border-start-0 ps-0"
                           placeholder="Cari nama staf..."
                           value="<?= htmlspecialchars($name_search) ?>"
                           autocomplete="off">
                </div>
                <?php endif; ?>
                <input type="date" name="start_date" class="form-control form-control-sm w-auto" value="<?= htmlspecialchars($start_date) ?>">
                <input type="date" name="end_date"   class="form-control form-control-sm w-auto" value="<?= htmlspecialchars($end_date) ?>">
                <button class="btn btn-sm btn-primary rounded-3"><i class="bi bi-search me-1"></i>Filter</button>
                <?php if ($name_search || $start_date !== date('Y-m-01') || $end_date !== date('Y-m-d')): ?>
                <a href="<?= site_url('attendance') ?>" class="btn btn-sm btn-outline-secondary rounded-3"><i class="bi bi-x me-1"></i>Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="card-body">
        <?php
        $_pg    = max(1, (int)($_GET['page'] ?? 1));
        $_pp    = 5;
        $_all   = array_values($history);
        $_tot   = count($_all);
        $_pages = max(1, (int)ceil($_tot / $_pp));
        $_pg    = min($_pg, $_pages);
        $_from  = ($_pg - 1) * $_pp;
        $_items = array_slice($_all, $_from, $_pp);
        ?>
        <?php if (empty($_all)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar-x fs-1"></i>
            <p class="mt-2">Tidak ada data absensi.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <?php if (in_array($user['role'], ['admin','pimpinan'])): ?><th>Nama</th><?php endif; ?>
                        <th>Clock In Pertama</th>
                        <th>Clock Out Terakhir</th>
                        <th>Total Jam</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_items as $row):
                        $statusBadge = ['hadir'=>'success','izin'=>'warning','sakit'=>'info','alpha'=>'danger'];
                        $badge       = $statusBadge[$row['status']] ?? 'secondary';
                        $rowSessions = $sessionsByAtt[$row['id']] ?? [];
                        $sessCount   = count($rowSessions);
                    ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                        <?php if (in_array($user['role'], ['admin','pimpinan'])): ?>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($row['name']) ?></div>
                            <small class="text-muted"><?= str_replace('_',' ', ucwords($row['jabatan'],'_')) ?></small>
                        </td>
                        <?php endif; ?>
                        <td><?= $row['clock_in'] ? '<span class="text-success fw-semibold">'.date('H:i', strtotime($row['clock_in'])).'</span>' : '<span class="text-muted">-</span>' ?></td>
                        <td><?= $row['clock_out'] ? '<span class="text-danger fw-semibold">'.date('H:i', strtotime($row['clock_out'])).'</span>' : '<span class="text-muted">-</span>' ?></td>
                        <td><?= $row['work_hours'] ? '<strong>'.$row['work_hours'].'</strong> jam' : '-' ?></td>
                        <td><span class="badge bg-<?= $badge ?>-subtle text-<?= $badge ?>"><?= ucfirst($row['status']) ?></span></td>
                        <td class="text-end">
                            <?php if ($sessCount > 0): ?>
                            <button class="btn btn-sm btn-outline-secondary rounded-3 py-0 px-2"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#sess-<?= $row['id'] ?>"
                                    aria-expanded="false"
                                    style="font-size:.75rem">
                                <i class="bi bi-layers me-1"></i><?= $sessCount ?> sesi
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if ($sessCount > 0): ?>
                    <tr class="collapse bg-light" id="sess-<?= $row['id'] ?>">
                        <td colspan="<?= in_array($user['role'], ['admin','pimpinan']) ? 7 : 6 ?>" class="py-2 px-4">
                            <table class="table table-sm mb-0" style="font-size:.82rem">
                                <thead>
                                    <tr class="text-muted">
                                        <th class="fw-semibold border-0">#</th>
                                        <th class="fw-semibold border-0">Clock In</th>
                                        <th class="fw-semibold border-0">Clock Out</th>
                                        <th class="fw-semibold border-0">Durasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rowSessions as $si => $s): ?>
                                    <tr>
                                        <td class="text-muted"><?= $si + 1 ?></td>
                                        <td><span class="text-success fw-semibold"><?= date('H:i', strtotime($s['clock_in'])) ?></span></td>
                                        <td>
                                            <?php if ($s['clock_out']): ?>
                                            <span class="text-danger fw-semibold"><?= date('H:i', strtotime($s['clock_out'])) ?></span>
                                            <?php else: ?>
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $s['clock_out'] ? number_format($s['work_hours'], 2).' jam' : '-' ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($_pages > 1): ?>
        <div class="d-flex justify-content-between align-items-center px-1 pt-3 border-top mt-3">
            <small class="text-muted">Menampilkan <?= $_from + 1 ?>–<?= min($_from + $_pp, $_tot) ?> dari <?= $_tot ?> data</small>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $_pg <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET, ['page' => $_pg - 1])) ?>"><i class="bi bi-chevron-left"></i></a>
                </li>
                <?php
                $showPages = $_pages <= 7 ? range(1, $_pages) : array_unique(array_filter([1, 2, $_pg - 1, $_pg, $_pg + 1, $_pages - 1, $_pages], function($p) use ($_pages) { return $p >= 1 && $p <= $_pages; }));
                sort($showPages); $prev = 0;
                foreach ($showPages as $p):
                    if ($prev && $p - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; $prev = $p; ?>
                <li class="page-item <?= $p === $_pg ? 'active' : '' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
                </li>
                <?php endforeach; ?>
                <li class="page-item <?= $_pg >= $_pages ? 'disabled' : '' ?>">
                    <a class="page-link rounded-3" href="?<?= http_build_query(array_merge($_GET, ['page' => $_pg + 1])) ?>"><i class="bi bi-chevron-right"></i></a>
                </li>
            </ul>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
