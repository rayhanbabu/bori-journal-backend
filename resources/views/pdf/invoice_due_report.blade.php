<!DOCTYPE html>
<html>

<head>
    <style>
        table,
        td,
        th {
            border: 1px solid #acacac;
        }

        table {
            border-collapse: collapse;
        }

        .center {
            margin-left: auto;
            margin-right: auto;
        }

        th,
        td {
            padding: 2px;
            font-size: 11px;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        @page {
            margin: 2.0cm 1cm 1.2cm 1cm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
        }

        header {
            position: fixed;
            top: -2.0cm;
            left: 0;
            right: 0;
            height: 2.0cm;
            padding: 4px 0 2px;
            border-bottom: 2px solid #2c5282;
            background: #fff;
        }

        .header-school {
            font-size: 14px;
            font-weight: 700;
            text-align: center;
            color: #1a365d;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0;
            line-height: 1.15;
        }

        .header-address {
            font-size: 9px;
            text-align: center;
            color: #4a5568;
            margin: 0 0 2px;
            line-height: 1.15;
        }

        .header-title {
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            margin: 0 0 2px;
            padding-bottom: 1px;
            border-bottom: 1px solid #e2e8f0;
            line-height: 1.15;
        }

        .header-meta {
            font-size: 10px;
            font-weight: 500;
            text-align: center;
            color: #4a5568;
            line-height: 1.2;
            margin: 0;
            white-space: nowrap;
        }

        footer {
            position: fixed;
            bottom: -1.2cm;
            left: 0;
            right: 0;
            height: 1.2cm;
            padding: 4px 0;
            border-top: 1px solid #cbd5e0;
        }

        .footer-inner {
            font-size: 9px;
            color: #718096;
        }

        .footer-inner .page-number:after {
            content: counter(page);
        }
    </style>
</head>

<body>

<header>
    <p class="header-school">{{ $school->english_name }}</p>
    <p class="header-address">{{ $school->full_address }}</p>
    <p class="header-title">Invoice Due Report</p>
    <p class="header-meta">
        {{ !empty($result[0]?->enroll?->sessionyear?->sessionyear_name) ? 'Session Year: '.$result[0]->enroll->sessionyear->sessionyear_name : '' }}
        @if($programyear_id), {{ !empty($result[0]?->enroll?->programyear?->programyear_name) ? 'Program Year: '.$result[0]->enroll->programyear->programyear_name : '' }}@endif
        @if($level_id), {{ !empty($result[0]?->enroll?->level?->level_name) ? 'Level: '.$result[0]->enroll->level->level_name : '' }}@endif
        @if($faculty_id), {{ !empty($result[0]?->enroll?->faculty?->faculty_name) ? 'Faculty: '.$result[0]->enroll->faculty->faculty_name : '' }}@endif
        @if($department_id), {{ !empty($result[0]?->enroll?->department?->department_name) ? 'Department/Class: '.$result[0]->enroll->department->department_name : '' }}@endif
        @if($section_id), {{ !empty($result[0]?->enroll?->section?->section_name) ? 'Section: '.$result[0]->enroll->section->section_name : '' }}@endif
    </p>
</header>

<footer>
    <div class="footer-inner">
        <span class="page-number">Page </span> &middot; Printed on {{ $date }}
    </div>
</footer>

<main>
    <center>
        <table class="center">
            <tr>
                <th align="center" width="20">S/N</th>
                <th align="center" width="40">Id</th>
                <th align="center" width="140">Name</th>
                <th align="center" width="30">Roll</th>
                <th align="center" width="40">Program</th>
                <th align="center" width="40">Group</th>
                <th align="center" width="40">Class</th>
                <th align="center" width="40">Section</th>
                <th align="center" width="305">Due Description</th>
                <th align="right" width="50">Due Amount</th>
            </tr>

            @foreach($result as $row)
            <tr>
                <td align="center">{{ $loop->iteration }}</td>
                <td align="center">{{ $row->student->id ?? '' }}</td>
                <td align="left">{{ $row->student->english_name ?? '' }}</td>
                <td align="left">{{ $row->enroll->roll ?? '' }}</td>
                <td align="left">{{ $row->enroll->programyear->programyear_name ?? '' }}</td>
                <td align="left">{{ $row->enroll->faculty->faculty_name ?? '' }}</td>
                <td align="left">{{ $row->enroll->department->department_name ?? '' }}</td>
                <td align="left">{{ $row->enroll->section->section_name ?? '' }}</td>
                <td align="left">
                    @foreach(($row->due_descriptions ?? []) as $desc)
                        {{ is_string($desc) ? Str::limit($desc, 20) : '' }}@if(!$loop->last), @endif
                    @endforeach
                </td>
                <td align="right">{{ $row->amount }}</td>
            </tr>
            @endforeach

            <tr>
                <td colspan="9" align="right"><b>Total</b></td>
                <td align="right"><b>{{ $result->sum('amount') }}</b></td>
            </tr>
        </table>
    </center>
</main>

</body>

</html>
