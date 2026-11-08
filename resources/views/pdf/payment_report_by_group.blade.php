<!DOCTYPE html>
<html>

<head>
    <style>
        table,
        td,
        th {
            border: 1px solid #acacac;
            *text-align: left;
        }

        table {
            border-collapse: collapse;
            *width: 100%;
        }

        .center {
           margin-left: auto;
            margin-right: auto;
         }

        th,
        th, td {
             padding: 2px;
             font-size: 11px;
         }

        tr:nth-child(even) {background-color: #f2f2f2;}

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
    <p class="header-title">Payment Collection Summary</p>
    <p class="header-meta">
        @if($date_range==1)Date Range : {{ $start_date ? $start_date : 'N/A' }} to {{ $end_date ? $end_date : 'N/A' }}, @endif
        @if($dateReport==1)Date : {{ $date ? $date : 'N/A' }}, @endif
        {{ !empty($result[0]?->enroll?->sessionyear?->sessionyear_name) ? 'Session Year: '.$result[0]->enroll->sessionyear->sessionyear_name : '' }}
        @if($programyear_id), {{ !empty($result[0]?->enroll?->programyear?->programyear_name) ? 'Program Year: '.$result[0]->enroll->programyear->programyear_name : '' }}@endif
        @if($level_id), {{ !empty($result[0]?->enroll?->level?->level_name) ? 'Level: '.$result[0]->enroll->level->level_name : '' }}@endif
        @if($faculty_id), {{ !empty($result[0]?->enroll?->faculty?->faculty_name) ? 'Faculty: '.$result[0]->enroll->faculty->faculty_name : '' }}@endif
        @if($department_id), {{ !empty($result[0]?->enroll?->department?->department_name) ? 'Department/Class: '.$result[0]->enroll->department->department_name : '' }}@endif
        @if($section_id), {{ !empty($result[0]?->enroll?->section?->section_name) ? 'Section: '.$result[0]->enroll->section->section_name : '' }}@endif
        , Payment Type: {{ $payment_type ? $payment_type : 'All' }}, Payment By: {{ $creator ?? 'All' }}
    </p>
</header>

<footer>
    <div class="footer-inner">
        <span class="page-number">Page </span> &middot; Printed on {{ date('d-m-Y') }}
    </div>
</footer>

      <main>
           
   <center>
      <table class="center">

     <tr>
            <th align="center" width="20"> S/N </th>
         <th align="center" width="40">Id</th>
         <th align="center" width="120">Name</th>
         <th align="center" width="20"> Roll </th>
         <th align="center" width="20"> Program </th>
         <th align="center" width="20"> Group </th>
         <th align="center" width="20"> Class </th>
         <th align="center" width="20"> Section </th>
         <th align="center" width="140"> Payment Description</th>
         <th align="right" width="20"> Payment </th>
         <th align="center" width="60"> Payment Date </th>
         <th align="center" width="30"> Payment Type </th>
         <th align="center" width="30"> Payment Method </th>
         <th align="center" width="70"> Payment By </th>
    </tr>

       @foreach($result as $row)
        <tr>
             <td align="center">  {{ $loop->iteration }} </td>
             <td align="center">  {{ $row->student->id }} </td>
             <td align="left">   {{  $row->student->english_name }} </td>
             <td align="left">   {{ $row->enroll->roll }} </td>
             <td align="left">   {{ $row->enroll->programyear->programyear_name }} </td>
             <td align="left">   {{ $row->enroll->faculty->faculty_name }} </td>
             <td align="left">   {{ $row->enroll->department->department_name }} </td>
             <td align="left">   {{ $row->enroll->section->section_name }} </td>
             <td align="left">   @foreach($row->invoices as $invoice)
                    {{ substr($invoice->desc ?? '', 0, 3) }}
                 @endforeach
             </td>
                
              <td align="left">   {{ $row->amount }} </td>
              <td align="left">   {{ $row->date }} </td>
              <td align="left">   {{ $row->payment_type }} </td>
              <td align="left">   {{ $row->payment_method }} </td>   
              <td align="left">   {{ Str::limit($row->creator?->name ?? '', 10) }} </td>
        </tr>
  @endforeach
        <tr>
            <td colspan="9" align="right"> Total </td>
            <td colspan="5">  {{ $result->sum('amount') }} </td>
        </tr>

      </table>

   </center>

 </main>

</body>

</html>