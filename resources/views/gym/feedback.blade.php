@if(session('notice'))<div class="notice" role="status">{{ session('notice') }}</div>@endif
@if(session('failure'))<div class="notice error" role="alert">{{ session('failure') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
