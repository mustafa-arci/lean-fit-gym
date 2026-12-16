@extends('gym.layout')
@section('title','Reports')
@section('content')
<div class="page-heading"><div><h1>Reports</h1><p>Sales, finances, memberships, and attendance.</p></div><a class="button primary" href="{{ route('reports.export',$range) }}">Download CSV</a></div>
<section class="panel"><div class="panel-heading"><form class="filters" method="get" action="{{ route('reports') }}">
    <label>From<input name="from" type="date" value="{{ $range['from'] }}" required></label>
    <label>To<input name="to" type="date" value="{{ $range['to'] }}" required></label>
    <button class="button">Apply dates</button>
</form></div></section>
<div class="metrics">@foreach($metrics as $label=>$amount)<article class="metric"><span>{{ $label }}</span><strong>{{ $money($amount) }}</strong></article>@endforeach</div>
<div class="split even">
<section class="panel"><div class="panel-heading"><h2>Membership sales by payment method</h2></div><div class="table-wrap"><table><thead><tr><th>Method</th><th>Payments</th><th>Amount</th></tr></thead><tbody>
@forelse($sales as $sale)<tr><td>{{ $sale->method }}</td><td>{{ $sale->count }}</td><td>{{ $money($sale->amount) }}</td></tr>@empty<tr><td colspan="3" class="empty">No payments in this period.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><div class="panel-heading"><h2>Income and expense accounts</h2></div><div class="table-wrap"><table><thead><tr><th>Account</th><th>Type</th><th>Amount</th></tr></thead><tbody>
@forelse($categories as $category)<tr><td>{{ $category->name }}</td><td>{{ ucfirst($category->kind) }}</td><td>{{ $money($category->amount) }}</td></tr>@empty<tr><td colspan="3" class="empty">No entries in this period.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><div class="panel-heading"><h2>Cash and bank balances</h2></div><div class="table-wrap"><table><thead><tr><th>Account</th><th>Opening</th><th>Closing</th></tr></thead><tbody>
@foreach($balances as $account)<tr><td>{{ $account->name }}</td><td>{{ $money($account->opening) }}</td><td>{{ $money($account->balance) }}</td></tr>@endforeach
</tbody></table></div></section>
<section class="panel"><div class="panel-heading"><h2>Memberships and attendance</h2><p>{{ $attendance['Check-ins'] }} check-ins · {{ $attendance['Unique visitors'] }} unique visitors</p></div><div class="table-wrap"><table><thead><tr><th>Plan</th><th>Starts</th><th>Ends</th><th>Active at end</th></tr></thead><tbody>
@forelse($plans as $plan)<tr><td>{{ $plan->name }}</td><td>{{ $plan->starts }}</td><td>{{ $plan->ends }}</td><td>{{ $plan->active }}</td></tr>@empty<tr><td colspan="4" class="empty">No membership plans.</td></tr>@endforelse
</tbody></table></div></section>
</div>
@endsection
