<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function index(Request $request): View
    {
        $type = EmploymentType::tryFrom((string) $request->query('type'));

        $jobs = JobPosting::approved()->open()
            ->with('user')
            ->when($type, fn ($q) => $q->where('employment_type', $type))
            ->search($request->query('q'))
            ->orderBy('deadline')
            ->paginate(15)
            ->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'type' => $type,
            'q' => $request->query('q'),
            'mine' => $request->user()->jobPostings()
                ->where(fn ($q) => $q->where('status', '!=', ApprovalStatus::Approved)->orWhereDate('deadline', '<', today()))
                ->latest()->limit(5)->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', JobPosting::class);

        return view('jobs.form', ['job' => new JobPosting(['deadline' => today()->addMonth()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', JobPosting::class);

        $job = new JobPosting($this->validated($request));
        $job->user()->associate($request->user());
        $job->status = $request->user()->isAdmin() ? ApprovalStatus::Approved : ApprovalStatus::Pending;
        $job->save();

        return redirect()->route('jobs.show', $job)->with('status', $job->isApproved()
            ? 'Job published.'
            : 'Job submitted. It is visible only to you until an admin approves it.');
    }

    public function show(JobPosting $job): View
    {
        Gate::authorize('view', $job);

        return view('jobs.show', ['job' => $job->load('user')]);
    }

    public function edit(JobPosting $job): View
    {
        Gate::authorize('update', $job);

        return view('jobs.form', ['job' => $job]);
    }

    public function update(Request $request, JobPosting $job): RedirectResponse
    {
        Gate::authorize('update', $job);

        $job->fill($this->validated($request));

        // An edited post goes back to review unless an admin edits it.
        if (! $request->user()->isAdmin()) {
            $job->status = ApprovalStatus::Pending;
        }

        $job->save();

        return redirect()->route('jobs.show', $job)->with('status', $job->isApproved()
            ? 'Job updated.'
            : 'Job updated and sent back for admin review.');
    }

    public function destroy(JobPosting $job): RedirectResponse
    {
        Gate::authorize('delete', $job);
        $job->delete();

        return redirect()->route('jobs.index')->with('status', 'Job post deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'description' => ['required', 'string', 'max:10000'],
            'apply_url' => ['nullable', 'url:http,https', 'max:255', 'required_without:apply_email'],
            'apply_email' => ['nullable', 'email', 'max:255'],
            'deadline' => ['required', 'date', 'after_or_equal:today', 'before:'.today()->addMonths(6)->toDateString()],
        ], [
            'apply_url.required_without' => 'Give an application link or an email address.',
        ]);
    }
}
