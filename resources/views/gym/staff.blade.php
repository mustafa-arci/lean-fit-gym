@extends('gym.layout')
@section('title','Staff accounts')
@section('content')
<div class="page-heading"><div><h1>Staff accounts</h1><p>Manage administrator, trainer, and member sign-ins.</p></div></div>
<section class="panel"><div class="panel-heading"><h2>{{ $edit ? 'Edit account' : 'Add account' }}</h2>@if($edit)<a class="link" href="{{ route('staff') }}">Add new account</a>@endif</div>
<form action="{{ $edit ? route('staff.update',$edit) : route('staff.store') }}" method="post" data-role-form>@csrf @if($edit) @method('PUT') @endif
    <div class="form-grid">
        <label>Full name<input name="name" required value="{{ old('name',$edit?->name) }}"></label>
        <label>Sign-in email<input name="email" type="email" required value="{{ old('email',$edit?->email) }}"></label>
        <label>Role<select aria-label="Role" name="role" data-role>@foreach(['admin'=>'Owner / Admin','trainer'=>'Trainer','member'=>'Member'] as $role=>$label)<option value="{{ $role }}" @selected(old('role',$edit?->role ?? 'trainer')===$role)>{{ $label }}</option>@endforeach</select></label>
        <label data-member-field>Linked member<select aria-label="Linked member" name="member_id"><option value="">Choose a member</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected((int)old('member_id',$edit?->member_id)===$member->id)>{{ $member->name }} · {{ $member->email }}</option>@endforeach</select></label>
        <label>Password <small>{{ $edit ? 'leave blank to keep current' : '12 characters minimum' }}</small><input name="password" type="password" autocomplete="new-password" minlength="12" @required(!$edit)></label>
        <label>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" @required(!$edit)></label>
    </div>
    @foreach(['trainer'=>\App\Gym\Gym::STAFF,'member'=>\App\Gym\Gym::MEMBER] as $role=>$modules)
        <div class="role-checks" data-scope="{{ $role }}">
            @foreach($modules as $key=>$label)
                <label><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key,old('permissions',$edit?->role === $role ? $edit->permissions() : ($role === 'member' ? array_keys($modules) : ['training'])),true))>{{ $label }}</label>
            @endforeach
        </div>
    @endforeach
    <div class="form-actions"><button class="button primary">Save account</button></div>
</form></section>
<section class="panel"><div class="panel-heading"><h2>Accounts</h2></div><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr></thead><tbody>
@foreach($users as $account)<tr><td>{{ $account->name }}</td><td>{{ $account->email }}</td><td><span class="status">{{ ucfirst($account->role) }}</span></td><td><a class="link" href="{{ route('staff',['edit'=>$account->id]) }}">Edit</a></td></tr>@endforeach
</tbody></table></div></section>
@endsection
