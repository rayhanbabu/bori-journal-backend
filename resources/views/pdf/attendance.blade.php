<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding: 8px;
        color: #111;
        font-family: Cambria, "Hoefler Text", "Liberation Serif", Times, "Times New Roman", serif;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        border: 2px solid #000;
        table-layout: fixed;
    }

    td,
    th {
        border: 1px solid #000;
        padding: 3px 4px;
        font-size: 12px;
        line-height: 1.25;
        vertical-align: middle;
    }

    .report-header {
        width: 100%;
        text-align: center;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 2px solid #000;
    }

    .header-school {
        font-size: 22px;
        font-weight: 700;
        text-align: center;
        padding: 4px 6px 2px;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        margin: 0;
    }

    .header-exam {
        font-size: 17px;
        font-weight: 700;
        text-align: center;
        padding: 4px 6px 2px;
        margin: 0;
    }

    .header-sub {
        font-size: 14px;
        font-weight: 500;
        text-align: center;
        padding: 2px 6px;
        margin: 0;
    }

    .header-meta {
        font-size: 13px;
        font-weight: 600;
        text-align: center;
        padding-top: 6px;
        line-height: 1.6;
        margin: 0;
    }

    .header-meta span {
        display: inline-block;
        margin: 0 10px;
    }

    .student-block {
        margin-bottom: 14px;
        page-break-inside: avoid;
    }

    .student-info {
        margin-bottom: 0;
        border-bottom: none;
    }

    .student-info td {
        background: #dce6f2;
        font-size: 12px;
        font-weight: 600;
        text-align: left;
        padding: 5px 8px;
        border-bottom: 1px solid #000;
    }

    .student-info .label {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 10px;
        letter-spacing: 0.3px;
        color: #333;
    }

    .student-info .value {
        font-weight: 600;
        font-size: 12px;
    }

    .student-info .stat {
        text-align: center;
    }

    .student-info .stat-present .value {
        color: #1a6b1a;
    }

    .student-info .stat-absent .value {
        color: #a11a1a;
    }

    .attendance-grid {
        border-top: none;
    }

    .attendance-grid td {
        text-align: center;
        font-size: 10px;
        padding: 4px 2px;
        height: 28px;
        width: 5%;
    }

    .attendance-cell .status {
        display: block;
        font-weight: 700;
        font-size: 11px;
        line-height: 1.1;
    }

    .attendance-cell .date {
        display: block;
        font-size: 9px;
        line-height: 1.1;
        margin-top: 1px;
        color: #333;
    }

    .attendance-cell.present {
        background: #e8f5e8;
    }

    .attendance-cell.absent {
        background: #fdeaea;
    }

    .attendance-cell.blank {
        background: #f5f5f5;
    }
</style>
</head>
<body>

<div class="report-header">
    <h2 class="header-school">{{ $school->english_name ?? 'School Name' }}</h2>
    <div class="header-exam">Attendance Report</div>
    <div class="header-sub">
        from {{ isset($from_date) ? \Carbon\Carbon::parse($from_date)->format('d-M-Y') : '' }}
        to {{ isset($to_date) ? \Carbon\Carbon::parse($to_date)->format('d-M-Y') : '' }}
        {{ $result->isNotEmpty() ? $result->first()->sessionyear->exam_year : '' }}
    </div>
    <p class="header-meta">
        <span>Class: {{ $result->isNotEmpty() ? $result->first()->department->department_name : '' }}</span>
        <span>Group: {{ $result->isNotEmpty() ? $result->first()->faculty->faculty_name : '' }}</span>
        <span>Section: {{ $result->isNotEmpty() ? $result->first()->section->section_name : '' }}</span>
    </p>
</div>

@foreach($result as $row)
<div class="student-block">
    <table class="student-info">
        <tr>
            <td width="12%">
                <span class="label">Student Id</span><br>
                <span class="value">{{ $row->student->id ?? '' }}</span>
            </td>
            <td width="8%">
                <span class="label">Roll</span><br>
                <span class="value">{{ $row->roll ?? '' }}</span>
            </td>
            <td width="34%">
                <span class="label">Name</span><br>
                <span class="value">{{ $row->student->english_name ?? '' }}</span>
            </td>
            <td width="15%" class="stat">
                <span class="label">Total Classes</span><br>
                <span class="value">{{ $row->attendance->count() ?? 0 }}</span>
            </td>
            <td width="15%" class="stat stat-present">
                <span class="label">Present</span><br>
                <span class="value">{{ $row->attendance->where('status', '1')->count() ?? 0 }}</span>
            </td>
            <td width="16%" class="stat stat-absent">
                <span class="label">Absent</span><br>
                <span class="value">{{ $row->attendance->where('status', '0')->count() ?? 0 }}</span>
            </td>
        </tr>
    </table>

    <table class="attendance-grid">
        <tbody>
            <tr>
                @foreach($row->attendance as $attendance)
                    <td align="center" class="attendance-cell {{ $attendance->status == '1' ? 'present' : ($attendance->status == '0' ? 'absent' : '') }}">
                        <span class="status">{{ $attendance->status ?? '' }}</span>
                        <span class="date">{{ optional($attendance->classdate)->date ? \Carbon\Carbon::parse($attendance->classdate->date)->format('d-m') : '' }}</span>
                    </td>

                    @if($loop->iteration % 20 == 0 && !$loop->last)
                        </tr><tr>
                    @endif
                @endforeach

                @php
                    $remaining = 20 - ($row->attendance->count() % 20);
                @endphp

                @if($remaining < 20)
                    @for($i = 0; $i < $remaining; $i++)
                        <td class="attendance-cell blank">&nbsp;</td>
                    @endfor
                @endif
            </tr>
        </tbody>
    </table>
</div>
@endforeach

</body>
</html>
