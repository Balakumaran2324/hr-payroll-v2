<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class EmployeeDocumentController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile');

        return view('my-documents', [
            'documents' => $employee->documents()->latest()->paginate(15),
        ]);
    }

    public function store(Request $request, Employee $employee)
    {
        $user = $request->user();
        abort_unless(
            $user->isHr() || $user->employee?->id === $employee->id,
            403
        );

        $data = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $data['document'];
        $path = $file->store('employee-documents');
        if (!is_string($path) || $path === '') {
            throw new \RuntimeException('The uploaded document could not be stored.');
        }

        try {
            $employee->documents()->create([
                'uploaded_by' => $request->user()->id,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        } catch (\Throwable $e) {
            if (!Storage::delete($path)) {
                Log::error('Failed to clean up employee document after database error', ['path' => $path]);
            }
            throw $e;
        }

        return back()->with('ok', 'Employee document uploaded');
    }

    public function storeMine(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile');

        return $this->store($request, $employee);
    }

    public function download(Request $request, EmployeeDocument $document)
    {
        $this->authorizeDocumentAccess($request, $document);

        abort_unless(Storage::exists($document->path), 404, 'Document file not found');

        return Storage::download($document->path, $document->original_name);
    }

    public function destroy(Request $request, EmployeeDocument $document)
    {
        abort_unless($request->user()->isHr(), 403);

        $path = $document->path;
        if (Storage::exists($path) && !Storage::delete($path)) {
            throw new \RuntimeException('The document file could not be deleted.');
        }
        $document->delete();

        return back()->with('ok', 'Employee document deleted');
    }

    private function authorizeDocumentAccess(Request $request, EmployeeDocument $document): void
    {
        $user = $request->user();
        abort_unless(
            $user->isHr() || $user->employee?->id === $document->employee_id,
            403
        );
    }
}
