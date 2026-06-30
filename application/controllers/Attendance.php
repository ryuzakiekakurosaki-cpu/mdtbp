<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Attendance extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireLogin();
        $this->load->model('Attendance_model');
    }

    public function index()
    {
        $userId     = $this->isAdmin() ? null : $this->user['id'];
        $startDate  = $this->input->get('start_date') ?: date('Y-m-01');
        $endDate    = $this->input->get('end_date')   ?: date('Y-m-d');
        $nameSearch = $this->isAdmin() ? trim($this->input->get('name_search') ?: '') : '';

        $todayAttendance = $this->Attendance_model->getTodayAttendance($this->user['id']);
        $todaySessions   = $this->Attendance_model->getTodaySessions($this->user['id']);
        $history         = $this->Attendance_model->getHistory($userId, $startDate, $endDate, $nameSearch ?: null);
        $summary         = $this->Attendance_model->getSummaryByUser($this->user['id']);

        $attendanceIds = array_column($history, 'id');
        $allSessions   = $this->Attendance_model->getSessionsByAttendanceIds($attendanceIds);
        $sessionsByAtt = [];
        foreach ($allSessions as $s) {
            $sessionsByAtt[$s['attendance_id']][] = $s;
        }

        $data = $this->viewData([
            'title'           => 'Absensi & Waktu Kerja',
            'todayAttendance' => $todayAttendance,
            'todaySessions'   => $todaySessions,
            'history'         => $history,
            'sessionsByAtt'   => $sessionsByAtt,
            'summary'         => $summary,
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'name_search'     => $nameSearch,
        ]);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar', $data);
        $this->load->view('attendance/index', $data);
        $this->load->view('templates/footer', $data);
    }

    public function clock_in()
    {
        $this->requireLogin();
        $result = $this->Attendance_model->clockIn($this->user['id']);
        $this->logActivity('clock_in', 'Clock In pukul ' . date('H:i:s'));
        $this->session->set_flashdata($result['success'] ? 'success' : 'error', $result['message']);
        redirect('attendance');
    }

    public function clock_out()
    {
        $this->requireLogin();
        $result = $this->Attendance_model->clockOut($this->user['id']);
        $this->logActivity('clock_out', 'Clock Out pukul ' . date('H:i:s'));
        $this->session->set_flashdata($result['success'] ? 'success' : 'error', $result['message']);
        redirect('attendance');
    }

    public function rekapitulasi()
    {
        $isAdmin    = $this->isAdmin();
        $userId     = $isAdmin ? null : $this->user['id'];
        $startDate  = $this->input->get('start_date') ?: date('Y-m-01');
        $endDate    = $this->input->get('end_date')   ?: date('Y-m-d');
        $nameSearch = $isAdmin ? trim($this->input->get('name_search') ?: '') : '';

        $history = $this->Attendance_model->getHistory(
            $userId, $startDate, $endDate, $nameSearch ?: null, 200
        );

        $attendanceIds = array_column($history, 'id');
        $allSessions   = $this->Attendance_model->getSessionsByAttendanceIds($attendanceIds);
        $sessionsByAtt = [];
        foreach ($allSessions as $s) {
            $sessionsByAtt[$s['attendance_id']][] = $s;
        }

        $data = $this->viewData([
            'title'         => 'Rekapitulasi Absensi',
            'records'       => $history,
            'sessionsByAtt' => $sessionsByAtt,
            'isAdmin'       => $isAdmin,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'name_search'   => $nameSearch,
        ]);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar', $data);
        $this->load->view('attendance/rekapitulasi', $data);
        $this->load->view('templates/footer', $data);
    }

    public function edit_record($id)
    {
        $this->requireRole(['admin', 'pimpinan']);
        $id     = (int)$id;
        $record = $this->Attendance_model->getAttendanceById($id);
        if (!$record) { show_404(); return; }

        $clockIn  = $this->input->post('clock_in')  ?: null;
        $clockOut = $this->input->post('clock_out') ?: null;
        $status   = $this->input->post('status');
        $notes    = $this->input->post('notes', TRUE);
        $date     = $this->input->post('date');

        $update = ['status' => $status, 'notes' => $notes];
        if ($date)    $update['date']      = $date;
        if ($clockIn) $update['clock_in']  = $date . ' ' . $clockIn;
        if ($clockOut) $update['clock_out'] = $date . ' ' . $clockOut;

        // Jika tidak ada sesi, hitung work_hours dari clock_in/out langsung
        $sessions = $this->Attendance_model->getSessionsByAttendanceIds([$id]);
        if (empty($sessions) && $clockIn && $clockOut) {
            $update['work_hours'] = round(
                max(0, (strtotime($update['clock_out']) - strtotime($update['clock_in'])) / 3600), 2
            );
        }

        $this->Attendance_model->updateAttendanceRecord($id, $update);
        $this->logActivity('edit_absensi', "Koreksi absensi ID={$id} ({$record['name']}, {$record['date']})");

        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['success' => true]));
    }

    public function delete_record($id)
    {
        $this->requireRole(['admin', 'pimpinan']);
        $id     = (int)$id;
        $record = $this->Attendance_model->getAttendanceById($id);
        $this->Attendance_model->deleteAttendanceRecord($id);
        $name = $record ? $record['name'] . ', ' . $record['date'] : $id;
        $this->logActivity('hapus_absensi', "Hapus rekap absensi: {$name}");

        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['success' => true]));
    }

    public function edit_session($id)
    {
        $this->requireRole(['admin', 'pimpinan']);
        $id       = (int)$id;
        $session  = $this->Attendance_model->getSessionById($id);
        if (!$session) { show_404(); return; }

        $date     = $session['date'];
        $clockIn  = $date . ' ' . $this->input->post('clock_in');
        $clockOut = $this->input->post('clock_out') ? $date . ' ' . $this->input->post('clock_out') : null;

        $this->Attendance_model->updateSession($id, $clockIn, $clockOut);
        $this->logActivity('edit_sesi', "Koreksi sesi absensi ID={$id}");

        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['success' => true]));
    }

    public function delete_session($id)
    {
        $this->requireRole(['admin', 'pimpinan']);
        $id = (int)$id;
        $this->Attendance_model->deleteSession($id);
        $this->logActivity('hapus_sesi', "Hapus sesi absensi ID={$id}");

        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['success' => true]));
    }

    public function mark_fine_paid($userId, $year, $week)
    {
        $this->requireRole(['admin', 'pimpinan']);
        $userId = (int)$userId;
        $year   = (int)$year;
        $week   = (int)$week;
        $isPaid = (int)$this->input->post('is_paid');

        if ($isPaid) {
            $this->Attendance_model->markFinePaid($userId, $year, $week, $this->user['id']);
            $this->logActivity('tandai_lunas_denda', "Tandai lunas denda user_id={$userId} minggu={$week}/{$year}");
        } else {
            $this->Attendance_model->unmarkFinePaid($userId, $year, $week);
            $this->logActivity('batal_lunas_denda', "Batalkan lunas denda user_id={$userId} minggu={$week}/{$year}");
        }

        $this->output->set_content_type('application/json')
                     ->set_output(json_encode(['success' => true]));
    }

    public function recap()
    {
        $this->requireRole(['admin', 'pimpinan']);
        $this->load->model('User_model');

        $year      = (int)($this->input->get('year')    ?: date('Y'));
        $month     = (int)($this->input->get('month')   ?: 0);
        $userId    = $this->input->get('user_id')       ?: null;

        if ($month) {
            $startDate = date('Y-m-01', mktime(0, 0, 0, $month, 1, $year));
            $endDate   = date('Y-m-t',  mktime(0, 0, 0, $month, 1, $year));
        } else {
            $startDate = "{$year}-01-01";
            $endDate   = "{$year}-12-31";
        }

        $recap = $this->Attendance_model->getWeeklyRecap($userId, $startDate, $endDate);
        $users = $this->User_model->getAll();

        $minHours    = 21;
        $finePerHour = 150000;
        $totalDenda  = 0;

        foreach ($recap as &$row) {
            $row['total_jam'] = round($row['total_jam'], 2);
            $row['kurang']    = max(0, $minHours - $row['total_jam']);
            $row['denda']     = $row['kurang'] * $finePerHour;
            $totalDenda      += $row['denda'];
        }
        unset($row);

        // Load fine payment status for all weeks with denda > 0
        $fineKeys = [];
        foreach ($recap as $row) {
            if ($row['denda'] > 0) {
                $fineKeys[] = ['user_id' => $row['user_id'], 'year' => $row['tahun'], 'week' => $row['minggu']];
            }
        }
        $finePayments = $this->Attendance_model->getWeeklyFinePayments($fineKeys);
        $fineMap = [];
        foreach ($finePayments as $fp) {
            $fineMap["{$fp['user_id']}_{$fp['year']}_{$fp['week']}"] = $fp;
        }

        $data = $this->viewData([
            'title'        => 'Rekap Kehadiran Mingguan',
            'recap'        => $recap,
            'users'        => $users,
            'year'         => $year,
            'month'        => $month,
            'user_filter'  => $userId,
            'min_hours'    => $minHours,
            'fine_per_hour'=> $finePerHour,
            'total_denda'  => $totalDenda,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
            'fineMap'      => $fineMap,
        ]);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidebar', $data);
        $this->load->view('attendance/recap', $data);
        $this->load->view('templates/footer', $data);
    }
}
