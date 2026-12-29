@extends('layout')
@section('title', 'Employee')
@section('body')
<form method="post" action="{{ route('employees.save', $e->id) }}" class="card">@csrf<div class="grid">
@foreach (['name'=>['Name','text',$e->user?->name], 'email'=>['Email','email',$e->user?->email], 'password'=>['Password (8+, blank keeps old)','password',''], 'code'=>['Employee code','text',$e->code], 'designation'=>['Designation','text',$e->designation], 'joining_date'=>['Joining date','date',$e->joining_date], 'basic'=>['Basic','number',$e->basic ?? 0], 'hra'=>['HRA','number',$e->hra ?? 0], 'allowance'=>['Allowance','number',$e->allowance ?? 0], 'professional_tax'=>['Professional tax / month','number',$e->professional_tax ?? 0], 'tds'=>['TDS / month','number',$e->tds ?? 0]] as $f => [$label, $type, $value])
<div><label>{{ $label }}</label><input name="{{ $f }}" type="{{ $type }}" step="0.01" value="{{ $type === 'password' ? '' : old($f, $value) }}"></div>
@endforeach
<div><label>Confirm password</label><input name="password_confirmation" type="password" value=""></div>
<div><label>Department</label><select name="department_id">@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $e->department_id) == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
<div><label>Company</label><select name="company_id"><option value="">None</option>@foreach ($companies as $c)<option value="{{ $c->id }}" @selected(old('company_id', $e->company_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
<div><label>Status</label><select name="active"><option value="1">Active</option><option value="0" @selected(!$e->active)>Inactive</option></select></div>
</div><p><button>Save</button></p></form>
@if ($e->exists)
<div class="card">
    <h3>Employee documents</h3>
    <form method="post" action="{{ route('employees.documents.store', $e) }}" enctype="multipart/form-data" class="row">
        @csrf
        <label>PDF or image (max 5 MB)<input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required></label>
        <button>Upload</button>
    </form>
    <table><thead><tr><th>File</th><th>Uploaded</th><th></th><th></th></tr></thead><tbody>
    @forelse ($e->documents as $document)
        <tr><td>{{ $document->original_name }}</td><td>{{ $document->created_at->format('d M Y') }}</td><td><a href="{{ route('documents.download', $document) }}">Download</a></td><td><form method="post" action="{{ route('documents.delete', $document) }}">@csrf @method('delete')<button>Delete</button></form></td></tr>
    @empty
        <tr><td colspan="4">No documents uploaded yet.</td></tr>
    @endforelse
    </tbody></table>
</div>
@endif
@endsection
