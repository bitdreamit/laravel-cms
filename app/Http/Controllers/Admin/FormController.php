<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Form;
use App\Models\Tenant\FormSubmission;
use Illuminate\Http\Request;

class FormController extends Controller
{
    public function index(Request $request)
    {
        $forms = Form::where('tenant_id', tenant('id'))->paginate(20);

        return $this->respond($request, 'admin.forms.index', [
            'forms' => $forms,
            'page-title' => 'Forms',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.forms.form', [
            'form' => null,
            'page-title' => 'Create Form',
        ]);
    }

    public function store(Request $request)
    {
        decode_request_json($request, ['fields', 'email_recipients']);
        if (is_string($request->input('email_recipients_csv'))) {
            $request->merge(['email_recipients' => array_filter(array_map('trim', explode(',', $request->input('email_recipients_csv'))))]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:200',
            'handle' => ['required', 'string', 'max:100',
                \Illuminate\Validation\Rule::unique('forms', 'handle')
                    ->where(fn ($q) => $q->where('tenant_id', tenant('id'))),
            ],
            'description' => 'nullable|string',
            'fields' => 'nullable|array',
            'email_recipients' => 'nullable|array',
            'success_message' => 'nullable|string',
            'redirect_url' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $form = Form::create(array_merge($data, [
            'tenant_id' => tenant('id'),
        ]));

        return $this->redirectOrJson(
            $request,
            'admin.forms.index',
            ['data' => $form],
            "Form \"{$form->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $form = Form::where('tenant_id', tenant('id'))->findOrFail($id);

        return $this->respond($request, 'admin.forms.form', [
            'form' => $form,
            'page-title' => "Edit: {$form->name}",
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $form = Form::where('tenant_id', tenant('id'))->findOrFail($id);
        $form->update($request->all());

        return $this->afterMutation(
            $request,
            'admin.forms.index',
            ['data' => $form],
            "Form \"{$form->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $form = Form::where('tenant_id', tenant('id'))->findOrFail($id);
        $name = $form->name;
        $form->delete();

        return $this->afterMutation(
            $request,
            'admin.forms.index',
            ['deleted' => true],
            "Form \"{$name}\" deleted."
        );
    }

    public function submissions(Request $request, string $id)
    {
        $form = Form::where('tenant_id', tenant('id'))->findOrFail($id);

        $submissions = FormSubmission::where('tenant_id', tenant('id'))
            ->where('form_id', $form->id)
            ->when($request->input('qualified_only'), fn($q) => $q->where('is_qualified', true))
            ->orderByDesc('submitted_at')
            ->paginate(20);

        return $this->respond($request, 'admin.forms.submissions', [
            'form' => $form,
            'submissions' => $submissions,
            'page-title' => "Submissions: {$form->name}",
        ]);
    }

    public function showSubmission(Request $request, string $id, string $submissionId)
    {
        $submission = FormSubmission::where('tenant_id', tenant('id'))
            ->where('form_id', $id)
            ->where('id', $submissionId)
            ->firstOrFail();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($submission);
        }

        $form = Form::where('tenant_id', tenant('id'))->findOrFail($id);

        return response()->view('admin.forms.submission-show', [
            'form' => $form,
            'submission' => $submission,
            'page-title' => "Submission {$submission->id}",
        ]);
    }

    public function assignSubmission(Request $request, string $id, string $submissionId)
    {
        $submission = FormSubmission::where('tenant_id', tenant('id'))
            ->where('form_id', $id)
            ->where('id', $submissionId)
            ->firstOrFail();

        $data = $request->validate(['assigned_to' => 'required|uuid']);
        $submission->update([
            'assigned_to' => $data['assigned_to'],
            'assigned_at' => now(),
        ]);

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($submission);
        }

        return redirect()->route('admin.forms.submissions.show', [$id, $submissionId])
            ->with('success', 'Submission assigned.');
    }
}
