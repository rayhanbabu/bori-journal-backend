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
    <p class="header-title">
        @if($MonthlyReport)
        Payment Collection Monthly Summary
        @else
        Payment Collection Yearly Summary
        @endif
    </p>
    <p class="header-meta">
        @if($MonthlyReport)Year : {{ $year }}, Month : {{ $month }}, @endif
        @if(!$MonthlyReport)Year : {{ $year }}, @endif
        Session Year: {{ $sessionyear_name }},
        Payment Type: {{ $payment_type ? $payment_type : 'All' }}, Payment By: {{ $creator ?? 'All' }}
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
                <th align="center" width="50"> Serial No </th>
                <th align="center" width="40">@if($MonthlyReport) Day @else Month @endif</th>
                <th align="center" width="80">No of Payment</th>
                <th align="right" width="120">Payment</th>
            </tr>

            @foreach($result as $row)
            <tr>
                <td align="center">{{ $loop->iteration }}</td>
                <td align="center">{{ $row->day }}  {{ $row->month }}</td>
                <td align="center">{{ $row->total_number }}</td>
                <td align="right">{{ $row->amount }}</td>
            </tr>
            @endforeach
            <tr>
                <td colspan="3" align="right"> Total </td>
                <td colspan="1">{{ $result->sum('amount') }}</td>
            </tr>
        </table>
    </center>
</main>

</body>

</html>
