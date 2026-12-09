@extends('layouts.app')

@section('title', 'Laporan Apel Pagi')

@push('styles')
<style>
    .apel-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 0.75rem;
    }

    .apel-card {
        border: 2px solid #182230;
        border-radius: 0.375rem;
        background: #fff;
        overflow: hidden;
    }

    .apel-card.is-total {
        border-color: var(--bpad-blue);
        box-shadow: 0 0 0 2px rgba(11, 47, 95, 0.12);
    }

    .apel-card-title {
        border-bottom: 2px solid #182230;
        padding: 0.45rem 0.75rem;
        font-weight: 800;
        font-size: 1.05rem;
        letter-spacing: 0.04em;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.15rem;
        white-space: nowrap;
    }

    .apel-card.is-total .apel-card-title {
        background: var(--bpad-blue);
        border-bottom-color: var(--bpad-blue);
        color: #fff;
    }

    .apel-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        font-variant-numeric: tabular-nums;
    }

    .apel-table th,
    .apel-table td {
        border-bottom: 1px dotted #94a3b8;
        padding: 0.32rem 0.75rem;
        vertical-align: top;
    }

    .apel-table tr:last-child th,
    .apel-table tr:last-child td {
        border-bottom: 0;
    }

    .apel-table th {
        font-weight: 700;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .apel-table .apel-colon {
        width: 1rem;
        padding-left: 0;
        padding-right: 0;
        text-align: center;
    }

    .apel-table .apel-value {
        font-weight: 800;
        text-align: right;
        font-size: 1.05rem;
    }

    .apel-table .apel-main th,
    .apel-table .apel-main td {
        background: #f4f7fb;
    }

    .apel-table .apel-ket th {
        color: #475569;
        border-bottom: 1px solid #182230;
    }

    .apel-table .apel-ket td {
        border-bottom: 1px solid #182230;
    }

    .apel-card {
        display: flex;
        flex-direction: column;
    }

    .apel-notes {
        margin-top: auto;
        border-top: 1px solid #182230;
        background: #f8fafc;
        padding: 0.4rem 0.75rem;
        font-size: 0.78rem;
        line-height: 1.35;
        color: #334155;
    }

    .apel-notes > div + div {
        margin-top: 0.2rem;
    }

    .apel-zero {
        color: #94a3b8;
        font-weight: 600;
    }

    @media (min-width: 1200px) {
        .apel-grid {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .apel-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .apel-card-title {
            flex-direction: column;
            gap: 0.15rem;
            font-size: 0.95rem;
            padding: 0.35rem 0.4rem;
        }

        .apel-table th,
        .apel-table td {
            padding: 0.28rem 0.45rem;
            font-size: 0.82rem;
        }

        .apel-table .apel-value {
            font-size: 0.92rem;
        }

        .apel-notes {
            padding: 0.35rem 0.45rem;
            font-size: 0.72rem;
        }
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .apel-grid {
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 2mm;
        }

        .apel-card {
            break-inside: avoid;
        }

        .apel-table th,
        .apel-table td {
            padding: 1.2mm 1.5mm;
        }

        .apel-notes {
            padding: 1.2mm 1.5mm;
            font-size: 7pt;
        }
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3 no-print">
    <div>
        <h1 class="h3 page-title mb-1">Laporan Apel Pagi</h1>
        <div class="text-secondary">{{ $formattedDate }}</div>
    </div>
    <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('apel-report.index') }}">
        <input class="form-control w-auto" type="date" name="date" value="{{ $date }}" aria-label="Tanggal apel">
        <button class="btn btn-primary" type="submit">Tampilkan</button>
        <button class="btn btn-outline-primary" type="button" onclick="window.print()">Cetak</button>
    </form>
</div>

@if ($missingBidang !== [])
    <div class="alert alert-warning no-print">
        Belum submit: <strong>{{ implode(', ', $missingBidang) }}</strong>. Angka Hadir, Kurang, dan Ket ditampilkan setelah bidang submit; kotak JUMLAH terisi setelah semua bidang lengkap.
    </div>
@endif

<div class="print-sheet p-3 p-md-4">
    <div class="fw-bold mb-3">
        APEL HARI/TANGGAL : <span class="text-uppercase">{{ $formattedDate }}</span>
    </div>

    <div class="apel-grid">
        @foreach ([...$sections, $total] as $section)
            @php($isTotal = $section['label'] === 'JUMLAH')
            <section class="apel-card {{ $isTotal ? 'is-total' : '' }}">
                <div class="apel-card-title">
                    {{ $section['label'] }}
                    @unless ($section['submitted'])
                        <span class="badge {{ $isTotal ? 'text-bg-light' : 'text-bg-secondary' }} fw-semibold" style="letter-spacing: 0;">{{ $isTotal ? 'Belum lengkap' : 'Belum submit' }}</span>
                    @endunless
                </div>
                <table class="apel-table">
                    <tbody>
                        <tr class="apel-main">
                            <th>Jumlah</th>
                            <td class="apel-colon">:</td>
                            <td class="apel-value">{{ $section['jumlah'] }}</td>
                        </tr>
                        <tr class="apel-main">
                            <th>Hadir</th>
                            <td class="apel-colon">:</td>
                            <td class="apel-value">{{ $section['submitted'] ? $section['hadir'] : '-' }}</td>
                        </tr>
                        <tr class="apel-main">
                            <th>Kurang</th>
                            <td class="apel-colon">:</td>
                            <td class="apel-value">{{ $section['submitted'] ? $section['kurang'] : '-' }}</td>
                        </tr>
                        <tr class="apel-ket">
                            <th>Ket</th>
                            <td class="apel-colon">:</td>
                            <td></td>
                        </tr>
                        @foreach ($statusLabels as $status => $label)
                            @php($count = $section['counts'][$status] ?? 0)
                            <tr>
                                <th>{{ $label }}</th>
                                <td class="apel-colon">:</td>
                                <td class="apel-value">
                                    @if (! $section['submitted'])
                                        <span class="apel-zero">-</span>
                                    @elseif ($count === 0)
                                        <span class="apel-zero">0</span>
                                    @else
                                        {{ $count }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{-- Nama ditaruh di bawah tabel agar baris antar kotak tetap sejajar. --}}
                @php($noted = $isTotal ? [] : array_filter($section['names']))
                @if ($noted !== [])
                    <div class="apel-notes">
                        @foreach ($noted as $status => $names)
                            <div><strong>{{ $statusLabels[$status] }}:</strong> {{ implode(', ', $names) }}</div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>

    <div class="small text-secondary mt-3">IJIN = Izin, TL = Tanpa Berita.</div>
</div>
@endsection
