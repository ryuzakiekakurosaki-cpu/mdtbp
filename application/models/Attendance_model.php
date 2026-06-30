<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Attendance_model extends CI_Model
{
    public function getTodayAttendance($userId)
    {
        return $this->db->where('user_id', $userId)
                        ->where('date', date('Y-m-d'))
                        ->get('attendance')
                        ->row_array();
    }

    public function getSessionsByAttendanceIds(array $ids)
    {
        if (empty($ids)) return [];
        return $this->db->where_in('attendance_id', $ids)
                        ->order_by('attendance_id', 'ASC')
                        ->order_by('clock_in', 'ASC')
                        ->get('attendance_sessions')
                        ->result_array();
    }

    public function getTodaySessions($userId)
    {
        return $this->db->where('user_id', $userId)
                        ->where('date', date('Y-m-d'))
                        ->order_by('clock_in', 'ASC')
                        ->get('attendance_sessions')
                        ->result_array();
    }

    private function getOpenSession($userId)
    {
        return $this->db->where('user_id', $userId)
                        ->where('date', date('Y-m-d'))
                        ->where('clock_out IS NULL', null, false)
                        ->order_by('clock_in', 'ASC')
                        ->limit(1)
                        ->get('attendance_sessions')
                        ->row_array();
    }

    public function clockIn($userId)
    {
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');

        $open = $this->getOpenSession($userId);
        if ($open) {
            return [
                'success' => false,
                'message' => 'Anda masih Clock In sejak ' . date('H:i', strtotime($open['clock_in'])) . '. Lakukan Clock Out terlebih dahulu.',
            ];
        }

        $daily = $this->getTodayAttendance($userId);
        if (!$daily) {
            $this->db->insert('attendance', [
                'user_id'    => $userId,
                'date'       => $today,
                'clock_in'   => $now,
                'status'     => 'hadir',
                'work_hours' => 0,
            ]);
            $dailyId = $this->db->insert_id();
        } else {
            $dailyId = $daily['id'];
            if ($daily['status'] !== 'hadir') {
                $this->db->where('id', $dailyId)->update('attendance', ['status' => 'hadir']);
            }
        }

        $this->db->insert('attendance_sessions', [
            'attendance_id' => $dailyId,
            'user_id'       => $userId,
            'date'          => $today,
            'clock_in'      => $now,
        ]);

        return ['success' => true, 'message' => 'Clock in berhasil pukul ' . date('H:i:s')];
    }

    public function clockOut($userId)
    {
        $now = date('Y-m-d H:i:s');

        $session = $this->getOpenSession($userId);
        if (!$session) {
            return ['success' => false, 'message' => 'Belum Clock In. Lakukan Clock In terlebih dahulu.'];
        }

        $sessionHours = round((time() - strtotime($session['clock_in'])) / 3600, 2);

        $this->db->where('id', $session['id'])->update('attendance_sessions', [
            'clock_out'  => $now,
            'work_hours' => $sessionHours,
        ]);

        $totalRow = $this->db->select('SUM(work_hours) as total')
                              ->where('attendance_id', $session['attendance_id'])
                              ->get('attendance_sessions')
                              ->row_array();
        $totalHours = round((float)($totalRow['total'] ?? 0), 2);

        $this->db->where('id', $session['attendance_id'])->update('attendance', [
            'clock_out'  => $now,
            'work_hours' => $totalHours,
        ]);

        return ['success' => true, 'message' => 'Clock out berhasil pukul ' . date('H:i:s') . '. Durasi sesi: ' . $sessionHours . ' jam'];
    }

    public function getHistory($userId = null, $startDate = null, $endDate = null, $nameSearch = null, $limit = 30, $offset = 0)
    {
        $this->db->select('a.*, u.name, u.jabatan, u.username')
                 ->from('attendance a')
                 ->join('users u', 'u.id = a.user_id');

        if ($userId) {
            $this->db->where('a.user_id', $userId);
        }
        if ($startDate) {
            $this->db->where('a.date >=', $startDate);
        }
        if ($endDate) {
            $this->db->where('a.date <=', $endDate);
        }
        if ($nameSearch) {
            $this->db->like('u.name', $nameSearch);
        }
        $this->db->order_by('a.date', 'DESC')->order_by('a.clock_in', 'DESC');
        return $this->db->limit($limit, $offset)->get()->result_array();
    }

    public function countHistory($userId = null, $startDate = null, $endDate = null)
    {
        if ($userId) $this->db->where('user_id', $userId);
        if ($startDate) $this->db->where('date >=', $startDate);
        if ($endDate)   $this->db->where('date <=', $endDate);
        return $this->db->count_all_results('attendance');
    }

    public function getTodayStats()
    {
        $today = date('Y-m-d');
        $hadir = $this->db->where('date', $today)->where('status', 'hadir')->count_all_results('attendance');
        $total = $this->db->where('status', 1)->count_all_results('users');
        return ['hadir' => $hadir, 'total' => $total, 'belum' => $total - $hadir];
    }

    public function getWeeklyRecap($userId = null, $startDate = null, $endDate = null)
    {
        $this->db->select('a.user_id, a.date, a.work_hours, u.name, u.jabatan')
                 ->from('attendance a')
                 ->join('users u', 'u.id = a.user_id')
                 ->where('a.status', 'hadir');

        if ($userId)    $this->db->where('a.user_id', $userId);
        if ($startDate) $this->db->where('a.date >=', $startDate);
        if ($endDate)   $this->db->where('a.date <=', $endDate);

        $rows = $this->db->order_by('u.name', 'ASC')->order_by('a.date', 'ASC')->get()->result_array();

        $grouped = [];
        foreach ($rows as $row) {
            $dt      = new DateTime($row['date']);
            $weekNum = (int)$dt->format('W');
            $isoYear = (int)$dt->format('o');
            $key     = $row['user_id'] . '_' . $isoYear . '_' . $weekNum;

            if (!isset($grouped[$key])) {
                $mon = clone $dt;
                $mon->modify('monday this week');
                $sun = clone $mon;
                $sun->modify('+6 days');
                $grouped[$key] = [
                    'user_id'    => $row['user_id'],
                    'name'       => $row['name'],
                    'jabatan'    => $row['jabatan'],
                    'tahun'      => $isoYear,
                    'minggu'     => $weekNum,
                    'tgl_mulai'  => $mon->format('Y-m-d'),
                    'tgl_akhir'  => $sun->format('Y-m-d'),
                    'total_jam'  => 0.0,
                    'hari_hadir' => 0,
                ];
            }
            $grouped[$key]['total_jam']   += (float)$row['work_hours'];
            $grouped[$key]['hari_hadir']++;
        }

        $result = array_values($grouped);
        usort($result, function($a, $b) {
            $nc = strcmp($a['name'], $b['name']);
            if ($nc !== 0) return $nc;
            if ($a['tahun'] !== $b['tahun']) return $b['tahun'] - $a['tahun'];
            return $b['minggu'] - $a['minggu'];
        });
        return $result;
    }

    public function getSummaryByUser($userId, $month = null, $year = null)
    {
        $m = $month ?: date('m');
        $y = $year  ?: date('Y');
        return $this->db->select('status, COUNT(*) as total, SUM(work_hours) as jam_kerja')
                        ->where('user_id', $userId)
                        ->where('MONTH(date)', $m)
                        ->where('YEAR(date)', $y)
                        ->group_by('status')
                        ->get('attendance')
                        ->result_array();
    }

    public function getAttendanceById($id)
    {
        return $this->db->select('a.*, u.name, u.jabatan, u.username')
                        ->from('attendance a')
                        ->join('users u', 'u.id = a.user_id')
                        ->where('a.id', (int)$id)
                        ->get()->row_array();
    }

    public function updateAttendanceRecord($id, $data)
    {
        return $this->db->where('id', (int)$id)->update('attendance', $data);
    }

    public function deleteAttendanceRecord($id)
    {
        return $this->db->where('id', (int)$id)->delete('attendance');
    }

    public function getSessionById($id)
    {
        return $this->db->where('id', (int)$id)->get('attendance_sessions')->row_array();
    }

    public function updateSession($id, $clockIn, $clockOut)
    {
        $workHours = 0;
        if ($clockIn && $clockOut) {
            $workHours = round(max(0, (strtotime($clockOut) - strtotime($clockIn)) / 3600), 2);
        }
        $this->db->where('id', (int)$id)->update('attendance_sessions', [
            'clock_in'   => $clockIn,
            'clock_out'  => $clockOut ?: null,
            'work_hours' => $workHours,
        ]);
        $session = $this->getSessionById($id);
        if ($session) {
            $this->recalcDailyHours($session['attendance_id']);
        }
        return true;
    }

    public function deleteSession($id)
    {
        $session = $this->getSessionById($id);
        $this->db->where('id', (int)$id)->delete('attendance_sessions');
        if ($session) {
            $this->recalcDailyHours($session['attendance_id']);
        }
        return true;
    }

    private function recalcDailyHours($attendanceId)
    {
        $row = $this->db->select('SUM(work_hours) as total')
                        ->where('attendance_id', (int)$attendanceId)
                        ->get('attendance_sessions')->row_array();
        $total = round((float)($row['total'] ?? 0), 2);
        $this->db->where('id', (int)$attendanceId)->update('attendance', ['work_hours' => $total]);
    }

    public function getWeeklyFinePayments(array $keys)
    {
        if (empty($keys)) return [];
        $clauses = [];
        foreach ($keys as $k) {
            $uid  = (int)$k['user_id'];
            $year = (int)$k['year'];
            $week = (int)$k['week'];
            $clauses[] = "(wfp.user_id={$uid} AND wfp.year={$year} AND wfp.week={$week})";
        }
        $where = implode(' OR ', $clauses);
        return $this->db->select('wfp.*, u.name as paid_by_name')
                        ->from('weekly_fine_payments wfp')
                        ->join('users u', 'u.id = wfp.paid_by', 'left')
                        ->where("({$where})", null, false)
                        ->get()->result_array();
    }

    public function markFinePaid($userId, $year, $week, $paidBy)
    {
        $existing = $this->db->where('user_id', (int)$userId)
                             ->where('year', (int)$year)
                             ->where('week', (int)$week)
                             ->get('weekly_fine_payments')->row_array();
        $data = ['is_paid' => 1, 'paid_at' => date('Y-m-d H:i:s'), 'paid_by' => (int)$paidBy];
        if ($existing) {
            return $this->db->where('id', $existing['id'])->update('weekly_fine_payments', $data);
        }
        $data['user_id'] = (int)$userId;
        $data['year']    = (int)$year;
        $data['week']    = (int)$week;
        return $this->db->insert('weekly_fine_payments', $data);
    }

    public function unmarkFinePaid($userId, $year, $week)
    {
        return $this->db->where('user_id', (int)$userId)
                        ->where('year', (int)$year)
                        ->where('week', (int)$week)
                        ->update('weekly_fine_payments', [
                            'is_paid' => 0, 'paid_at' => null, 'paid_by' => null,
                        ]);
    }
}
