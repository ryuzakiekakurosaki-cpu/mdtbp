<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">
            <i class="bi bi-table me-2 text-primary"></i>Rekapitulasi Absensi
            <?php if (!$isAdmin): ?>
            <span class="badge bg-primary-subtle text-primary ms-2 fs-6">Milik Saya</span>
            <?php endif; ?>
        </h4>
        <p class="text-muted small mb-0">
            <?= $isAdmin ? 'Seluruh catatan absensi staf' : 'Catatan absensi Anda' ?>
            <?php if ($isAdmin && $name_search): ?>
            — <strong>"<?= htmlspecialchars($name_search) ?>"</strong>
            <?php endif; ?>
        </p>
    </div>
    <?php if ($isAdmin): ?>
    <a href="<?= site_url('attendance/recap') ?>" class="btn btn-outline-secondary rounded-3">
        <i class="bi bi-calendar3-week me-1"></i>Rekap Mingguan
    </a>
    <?php endif; ?>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3">
        <form class="row g-2 align-items-end" method="GET">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>">
            </div>
            <?php if ($isAdmin): ?>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Nama Staf</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="name_search" class="form-control border-start-0"
                           placeholder="Nama staf…" value="<?= htmlspecialchars($name_search) ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill rounded-3"><i class="bi bi-search me-1"></i>Tampilkan</button>
                <?php if ($name_search): ?>
                <a href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-outline-secondary rounded-3">Reset</a>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="col-md-6">
                <button class="btn btn-primary rounded-3"><i class="bi bi-search me-1"></i>Tampilkan</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php
// ── Bangun flat rows ───────────────────────────────────────────
// Setiap attendance_session menjadi baris mandiri.
// Attendance tanpa sesi tetap ditampilkan 1 baris (data langsung dari tabel attendance).
$flatRows = [];
foreach ($records as $rec) {
    $sessions = $sessionsByAtt[$rec['id']] ?? [];
    if (!empty($sessions)) {
        foreach ($sessions as $si => $sess) {
            $flatRows[] = [
                'type'          => 'session',
                'rec'           => $rec,
                'sess'          => $sess,
                'is_first_sess' => ($si === 0),
                'sess_total'    => count($sessions),
            ];
        }
    } else {
        $flatRows[] = ['type' => 'record', 'rec' => $rec];
    }
}

$statusLabel = [
    'hadir' => ['bg-success-subtle text-success', 'Hadir'],
    'izin'  => ['bg-warning-subtle text-warning',  'Izin'],
    'sakit' => ['bg-info-subtle text-info',         'Sakit'],
    'alpha' => ['bg-danger-subtle text-danger',     'Alpha'],
];

// Pagination atas flat rows
$_pg    = max(1, (int)($_GET['page'] ?? 1));
$_pp    = 15;
$_tot   = count($flatRows);
$_pages = max(1, (int)ceil($_tot / $_pp));
$_pg    = min($_pg, $_pages);
$_from  = ($_pg - 1) * $_pp;
$_items = array_slice($flatRows, $_from, $_pp);
?>

<?php if (empty($flatRows)): ?>
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body text-center py-5 text-muted">
        <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
        <p class="mb-0">Tidak ada data absensi untuk periode ini.</p>
    </div>
</div>
<?php else: ?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Tanggal</th>
                        <?php if ($isAdmin): ?><th>Staf</th><?php endif; ?>
                        <th class="text-center">Status</th>
                        <th class="text-center">Clock In</th>
                        <th class="text-center">Clock Out</th>
                        <th class="text-center">Durasi</th>
                        <?php if ($isAdmin): ?><th class="text-center pe-4">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php
                $prevRecId   = null;
                $rowNum      = $_from;
                foreach ($_items as $item):
                    $rec       = $item['rec'];
                    $isSess    = ($item['type'] === 'session');
                    $sess      = $isSess ? $item['sess'] : null;
                    $isNewRec  = ($rec['id'] !== $prevRecId);
                    $prevRecId = $rec['id'];
                    $rowNum++;

                    // Clock in/out & durasi dari sesi atau dari record langsung
                    if ($isSess) {
                        $ci       = date('H:i', strtotime($sess['clock_in']));
                        $co       = $sess['clock_out'] ? date('H:i', strtotime($sess['clock_out'])) : null;
                        $duration = $sess['work_hours'];
                    } else {
                        $ci       = $rec['clock_in']  ? date('H:i', strtotime($rec['clock_in']))  : null;
                        $co       = $rec['clock_out'] ? date('H:i', strtotime($rec['clock_out'])) : null;
                        $duration = $rec['work_hours'];
                    }

                    $sl       = $statusLabel[$rec['status']] ?? ['bg-secondary text-white', $rec['status']];

                    // Garis pemisah antar rekap hari yang berbeda
                    $trStyle  = $isNewRec && $rowNum > $_from + 1 ? 'border-top:2px solid #e9ecef' : '';
                    // Baris sesi (bukan baris pertama) diberi latar sedikit berbeda
                    $trBg     = ($isSess && !$item['is_first_sess']) ? 'background:rgba(99,102,241,.04)' : '';
                    $rowStyle = trim($trStyle . ($trStyle && $trBg ? ';' : '') . $trBg);
                ?>
                <tr style="<?= $rowStyle ?>">
                    <td class="ps-4 text-muted small"><?= $rowNum ?></td>
                    <td>
                        <?php if (!$isSess || $item['is_first_sess']): ?>
                        <div class="fw-semibold"><?= date('d M Y', strtotime($rec['date'])) ?></div>
                        <small class="text-muted"><?= date('l', strtotime($rec['date'])) ?></small>
                        <?php else: ?>
                        <span class="text-muted small ps-2">└ <?= date('d M Y', strtotime($rec['date'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($isAdmin): ?>
                    <td>
                        <?php if (!$isSess || $item['is_first_sess']): ?>
                        <div class="fw-semibold"><?= htmlspecialchars($rec['name']) ?></div>
                        <small class="text-muted"><?= str_replace('_',' ', ucwords($rec['jabatan'],'_')) ?></small>
                        <?php else: ?>
                        <span class="text-muted small">— sesi <?= array_search($sess, $sessionsByAtt[$rec['id']]) + 1 ?></span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <td class="text-center">
                        <?php if (!$isSess || $item['is_first_sess']): ?>
                        <span class="badge <?= $sl[0] ?> rounded-pill px-2"><?= $sl[1] ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center fw-semibold">
                        <?= $ci ? $ci : '<span class="text-muted">-</span>' ?>
                    </td>
                    <td class="text-center">
                        <?php if (!$co): ?>
                        <?= $isSess ? '<span class="badge bg-warning-subtle text-warning rounded-pill px-2">Aktif</span>' : '<span class="text-muted">-</span>' ?>
                        <?php else: ?>
                        <?= $co ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-center <?= $duration > 0 ? 'text-success fw-semibold' : 'text-muted' ?>">
                        <?= $duration > 0 ? number_format($duration, 2) . ' jam' : '-' ?>
                    </td>
                    <?php if ($isAdmin): ?>
                    <td class="text-center pe-4">
                        <div class="d-flex gap-1 justify-content-center flex-wrap">
                            <?php if ($isSess): ?>
                            <!-- Edit waktu sesi -->
                            <button class="btn btn-sm btn-outline-primary rounded-3"
                                    title="Edit waktu sesi"
                                    data-bs-toggle="modal" data-bs-target="#modalEditSession"
                                    data-clockin="<?= date('H:i', strtotime($sess['clock_in'])) ?>"
                                    data-clockout="<?= $sess['clock_out'] ? date('H:i', strtotime($sess['clock_out'])) : '' ?>"
                                    data-url="<?= site_url('attendance/edit_session/'.$sess['id']) ?>">
                                <i class="bi bi-clock-history"></i>
                            </button>
                            <!-- Hapus sesi -->
                            <button class="btn btn-sm btn-outline-danger rounded-3"
                                    title="Hapus sesi ini"
                                    data-bs-toggle="modal" data-bs-target="#modalDelete"
                                    data-type="session"
                                    data-url="<?= site_url('attendance/delete_session/'.$sess['id']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php if ($item['is_first_sess']): ?>
                            <!-- Edit info rekap (status/catatan) — hanya baris sesi pertama -->
                            <button class="btn btn-sm btn-outline-secondary rounded-3"
                                    title="Edit status &amp; catatan rekap hari ini"
                                    data-bs-toggle="modal" data-bs-target="#modalEditRecord"
                                    data-date="<?= $rec['date'] ?>"
                                    data-status="<?= $rec['status'] ?>"
                                    data-notes="<?= htmlspecialchars($rec['notes'] ?? '') ?>"
                                    data-clockin="" data-clockout=""
                                    data-has-sess="1"
                                    data-name="<?= htmlspecialchars($rec['name']) ?>"
                                    data-url="<?= site_url('attendance/edit_record/'.$rec['id']) ?>">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <!-- Hapus seluruh rekap hari ini -->
                            <button class="btn btn-sm btn-outline-danger rounded-3"
                                    title="Hapus semua rekap hari ini"
                                    data-bs-toggle="modal" data-bs-target="#modalDelete"
                                    data-type="record"
                                    data-name="<?= htmlspecialchars($rec['name']) ?>"
                                    data-date="<?= date('d M Y', strtotime($rec['date'])) ?>"
                                    data-url="<?= site_url('attendance/delete_record/'.$rec['id']) ?>">
                                <i class="bi bi-calendar-x"></i>
                            </button>
                            <?php endif; ?>
                            <?php else: ?>
                            <!-- Record tanpa sesi -->
                            <button class="btn btn-sm btn-outline-primary rounded-3"
                                    title="Edit absensi"
                                    data-bs-toggle="modal" data-bs-target="#modalEditRecord"
                                    data-date="<?= $rec['date'] ?>"
                                    data-status="<?= $rec['status'] ?>"
                                    data-notes="<?= htmlspecialchars($rec['notes'] ?? '') ?>"
                                    data-clockin="<?= $rec['clock_in'] ? date('H:i', strtotime($rec['clock_in'])) : '' ?>"
                                    data-clockout="<?= $rec['clock_out'] ? date('H:i', strtotime($rec['clock_out'])) : '' ?>"
                                    data-has-sess="0"
                                    data-name="<?= htmlspecialchars($rec['name']) ?>"
                                    data-url="<?= site_url('attendance/edit_record/'.$rec['id']) ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger rounded-3"
                                    title="Hapus absensi"
                                    data-bs-toggle="modal" data-bs-target="#modalDelete"
                                    data-type="record"
                                    data-name="<?= htmlspecialchars($rec['name']) ?>"
                                    data-date="<?= date('d M Y', strtotime($rec['date'])) ?>"
                                    data-url="<?= site_url('attendance/delete_record/'.$rec['id']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($_pages > 1): ?>
        <div class="d-flex justify-content-between align-items-center px-4 py-3 border-top">
            <small class="text-muted">Menampilkan <?= $_from + 1 ?>–<?= min($_from + $_pp, $_tot) ?> dari <?= $_tot ?> baris</small>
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
    </div>
</div>

<?php endif; ?>

<?php if ($isAdmin): ?>
<!-- Modal Edit Record (status, tanggal, catatan, clock in/out untuk rekap tanpa sesi) -->
<div class="modal fade" id="modalEditRecord" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Koreksi Rekap Absensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3 fw-semibold" id="editRecordInfo"></p>
                <form id="formEditRecord">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tanggal</label>
                            <input type="date" name="date" id="erDate" class="form-control" required>
                        </div>
                        <div class="col-6" id="erClockInWrap">
                            <label class="form-label small fw-semibold">Clock In</label>
                            <input type="time" name="clock_in" id="erClockIn" class="form-control">
                        </div>
                        <div class="col-6" id="erClockOutWrap">
                            <label class="form-label small fw-semibold">Clock Out</label>
                            <input type="time" name="clock_out" id="erClockOut" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Status Kehadiran</label>
                            <select name="status" id="erStatus" class="form-select">
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpha">Alpha</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea name="notes" id="erNotes" class="form-control" rows="2" placeholder="Catatan tambahan…"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary rounded-3" id="btnSaveRecord">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="spinRecord"></span>Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Session -->
<div class="modal fade" id="modalEditSession" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Koreksi Waktu Sesi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formEditSession">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Clock In</label>
                        <input type="time" name="clock_in" id="esClockIn" class="form-control" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">
                            Clock Out
                            <span class="text-muted fw-normal small">(kosongkan jika masih aktif)</span>
                        </label>
                        <input type="time" name="clock_out" id="esClockOut" class="form-control">
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button class="btn btn-outline-secondary rounded-3 btn-sm" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary rounded-3 btn-sm" id="btnSaveSession">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="spinSession"></span>Simpan
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalDelete" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-body text-center py-4 px-4">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h6 class="fw-bold mb-2">Hapus Data?</h6>
                <p class="text-muted small mb-0" id="deleteConfirmText"></p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary rounded-3 btn-sm" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-danger rounded-3 btn-sm" id="btnConfirmDelete">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="spinDelete"></span>Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Gunakan event show.bs.modal (bukan new bootstrap.Modal() langsung)
// agar tidak bergantung pada urutan load Bootstrap JS vs view script.

// ── Modal Edit Record ────────────────────────────────────────────
document.getElementById('modalEditRecord').addEventListener('show.bs.modal', function(e) {
    var btn     = e.relatedTarget;
    var hasSess = btn.dataset.hasSess === '1';
    document.getElementById('editRecordInfo').textContent =
        (btn.dataset.name || '') + '  ·  ' + (btn.dataset.date || '');
    document.getElementById('erDate').value     = btn.dataset.date    || '';
    document.getElementById('erStatus').value   = btn.dataset.status  || 'hadir';
    document.getElementById('erNotes').value    = btn.dataset.notes   || '';
    document.getElementById('erClockIn').value  = btn.dataset.clockin || '';
    document.getElementById('erClockOut').value = btn.dataset.clockout || '';
    document.getElementById('erClockInWrap').style.display  = hasSess ? 'none' : '';
    document.getElementById('erClockOutWrap').style.display = hasSess ? 'none' : '';
    document.getElementById('spinRecord').classList.add('d-none');
    document.getElementById('btnSaveRecord').disabled = false;
    this.dataset.actionUrl = btn.dataset.url;
});

document.getElementById('btnSaveRecord').addEventListener('click', function() {
    var modal = document.getElementById('modalEditRecord');
    var spin  = document.getElementById('spinRecord');
    this.disabled = true;
    spin.classList.remove('d-none');
    fetch(modal.dataset.actionUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(new FormData(document.getElementById('formEditRecord'))).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); })
    .catch(function() {
        document.getElementById('btnSaveRecord').disabled = false;
        spin.classList.add('d-none');
    });
});

// ── Modal Edit Session ───────────────────────────────────────────
document.getElementById('modalEditSession').addEventListener('show.bs.modal', function(e) {
    var btn = e.relatedTarget;
    document.getElementById('esClockIn').value  = btn.dataset.clockin  || '';
    document.getElementById('esClockOut').value = btn.dataset.clockout || '';
    document.getElementById('spinSession').classList.add('d-none');
    document.getElementById('btnSaveSession').disabled = false;
    this.dataset.actionUrl = btn.dataset.url;
});

document.getElementById('btnSaveSession').addEventListener('click', function() {
    var modal = document.getElementById('modalEditSession');
    var spin  = document.getElementById('spinSession');
    this.disabled = true;
    spin.classList.remove('d-none');
    fetch(modal.dataset.actionUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(new FormData(document.getElementById('formEditSession'))).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); })
    .catch(function() {
        document.getElementById('btnSaveSession').disabled = false;
        spin.classList.add('d-none');
    });
});

// ── Modal Delete ─────────────────────────────────────────────────
document.getElementById('modalDelete').addEventListener('show.bs.modal', function(e) {
    var btn  = e.relatedTarget;
    var text = btn.dataset.type === 'record'
        ? 'Hapus absensi ' + (btn.dataset.name || '') + ' tanggal ' + (btn.dataset.date || '') + '. Semua sesi pada hari itu ikut terhapus.'
        : 'Hapus sesi ini? Total jam harian akan dihitung ulang secara otomatis.';
    document.getElementById('deleteConfirmText').textContent = text;
    document.getElementById('spinDelete').classList.add('d-none');
    document.getElementById('btnConfirmDelete').disabled = false;
    this.dataset.actionUrl = btn.dataset.url;
});

document.getElementById('btnConfirmDelete').addEventListener('click', function() {
    var modal = document.getElementById('modalDelete');
    var spin  = document.getElementById('spinDelete');
    this.disabled = true;
    spin.classList.remove('d-none');
    fetch(modal.dataset.actionUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: ''
    })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); })
    .catch(function() {
        document.getElementById('btnConfirmDelete').disabled = false;
        spin.classList.add('d-none');
    });
});
</script>
<?php endif; ?>
