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
        padding: 6px;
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
        font-size: 13px;
        line-height: 1.25;
        vertical-align: middle;
    }

    th {
        font-weight: 600;
        text-align: left;
    }

    td {
        text-align: center;
        height: 18px;
    }

    .header-school {
        font-size: 22px;
        font-weight: 700;
        text-align: center;
        padding: 4px 6px 2px;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .header-sub {
        font-size: 15px;
        font-weight: 500;
        text-align: center;
        padding: 2px 6px;
    }

    .header-exam {
        font-size: 17px;
        font-weight: 700;
        text-align: center;
        padding: 4px 6px 8px;
    }

    .report-header {
        width: 100%;
        text-align: center;
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 2px solid #000;
    }

    .header-meta {
        font-size: 13px;
        font-weight: 600;
        text-align: center;
        padding-top: 4px;
        line-height: 1.6;
    }

    .header-meta span {
        display: inline-block;
        margin: 0 12px;
    }

    .layout-row th {
        height: 0;
        padding: 0;
        border-top: none;
        border-bottom: none;
        font-size: 0;
        line-height: 0;
    }

    .section-title th {
        font-size: 15px;
        font-weight: 700;
        text-align: center;
        padding: 6px;
        background: #dce6f2;
        border-top: 2px solid #000;
        border-bottom: 1px solid #000;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

    .column-header td {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        background: #c8c8c8;
        padding: 4px 2px;
        border-bottom: 1px solid #000;
    }

    .subject-summary-name {
        text-align: left;
        padding-left: 6px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
    }

    .summary-data-row td {
        height: 20px;
    }

    .summary-data-row:nth-child(even) td {
        background: #fafafa;
    }

    .pass-cell {
        font-weight: 700;
        color: #1a5c1a;
    }

    .fail-cell {
        font-weight: 700;
        color: #8b1a1a;
    }

    .empty-cell {
        background: #f3f3f3;
    }

    .totals-row td {
        font-size: 13px;
        font-weight: 700;
        padding: 6px 4px;
        text-align: left;
        background: #eef3f8;
        border-top: 2px solid #000;
        border-bottom: 2px solid #000;
    }

    .section-gap {
        height: 14px;
        border: none;
    }

    .individual-title {
        font-size: 15px;
        font-weight: 700;
        text-align: center;
        margin: 14px 0 4px;
        padding: 6px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        background: #dce6f2;
        border: 2px solid #000;
    }

    .individual-legend {
        font-size: 9px;
        font-weight: 600;
        text-align: center;
        margin: 0 0 8px;
        padding: 3px 6px;
        line-height: 1.4;
        color: #222;
    }

    .individual-legend span {
        display: inline-block;
        margin: 0 8px;
    }

    .individual-table {
        margin-top: 0;
        table-layout: fixed;
        font-size: 10px;
    }

    .individual-header td {
        font-size: 9px;
        font-weight: 700;
        text-transform: uppercase;
        background: #c8c8c8;
        padding: 4px 2px;
        border-bottom: 1px solid #000;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
    }

    .individual-row td {
        font-size: 10px;
        padding: 2px 1px;
        white-space: nowrap;
        overflow: hidden;
    }

    .individual-row:nth-child(even) td {
        background: #fafafa;
    }

    .col-stu-id {
        width: 42px;
    }

    .col-roll {
        width: 28px;
    }

    .col-section,
    .col-group {
        width: 32px;
        font-size: 9px;
    }

    .col-name {
        width: 72px;
    }

    .col-total {
        width: 34px;
    }

    .col-grade,
    .col-gpa,
    .col-mp,
    .col-tf {
        width: 26px;
    }

    .col-result {
        width: 40px;
        font-size: 9px;
    }

    .individual-name {
        text-align: left;
        padding-left: 3px;
        font-weight: 600;
        font-size: 10px;
    }

    .individual-passed {
        font-weight: 700;
        color: #1a5c1a;
        font-size: 9px;
    }

    .individual-failed {
        font-weight: 700;
        color: #8b1a1a;
        font-size: 9px;
    }

    .subject-code-cell {
        width: 22px;
        max-width: 22px;
        font-weight: 700;
        font-size: 9px;
        background: #f0f0f0;
        padding: 2px 1px;
    }

    .subject-gpa-cell {
        width: 20px;
        max-width: 20px;
        font-size: 9px;
        font-weight: 600;
        padding: 2px 1px;
    }

    .subject-additional {
        font-size: 8px;
        vertical-align: super;
    }

    @media print {
        body {
            padding: 0;
        }

        .report-header,
        .section-title th,
        .column-header td,
        .totals-row td,
        .individual-header td,
        .individual-title {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
</head>
<body>

<div class="report-header">
    <div class="header-school">{{ $school->english_name }}</div>
    <div class="header-sub">{{ $school->short_address }}</div>
    <div class="header-exam">Combined Result Summary {{ $result[0]->enroll->sessionyear->exam_year }}</div>
    <div class="header-meta">
        <span>Session Year : {{ $result[0]->enroll->sessionyear->sessionyear_name }}</span>
        <span>Group : {{ $result[0]->enroll->faculty->faculty_name }}</span>
        <span>Class : {{ $result[0]->enroll->department->department_name }}</span>
        <span>Section : {{ $result[0]->enroll->section->section_name }}</span>
        <span>Shift : {{ $result[0]->enroll->section->shift_name ?? 'NA' }}</span>
    </div>
</div>

<table>

<tr class="layout-row">
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="20"></th>
   <th width="25"></th>
   <th width="25"></th>

   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="20"></th>
   <th width="25"></th>
   <th width="25"></th>

   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="20"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>
   <th width="25"></th>

   <th width="25"></th>
   <th width="25"></th>
</tr>


<tr class="section-title">
  <th colspan="32">Overall Summary</th>
</tr>

<tr class="column-header">
        @for($i = 0; $i < 4; $i++)
            <td colspan="6">Subjects</td>
            <td>Pass</td>
            <td>Fail</td>
         @endfor
</tr>


@foreach(collect($subject_summary)->chunk(4) as $subjectGroup)
    <tr class="summary-data-row">
          @foreach($subjectGroup as $item)

            <td colspan="6" class="subject-summary-name"> {{$item->subject->subject_name }}  (<b>{{$item->subject->subject_code }}</b>) </td>
            <td class="pass-cell"> {{ $item->total_pass }}</td>
            <td class="fail-cell"> {{ $item->total_students - $item->total_pass}}</td>
          @endforeach

          @for($i = $subjectGroup->count(); $i < 4; $i++)
            <td colspan="6" class="empty-cell"></td>
            <td class="empty-cell"></td>
            <td class="empty-cell"></td>

        @endfor
    </tr>
@endforeach


<tr class="totals-row">
     <td colspan="8"> Total Student : {{ $finalresult->total_students}}</td>
     <td colspan="8"> Total Pass : {{ $finalresult->total_pass}} </td>
     <td colspan="8"> Total Fail : {{ $finalresult->total_students - $finalresult->total_pass}} </td>
     <td colspan="8"></td>
</tr>

</table>

<div class="individual-title">Individual Summary</div>
<div class="individual-legend">
    <span>C.P = Class Wise Merit</span>
    <span>S.P = Section Wise Merit</span>
    <span>T.F = Total Subject Fail</span>
    <span>R.S = Result Status</span>
</div>

<table class="individual-table">

<tr class="individual-header">
   <td class="col-stu-id" colspan="2">Stu Id</td>
   <td class="col-roll">Roll</td>
   <td class="col-name" colspan="4">Name</td>
   <td class="col-total">Tot</td>
   <td class="col-grade">Gra</td>
   <td class="col-gpa">Gpa</td>
   <td class="col-result">R.S</td>
   <td class="col-mp">C.P</td>
   <td class="col-mp">S.P</td>
   <td class="col-tf">T. F</td>
</tr>


@foreach($result as $row)
<tr class="individual-row">
   <td class="col-stu-id" colspan="2">{{ $row->student_id }}</td>
   <td class="col-roll">{{ $row->enroll->roll }}</td>
   <td class="col-name individual-name" colspan="4">{{ Str::limit($row->student->english_name, 16) }}</td>
   <td class="col-total">{{ $row->calculation_total_mark }}</td>
   <td class="col-grade">{{ $row->grade }}</td>
   <td class="col-gpa">{{ $row->gpa }}</td>
   <td class="col-result @if($row->gpa == 0) individual-failed @else individual-passed @endif">@if($row->gpa == 0) Failed @else Passed @endif</td>
   <td class="col-mp">{{ $row->class_merit_position }}</td>
   <td class="col-mp">{{ $row->merit_position }}</td>
   <td class="col-tf">{{ ($row->gpa_calculation_subject-$row->total_subject_pass) }}</td>
      @foreach($row->subject as $item)
      @if($item->subject->subject_type == "Combined" && $item->subject->gpa_calculation == 0)

      @else
         <td class="subject-code-cell"><b>{{ Str::limit($item->subject->subject_code, 3, '') }}</b>@if($item->enroll->additional_subject==$item->subject_id)<span class="subject-additional">A</span>@endif</td>
         <td class="subject-gpa-cell">@if($item->enroll->additional_subject==$item->subject_id) {{ formatGpa($row->gpa_additional)}} @else {{ formatGpa($item->gpa) }} @endif</td>
      @endif
   @endforeach
</tr>
@endforeach

</table>

</body>
</html>
