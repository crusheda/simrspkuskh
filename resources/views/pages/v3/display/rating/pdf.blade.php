<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        h1 {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #004d4d;
            padding: 4px;
        }

        th {
            background-color: #e6f2f2;
        }

        .text-center {
            text-align: center;
        }

        .footer {
            margin-top: 10px;
            font-size: 10px;
        }

        .header-report {
            text-align: center;
        }

        .header-report h2 {
            font-size: 15px;
            margin-bottom: 2px;
        }

        .header-report h3 {
            font-size: 12px;
            color: #d64242;
            font-style: italic;
        }
    </style>
</head>

<body>

    @if (($bagian ?? 1) == 1)
        <div class="header-report">

            <img src="{{ public_path('images/pku/logo.png') }}" width="90">

            <h2>
                REKAP RATING PENILAIAN<br>
                RUMAH SAKIT PKU MUHAMMADIYAH SUKOHARJO
            </h2>

            <h3>
                Dicetak pada {{ now()->locale('id')->format('d-m-Y H:i:s') }} WIB
            </h3>

        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="10%">Poin</th>
                <th width="34%">Deskripsi</th>
                <th width="50%">Tgl. Input (Lama ⇨ Baru)</th>
            </tr>
        </thead>

        <tbody>

            @php
                $no = $nomor_awal ?? 1;
            @endphp

            @if ($rating->isEmpty())
                <tr>
                    <td colspan="4" class="text-center">
                        Tidak ada data rating untuk bulan ini
                    </td>
                </tr>
            @else

                @foreach ($rating as $row)

                    <tr>
                        <td class="text-center">
                            {{ $no++ }}
                        </td>

                        <td class="text-center">
                            {{ $row->rating }}
                        </td>

                        <td class="text-center">
                            @switch((int) $row->rating)
                                @case(5)
                                    Puas
                                    @break

                                @case(4)
                                    Baik
                                    @break

                                @case(3)
                                    Cukup
                                    @break

                                @case(2)
                                    Kurang
                                    @break

                                @default
                                    Tidak Puas
                            @endswitch
                        </td>

                        <td class="text-center">
                            {{ $row->created_at }}
                        </td>
                    </tr>

                @endforeach

            @endif

        </tbody>
    </table>

</body>
</html>
