<?php $this->layout('layouts/app', ['title' => 'Monthly Attendance Report']) ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Monthly Attendance Report</h2>
                    <p class="text-muted mb-0">
                        Month: <strong><?= date('F Y', strtotime($month . '-01')) ?></strong>
                        <?php if ($classId): ?>
                            | Class: <strong><?= htmlspecialchars($classes->where('id', $classId)->first()->name ?? 'Unknown') ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="/attendance" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                    <button class="btn btn-success" onclick="exportMonthlyReport('csv')">
                        <i class="fas fa-file-csv"></i> Export CSV
                    </button>
                    <button class="btn btn-primary" onclick="printReport()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="/attendance/monthly-report" class="row g-3">
                        <div class="col-md-4">
                            <label for="month" class="form-label">Month</label>
                            <input type="month" id="month" name="month" class="form-control" value="<?= $month ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="class_id" class="form-label">Class</label>
                            <select id="class_id" name="class_id" class="form-select">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class->id ?>" <?= $classId == $class->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($class->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary d-block">
                                <i class="fas fa-search"></i> Generate Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-primary"><?= $report['working_days'] ?></h4>
                    <small class="text-muted">Working Days</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-info"><?= count($report['students']) ?></h4>
                    <small class="text-muted">Total Students</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <?php 
                    $avgAttendance = 0;
                    if (count($report['students']) > 0) {
                        $totalPercentage = array_sum(array_column($report['students'], 'attendance_percentage'));
                        $avgAttendance = round($totalPercentage / count($report['students']), 2);
                    }
                    ?>
                    <h4 class="text-success"><?= $avgAttendance ?>%</h4>
                    <small class="text-muted">Average Attendance</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <?php 
                    $lowAttendanceCount = count(array_filter($report['students'], fn($s) => $s['attendance_percentage'] < 75));
                    ?>
                    <h4 class="text-warning"><?= $lowAttendanceCount ?></h4>
                    <small class="text-muted">Low Attendance (&lt;75%)</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Calendar View -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Attendance Calendar</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 200px;">Student</th>
                                    <?php 
                                    $startDate = $report['start_date'];
                                    $endDate = $report['end_date'];
                                    $current = new DateTime($startDate);
                                    $end = new DateTime($endDate);
                                    
                                    while ($current <= $end):
                                        $dayOfWeek = (int)$current->format('w');
                                        if ($dayOfWeek !== 0 && $dayOfWeek !== 6): // Skip weekends
                                    ?>
                                        <th class="text-center" style="width: 30px;">
                                            <?= $current->format('d') ?>
                                            <br>
                                            <small class="text-muted"><?= $current->format('D') ?></small>
                                        </th>
                                    <?php 
                                        endif;
                                        $current->add(new DateInterval('P1D'));
                                    endwhile; 
                                    ?>
                                    <th class="text-center">Summary</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report['students'] as $studentData): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($studentData['student']->photo_path): ?>
                                                    <img src="/uploads/<?= $studentData['student']->photo_path ?>" 
                                                         alt="Photo" class="rounded-circle me-2" 
                                                         style="width: 24px; height: 24px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-secondary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                                         style="width: 24px; height: 24px;">
                                                        <i class="fas fa-user text-white" style="font-size: 10px;"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <small class="fw-bold">
                                                        <?= htmlspecialchars($studentData['student']->first_name . ' ' . $studentData['student']->last_name) ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted"><?= htmlspecialchars($studentData['student']->admission_number) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <?php 
                                        $current = new DateTime($startDate);
                                        $end = new DateTime($endDate);
                                        
                                        while ($current <= $end):
                                            $dayOfWeek = (int)$current->format('w');
                                            if ($dayOfWeek !== 0 && $dayOfWeek !== 6): // Skip weekends
                                                $dateStr = $current->format('Y-m-d');
                                                $dayRecord = $studentData['daily_records'][$dateStr] ?? ['status' => 'not_marked'];
                                                $status = $dayRecord['status'];
                                                $statusClass = $this->getStatusClass($status);
                                                $statusSymbol = $this->getStatusSymbol($status);
                                        ?>
                                            <td class="text-center <?= $statusClass ?>" title="<?= ucfirst($status) ?>">
                                                <strong><?= $statusSymbol ?></strong>
                                            </td>
                                        <?php 
                                            endif;
                                            $current->add(new DateInterval('P1D'));
                                        endwhile; 
                                        ?>
                                        <td class="text-center">
                                            <small>
                                                <strong class="text-<?= $studentData['attendance_percentage'] >= 75 ? 'success' : 'danger' ?>">
                                                    <?= $studentData['attendance_percentage'] ?>%
                                                </strong>
                                                <br>
                                                <span class="text-muted">
                                                    P:<?= $studentData['present'] ?> 
                                                    A:<?= $studentData['absent'] ?> 
                                                    L:<?= $studentData['leave'] ?> 
                                                    T:<?= $studentData['late'] ?>
                                                </span>
                                            </small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Class Summary (if showing all classes) -->
    <?php if (!$classId && !empty($report['class_summary'])): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Class-wise Summary</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Class</th>
                                    <th>Total Records</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Leave</th>
                                    <th>Late</th>
                                    <th>Attendance %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report['class_summary'] as $classData): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($classData['class']->name) ?></strong></td>
                                        <td><?= $classData['stats']['total_records'] ?></td>
                                        <td><span class="badge bg-success"><?= $classData['stats']['present'] ?></span></td>
                                        <td><span class="badge bg-danger"><?= $classData['stats']['absent'] ?></span></td>
                                        <td><span class="badge bg-warning text-dark"><?= $classData['stats']['leave'] ?></span></td>
                                        <td><span class="badge bg-info"><?= $classData['stats']['late'] ?></span></td>
                                        <td>
                                            <strong class="text-<?= $classData['stats']['attendance_percentage'] >= 75 ? 'success' : 'danger' ?>">
                                                <?= $classData['stats']['attendance_percentage'] ?>%
                                            </strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Legend -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body py-2">
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <span><strong>Legend:</strong></span>
                        <span class="badge bg-success">P - Present</span>
                        <span class="badge bg-danger">A - Absent</span>
                        <span class="badge bg-warning text-dark">L - Leave</span>
                        <span class="badge bg-info">T - Late</span>
                        <span class="badge bg-secondary">- - Not Marked</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportMonthlyReport(format) {
    const month = '<?= $month ?>';
    const classId = '<?= $classId ?>';
    
    const params = new URLSearchParams({
        format: format,
        report_type: 'monthly',
        start_date: month + '-01',
        end_date: '<?= $report['end_date'] ?>'
    });
    
    if (classId) params.append('class_id', classId);
    
    window.open(`/attendance/export?${params}`, '_blank');
}

function printReport() {
    window.print();
}

// Print styles
const printStyles = `
    @media print {
        .btn, .card-header, .no-print { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { font-size: 10px; }
        .container-fluid { padding: 0; }
    }
`;

const styleSheet = document.createElement("style");
styleSheet.type = "text/css";
styleSheet.innerText = printStyles;
document.head.appendChild(styleSheet);
</script>

<?php
// Helper functions for the view
function getStatusClass($status) {
    $classes = [
        'present' => 'table-success',
        'absent' => 'table-danger',
        'leave' => 'table-warning',
        'late' => 'table-info',
        'not_marked' => 'table-light'
    ];
    return $classes[$status] ?? 'table-light';
}

function getStatusSymbol($status) {
    $symbols = [
        'present' => 'P',
        'absent' => 'A',
        'leave' => 'L',
        'late' => 'T',
        'not_marked' => '-'
    ];
    return $symbols[$status] ?? '-';
}

// Make functions available to the view
$this->getStatusClass = 'getStatusClass';
$this->getStatusSymbol = 'getStatusSymbol';
?>