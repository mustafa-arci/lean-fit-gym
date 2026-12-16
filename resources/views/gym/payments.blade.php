@extends('gym.layout')
@section('title','Payments')
@section('content')
<div class="page-heading"><div><h1>Payments</h1><p>Record membership payments and review receipts.</p></div></div>
<section class="panel"><div class="panel-heading"><h2>Record a payment</h2></div>
@if($members->isEmpty())<p class="empty">Add a member before recording their payment.</p>@else
<form action="{{ route('payments.store') }}" method="post">@csrf
<div class="form-grid">
<label>Member<select aria-label="Member" name="member_id" required><option value="">Choose a member</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected((int)old('member_id')===$member->id)>{{ $member->name }} · {{ $member->email }}</option>@endforeach</select></label>
<label>Amount ({{ $gym->currency }})<input name="amount" type="number" required min=".01" step=".01" value="{{ old('amount') }}"></label>
<label>Payment method<select aria-label="Payment method" name="method" required>@foreach(\App\Gym\Gym::PAYMENT_METHODS as $method)<option @selected(old('method')===$method)>{{ $method }}</option>@endforeach</select></label>
<label>Receiving account<select aria-label="Receiving account" name="account_id"><option value="">Default for payment method</option>@foreach($cash as $account)<option value="{{ $account->id }}" @selected((int)old('account_id')===$account->id)>{{ $account->name }}</option>@endforeach</select></label>
<label>Payment date<input name="paid_on" type="date" required value="{{ old('paid_on',\App\Gym\Gym::today()->toDateString()) }}"></label>
</div><div class="form-actions"><button class="button primary">Record payment</button></div>
</form>@endif</section>
<section class="panel"><div class="panel-heading"><h2>Payment history</h2></div><div class="table-wrap"><table><thead><tr><th>Member</th><th>Date</th><th>Method</th><th>Account</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->name }}</td><td>{{ $payment->paid_on }}</td><td>{{ $payment->method }}</td><td>{{ $payment->account }}</td><td>{{ $money($payment->amount) }}</td></tr>
@empty<tr><td colspan="5" class="empty">No payments recorded.</td></tr>@endforelse
</tbody></table></div>@include('gym.pager',['pages'=>$payments])</section>
@endsection
