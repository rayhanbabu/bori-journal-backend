<!DOCTYPE html>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
    * { box-sizing: border-box; }

    @page {
        margin: 0.35cm 0.35cm 0.8cm 0.35cm;
    }

    body {
        margin: 0;
        padding: 4px;
        color: #111;
        font-family: DejaVu Sans, sans-serif;
    }

    .report-header {
        width: 100%;
        text-align: center;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 2px solid #000;
    }

    .header-school {
        font-size: 18px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .header-sub {
        font-size: 12px;
        margin-top: 2px;
    }

    .header-exam {
        font-size: 14px;
        font-weight: 700;
        margin-top: 4px;
    }

    .header-meta {
        font-size: 11px;
        font-weight: 600;
        margin-top: 2px;
        line-height: 1.5;
    }

    .header-meta span {
        display: inline-block;
        margin: 0 8px;
    }

    table {
        border-collapse: collapse;
        border-spacing: 0;
    }

    .student-page-break {
        page-break-before: always;
    }

    .student-block {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        margin-bottom: 8px;
        page-break-inside: avoid;
        border: 1px solid #000;
    }

    .student-block > tbody > tr > td,
    .student-block > tbody > tr > th {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: middle;
        font-size: 10px;
    }

    .student-info th {
        background: #dce6f2;
        font-size: 11px;
        font-weight: 700;
        text-align: left;
        padding: 5px 6px;
        border: 1px solid #000;
    }

    .student-info .label {
        width: 42px;
        text-align: center;
        background: #c5d4e8;
    }

    .term-row th {
        background: #f4e4c8;
        font-size: 11px;
        font-weight: 700;
        text-align: left;
        padding: 4px 8px;
        border: 1px solid #000;
    }

    .marks-row > td {
        padding: 0 !important;
        border: none !important;
        vertical-align: top;
    }

    .marks-wrap {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
    }

    .marks-wrap > tbody > tr > td.block {
        width: 33.33%;
        padding: 0;
        border: none;
        vertical-align: top;
    }

    .inner-marks {
        width: 100%;
        border-collapse: collapse;
        border-spacing: 0;
        table-layout: fixed;
    }

    .inner-marks th,
    .inner-marks td {
        border: 1px solid #000;
        padding: 1px 2px;
        font-size: 11px;
        text-align: center;
        vertical-align: middle;
        word-wrap: break-word;
        overflow-wrap: anywhere;
        line-height: 1;
        height: 14px;
    }

    .inner-marks thead th {
        background: #c8c8c8;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 2px 1px;
        height: 16px;
        border: 1px solid #000;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        word-wrap: normal;
        overflow-wrap: normal;
    }

    .inner-marks .col-subject {
        width: 48%;
        text-align: left;
        padding-left: 3px !important;
        font-weight: 600;
        font-size: 11px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .inner-marks .col-mark {
        width: 8%;
    }

    .inner-marks .col-result {
        width: 8%;
        font-weight: 600;
    }

    .inner-marks tbody tr:nth-child(even) td {
        background: #f7f7f7;
    }

    .inner-marks tbody td {
        height: 14px;
        max-height: 14px;
        padding: 1px 2px;
    }

    .empty-fill {
        background: #f0f0f0;
        height: 14px;
        border: 1px solid #000;
    }

    .result-bar th {
        background: #eef3f8;
        font-size: 11px;
        font-weight: 700;
        text-align: left;
        padding: 5px 8px !important;
        border: 1px solid #000;
    }

    @media print {
        .student-info th,
        .term-row th,
        .inner-marks thead th,
        .result-bar th,
        .inner-marks tbody tr:nth-child(even) td {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
</head>
<body>

@php
    $first = $result[0] ?? null;
@endphp

@if($first)
<div class="report-header">
    <div class="header-school">{{ $school->english_name }}</div>
    <div class="header-sub">{{ $school->short_address }}</div>
    <div class="header-exam">Combined Tabulation {{ $first->enroll->sessionyear->exam_year }}</div>
    <div class="header-meta">
        <span>Session Year : {{ $first->enroll->sessionyear->sessionyear_name }}</span>
        <span>Group : {{ $first->enroll->faculty->faculty_name }}</span>
        <span>Class : {{ $first->enroll->department->department_name }}</span>
        <span>Section : {{ $first->enroll->section->section_name }}</span>
        <span>Shift : {{ $first->enroll->section->shift_name ?? 'NA' }}</span>
    </div>
</div>
@endif

@foreach($result as $row)
<div class="{{ $loop->first ? '' : 'student-page-break' }}">

<table class="student-block">
    <tr class="student-info">
        <th class="label">ID</th>
        <th style="width:72px;">{{ $row->student_id }}</th>
        <th class="label">Name</th>
        <th style="width:40%;">{{ $row->student->english_name }}</th>
        <th class="label">Roll</th>
        <th style="width:70px;">{{ $row->enroll->roll }}</th>
        <th></th>
    </tr>

    @foreach($row->sections as $section)
    @php
        $subjects = collect($section->subject)->values();
        $activeLevels = collect([1, 2, 3, 4, 5])->filter(function ($n) use ($subjects) {
            return $subjects->contains(function ($item) use ($n) {
                return filled($item->subject->{'input_lavel'.$n} ?? null);
            });
        })->values();

        $levelLabels = [];
        foreach ($activeLevels as $n) {
            $found = $subjects->first(function ($item) use ($n) {
                return filled($item->subject->{'input_lavel'.$n} ?? null);
            });
            $levelLabels[$n] = $found?->subject->{'input_lavel'.$n} ?? ('L'.$n);
        }

        $columns = [collect(), collect(), collect()];
        foreach ($subjects as $index => $item) {
            $columns[$index % 3]->push($item);
        }
        $maxRows = max(
            $columns[0]->count(),
            $columns[1]->count(),
            $columns[2]->count(),
            1
        );
    @endphp

    <tr class="term-row">
        <th colspan="7">{{ $section->label }}</th>
    </tr>

    <tr class="marks-row">
        <td colspan="7">
            @if($subjects->isEmpty())
                <table class="inner-marks" style="width:100%;">
                    <tr>
                        <td style="text-align:left;padding:4px 6px;">No marks</td>
                    </tr>
                </table>
            @else
            <table class="marks-wrap">
                <tr>
                    @foreach($columns as $colSubjects)
                        <td class="block">
                            <table class="inner-marks">
                                <thead>
                                    <tr>
                                        <th class="col-subject">Subjects</th>
                                        @foreach($activeLevels as $n)
                                            <th class="col-mark">{{ Str::limit($levelLabels[$n], 3, '') }}</th>
                                        @endforeach
                                        <th class="col-result">Tot</th>
                                        <th class="col-result">Gpa</th>
                                        <th class="col-result">Gra</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($colSubjects as $item)
                                        <tr>
                                            <td class="col-subject">
                                                {{ Str::limit($item->subject->subject_name ?? '', 25) }}
                                                @if($item->enroll->additional_subject == $item->subject_id)
                                                    (A.S.)
                                                @endif
                                            </td>
                                            @foreach($activeLevels as $n)
                                                <td class="col-mark">
                                                    @if(filled($item->subject->{'input_lavel'.$n} ?? null))
                                                        {{ formatGpa($item->{'level'.$n.'_mark'}) }}
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="col-result">
                                                @if(!($item->subject->subject_type == 'Combined' && $item->subject->gpa_calculation == 0))
                                                    {{ formatGpa($item->total) }}
                                                @endif
                                            </td>
                                            <td class="col-result">
                                                @if($item->subject->subject_type == 'Combined' && $item->subject->gpa_calculation == 0)
                                                @elseif($item->enroll->additional_subject == $item->subject_id)
                                                    {{ formatGpa($section->gpa_additional) }}
                                                @else
                                                    {{ formatGpa($item->gpa) }}
                                                @endif
                                            </td>
                                            <td class="col-result">
                                                @if($item->subject->subject_type == 'Combined' && $item->subject->gpa_calculation == 0)
                                                @elseif($item->enroll->additional_subject == $item->subject_id)
                                                    {{ formatGpa($item->gpa) }}-{{ $item->grade }}
                                                @else
                                                    {{ $item->grade }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach

                                    @for($r = $colSubjects->count(); $r < $maxRows; $r++)
                                        <tr>
                                            <td class="empty-fill" colspan="{{ 1 + $activeLevels->count() + 3 }}">&nbsp;</td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </td>
                    @endforeach
                </tr>
            </table>
            @endif
        </td>
    </tr>

    <tr class="result-bar">
        <th colspan="7">
            GPA : {{ formatGpa($section->gpa) }}
            &nbsp;&nbsp;|&nbsp;&nbsp; Grade : {{ $section->grade }}
            &nbsp;&nbsp;|&nbsp;&nbsp; Total : {{ $section->calculation_total_mark }}
        </th>
    </tr>
    @endforeach
</table>

</div>
@endforeach

</body>
</html>
