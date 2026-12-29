@extends('layout')
@section('title', 'My documents')
@section('body')
<div class="card">
    <form method="post" action="{{ route('my-documents.upload') }}" enctype="multipart/form-data" class="row">
        @csrf
        <label>Upload PDF or image (max 5 MB)
            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
        </label>
        <button>Upload document</button>
    </form>
</div>
<div class="card">
    <table><thead><tr><th>Document</th><th>Type</th><th>Uploaded</th><th></th></tr></thead><tbody>
    @forelse ($documents as $document)
        <tr><td>{{ $document->original_name }}</td><td>{{ strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)) }}</td><td>{{ $document->created_at->format('d M Y') }}</td><td><a href="{{ route('documents.download', $document) }}">Download</a></td></tr>
    @empty
        <tr><td colspan="4">No documents uploaded yet.</td></tr>
    @endforelse
    </tbody></table>
    {{ $documents->links() }}
</div>
@endsection
