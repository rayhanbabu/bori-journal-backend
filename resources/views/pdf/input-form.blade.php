<!DOCTYPE html>
<html>
<head>
    <style>
        table, td, th {
            border: 1px solid black;
            border-collapse: collapse;
            color: black;
        }

        table {
            border-collapse: collapse;
        }

        th, td {
            padding: 4px;
            font-size: 16px;
        }

        h2, h4, p {
            margin: 4px 0;
        }
    </style>
</head>
<body>

<center>
    <h2>{{ $school->english_name ?? 'School Name' }}</h2>
    <h4>
        Marks Input Form of
        {{ $exam->exam_name ?? 'Exam Name' }}
        {{ $result->isNotEmpty() ? $result->first()->sessionyear->exam_year : '' }}
    </h4>

    <p>
        Class:  {{ $result->isNotEmpty() ? $result->first()->department->department_name : '' }},
        Group:  {{ $result->isNotEmpty() ? $result->first()->faculty->faculty_name : '' }},
        Section:  {{ $result->isNotEmpty() ? $result->first()->section->section_name : '' }}
    </p>
</center>

<p>Name of Subject:</p>

<table width="100%">
    <thead>
        <tr>
            <th align="left" width="60">Stu ID</th>
            <th align="left" width="30">Roll</th>
            <th align="left" width="170">Name</th>
            <th align="center" width="40">CQ</th>
            <th align="center" width="40">MCQ</th>
            <th align="center" width="50">Practical</th>
            <th align="center" width="40">Weekly</th>
            <th align="center" width="40">Comment</th>
        </tr>
    </thead>
    <tbody>
        @foreach($result as $row)
            <tr>
                <td align="left">{{ $row->student->id ?? '' }}</td>
                <td align="left">{{ $row->roll ?? '' }}</td>
                <td align="left">{{ \Illuminate\Support\Str::limit($row->student->english_name ?? '', 25, '') }}</td>
                <td align="center"></td>
                <td align="center"></td>
                <td align="center"></td>
                <td align="center"></td>
                <td align="center"></td>
            </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
