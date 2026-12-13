<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PatientDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PatientDocumentController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,heic,doc,docx,txt', 'max:10240'],
        ]);

        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        $client = Client::findOrFail($validated['patient_id']);
        $facilityId = $client->facility_id;

        abort_unless(\App\Support\Tenant::mayAccess($user, $client->facility_id), 403, 'Unauthorized facility access.');

        $filePath = \App\Support\PrivateFiles::store($request->file('document'), 'patient_documents');

        PatientDocument::create([
            'facility_id' => $facilityId,
            'patient_id' => $client->id,
            'title' => $validated['title'],
            'category' => $validated['category'] ?? 'General',
            'file_path' => $filePath,
            'uploaded_by' => $user->id,
           'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return back()->with('success', 'Document uploaded successfully.');
    }

    public function download(PatientDocument $patientDocument)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');
        abort_unless(\App\Support\Tenant::mayAccess($user, $patientDocument->facility_id), 403, 'Unauthorized facility access.');

        return \App\Support\PrivateFiles::response($patientDocument->file_path, $patientDocument->title);
    }

    public function destroy(PatientDocument $patientDocument)
    {
        $user = auth()->user();
        abort_if(!$user, 403, 'Unauthorized.');

        abort_unless(\App\Support\Tenant::mayAccess($user, $patientDocument->facility_id), 403, 'Unauthorized facility access.');

        \App\Support\PrivateFiles::delete($patientDocument->file_path);

        $patientDocument->delete();

        return back()->with('success', 'Document deleted successfully.');
    }
}
