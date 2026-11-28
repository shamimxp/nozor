@extends('layouts.admin')
@section('title', $title)

@section('breadcrumb')
<h2 class="content-header-title float-left mb-0">{{ $title }}</h2>
<div class="breadcrumb-wrapper">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item">Reports</li>
        <li class="breadcrumb-item active">{{ $title }}</li>
    </ol>
</div>
@endsection

@section('content')
@if(!empty($cards))
<div class="row">
    @foreach($cards as $card)
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <span class="text-muted font-small-3 font-weight-bold text-uppercase">{{ $card['label'] }}</span>
                <h3 class="font-weight-bolder mt-50 mb-0 text-{{ $card['color'] ?? 'primary' }}">{{ $card['value'] }}</h3>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header border-bottom py-1 d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="card-title mb-0">{{ $title }}</h4>
            @if(!empty($subtitle))
                <small class="text-muted">{{ $subtitle }}</small>
            @endif
        </div>
        <div class="btn-group mt-50 mt-sm-0">
            <a href="{{ route($routeName, array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-outline-success btn-sm">
                <i data-feather="download" class="mr-25"></i> Export CSV / Excel
            </a>
            <a href="{{ route($routeName, array_merge(request()->query(), ['export' => 'pdf'])) }}" class="btn btn-outline-danger btn-sm">
                <i data-feather="file-text" class="mr-25"></i> Export PDF
            </a>
        </div>
    </div>

    <div class="card-body pt-2">
        @if(!empty($filters))
        <form method="GET" action="{{ route($routeName) }}" class="mb-2">
            <div class="row align-items-end">
                @foreach($filters as $f)
                <div class="col-lg-3 col-md-4 col-sm-6 mb-1">
                    <label class="font-small-2 font-weight-bold">{{ $f['label'] }}</label>
                    @if($f['type'] === 'date')
                        <input type="date" name="{{ $f['name'] }}" value="{{ request($f['name']) }}" class="form-control form-control-sm">
                    @elseif($f['type'] === 'select')
                        <select name="{{ $f['name'] }}" class="form-control form-control-sm">
                            <option value="">All</option>
                            @foreach($f['options'] as $optVal => $optLabel)
                                <option value="{{ $optVal }}" {{ (string) request($f['name']) === (string) $optVal ? 'selected' : '' }}>
                                    {{ $optLabel }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
                @endforeach
                <div class="col-lg-3 col-md-4 col-sm-6 mb-1">
                    <button type="submit" class="btn btn-primary btn-sm mr-50">Filter</button>
                    <a href="{{ route($routeName) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </div>
        </form>
        @endif

        <div class="table-responsive">
            <table id="businessReportTable" class="table table-bordered table-hover w-100">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        @foreach($columns as $col)
                            <th>{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $idx => $r)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        @foreach($r as $cell)
                            <td>{!! $cell !!}</td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
                @if(!empty($totals))
                <tfoot class="thead-light">
                    <tr class="font-weight-bolder">
                        <th></th>
                        @foreach($totals as $t)
                            <th>{{ $t }}</th>
                        @endforeach
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>

        @if(!empty($secondary_rows) && !empty($secondary_cols))
        <hr class="my-2">
        <h5 class="font-weight-bolder mb-1">{{ $secondary_title ?? 'Breakdown' }}</h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped w-100">
                <thead class="thead-light">
                    <tr>
                        @foreach($secondary_cols as $sc)
                            <th>{{ $sc }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($secondary_rows as $sr)
                    <tr>
                        @foreach($sr as $scell)
                            <td>{!! $scell !!}</td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        if (typeof feather !== 'undefined') {
            feather.replace({ width: 14, height: 14 });
        }
        $('#businessReportTable').DataTable({
            pageLength: 25,
            order: [],
            drawCallback: function () {
                if (typeof feather !== 'undefined') {
                    feather.replace({ width: 14, height: 14 });
                }
            }
        });
    });
</script>
@endpush
