@extends('layouts.dealer')
@section('page-title', 'My Incentives')

@section('breadcrumb')
    <h2 class="content-header-title float-left mb-0">My Incentives</h2>
    <div class="breadcrumb-wrapper">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dealer.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('dealer.wallet.index') }}">My Wallet</a></li>
            <li class="breadcrumb-item active">My Incentives</li>
        </ol>
    </div>
@endsection

@section('content')
<!-- Summary Cards -->
<div class="row match-height">
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card shadow-sm border-0" style="border-left: 4px solid #28c76f !important;">
            <div class="card-body">
                <h6 class="text-muted font-weight-bolder mb-50">TOTAL INCENTIVES EARNED</h6>
                <h3 class="font-weight-bolder text-success mb-25">৳ {{ number_format($totalCredited, 2) }}</h3>
                <small class="text-muted">{{ $creditedYearsCount }} yearly payout(s) credited</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 col-12">
        <div class="card shadow-sm border-0" style="border-left: 4px solid #00cfe8 !important;">
            <div class="card-body">
                <h6 class="text-muted font-weight-bolder mb-50">CURRENT WALLET BALANCE</h6>
                <h3 class="font-weight-bolder text-info mb-25">৳ {{ number_format($summary['wallet_balance'], 2) }}</h3>
                <small class="text-muted">Usable automatically in your orders</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 col-12">
        <div class="card shadow-sm border-0" style="border-left: 4px solid #ff9f43 !important;">
            <div class="card-body">
                <h6 class="text-muted font-weight-bolder mb-50">PENDING INCENTIVE</h6>
                <h3 class="font-weight-bolder text-warning mb-25">৳ {{ number_format($pendingAmount, 2) }}</h3>
                <small class="text-muted">Awaiting admin approval</small>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 col-12">
        <div class="card shadow-sm border-0" style="border-left: 4px solid #111c38 !important;">
            <div class="card-body">
                <h6 class="text-muted font-weight-bolder mb-50">DELIVERED DUE</h6>
                <h3 class="font-weight-bolder text-danger mb-25">৳ {{ number_format($summary['delivered_due'], 2) }}</h3>
                <small class="text-muted">Wallet credit settles dues (FIFO)</small>
            </div>
        </div>
    </div>
</div>

<!-- Yearly Incentives History Table -->
<div class="card shadow-sm border-0">
    <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h4 class="card-title mb-0">Yearly Incentive History</h4>
            <small class="text-muted">Credited incentives are added directly to your wallet and can be used toward your orders.</small>
        </div>
        <a href="{{ route('dealer.wallet.index') }}" class="btn btn-sm btn-outline-primary">
            <i data-feather="credit-card" class="mr-25"></i> View Wallet Statement
        </a>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead class="thead-light">
                <tr>
                    <th>Incentive #</th>
                    <th>Year</th>
                    <th class="text-right">Eligible Net Buy</th>
                    <th class="text-center">Rule</th>
                    <th class="text-right">Incentive Amount</th>
                    <th class="text-center">Status</th>
                    <th>Wallet Tx / Credited Date</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse($incentives as $inc)
                <tr>
                    <td class="font-weight-bold text-primary">{{ $inc->incentive_no }}</td>
                    <td><span class="badge badge-light-primary font-weight-bold">{{ $inc->incentive_year }}</span></td>
                    <td class="text-right">
                        <strong>৳{{ number_format((float)$inc->base_buy_amount, 2) }}</strong>
                        <br><small class="text-muted">{{ $inc->eligible_orders_count }} delivered orders</small>
                    </td>
                    <td class="text-center">
                        @if($inc->incentive_type === 'percentage')
                            <span class="badge badge-light-info">{{ rtrim(rtrim(number_format((float)$inc->incentive_value, 2), '0'), '.') }}%</span>
                        @else
                            <span class="badge badge-light-secondary">Fixed</span>
                        @endif
                    </td>
                    <td class="text-right font-weight-bolder text-success">৳{{ number_format((float)$inc->calculated_amount, 2) }}</td>
                    <td class="text-center">
                        @if($inc->status === 'credited')
                            <span class="badge badge-light-success">Credited to Wallet</span>
                        @elseif($inc->status === 'cancelled')
                            <span class="badge badge-light-danger">Cancelled</span>
                        @else
                            <span class="badge badge-light-warning">Pending Approval</span>
                        @endif
                    </td>
                    <td>
                        @if($inc->walletTransaction)
                            <strong>#{{ $inc->walletTransaction->transaction_no }}</strong><br>
                            <small class="text-muted">{{ $inc->credited_at?->format('d M Y, h:i A') }}</small>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td><small>{{ $inc->note ?: '—' }}</small></td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        No yearly incentives have been issued yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
