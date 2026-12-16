@extends('gym.layout')
@section('title','Accounts')
@section('content')
<div class="page-heading"><div><h1>Accounts</h1><p>Track cash, bank balances, income, expenses, and owner capital.</p></div></div>
<div class="metrics">
@foreach(['cash'=>'Cash balance','bank'=>'Bank balance','income'=>'Total income','expense'=>'Total expenses'] as $type=>$label)
<article class="metric"><span class="metric-icon tone-{{ $loop->index }}"><x-icon name="payments"/></span><span>{{ $label }}</span><strong>{{ $money($accounts->where('type',$type)->sum('balance')) }}</strong></article>
@endforeach
</div>
<div class="split even">
<section class="panel"><div class="panel-heading"><h2>Record a transaction</h2></div><div class="form-body actions">
@foreach(\App\Gym\Gym::ENTRY_TYPES as $key=>$label)<a class="button {{ $kind===$key ? 'primary' : '' }}" href="{{ route('accounts',['kind'=>$key]) }}">{{ $label }}</a>@endforeach</div>
@if($categories->isEmpty())<p class="empty">Create an account for this transaction first.</p>@else
<form action="{{ route('accounts.entry') }}" method="post">@csrf<input type="hidden" name="kind" value="{{ $kind }}">
    <div class="form-grid">
        <label>{{ in_array($kind,['income','contribution'],true) ? 'Deposit into' : 'Pay from' }}<select aria-label="Cash or bank account" name="money" required><option value="">Cash or bank account</option>@foreach($cash as $account)<option value="{{ $account->id }}" @selected((int)old('money')===$account->id)>{{ $account->name }}</option>@endforeach</select></label>
        <label>{{ $kind==='transfer' ? 'Transfer to' : 'Category account' }}<select aria-label="Category account" name="category" required><option value="">Choose an account</option>@foreach($categories as $account)<option value="{{ $account->id }}" @selected((int)old('category')===$account->id)>{{ $account->name }}</option>@endforeach</select></label>
        <label>Amount<input name="amount" type="number" min=".01" step=".01" required value="{{ old('amount') }}"></label>
        <label>Date<input name="posted_on" type="date" required value="{{ old('posted_on',\App\Gym\Gym::today()->toDateString()) }}"></label>
        <label>Note<input name="note" maxlength="200" value="{{ old('note') }}"></label>
    </div><div class="form-actions"><button class="button primary">Save transaction</button></div>
</form>@endif</section>
<section class="panel"><div class="panel-heading"><h2>Add an account</h2></div><form method="post" action="{{ route('accounts.store') }}">@csrf
    <div class="form-grid"><label>Account name<input name="name" required maxlength="80" value="{{ old('name') }}"></label>
    <label>Type<select aria-label="Account type" name="type">@foreach(\App\Gym\Gym::ACCOUNT_TYPES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label></div>
    <div class="form-actions"><button class="button primary">Add account</button></div>
</form><div class="table-wrap"><table><thead><tr><th>Account</th><th>Type</th><th>Balance</th></tr></thead><tbody>
@foreach($accounts as $account)<tr><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td><td>{{ $money($account->balance) }}</td></tr>@endforeach
</tbody></table></div></section></div>
<section class="panel"><div class="panel-heading"><h2>Ledger</h2></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Transaction</th><th>Debit</th><th>Credit</th><th>Amount</th></tr></thead><tbody>
@forelse($ledger as $entry)<tr><td>{{ $entry->posted_on }}</td><td><strong>{{ \App\Gym\Gym::ENTRY_TYPES[$entry->kind] }}</strong>@if($entry->note)<br>{{ $entry->note }}@endif</td><td>{{ $entry->destination }}</td><td>{{ $entry->source }}</td><td>{{ $money($entry->amount) }}</td></tr>
@empty<tr><td class="empty" colspan="5">No transactions recorded.</td></tr>@endforelse
</tbody></table></div>@include('gym.pager',['pages'=>$ledger])</section>
@endsection
