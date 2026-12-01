<?php
namespace App\Http\Controllers\Jobify;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationUser;
use App\Models\JobRequisition;
use App\Models\CandidateApplication;
use App\Models\Department;
use App\Models\PipelineStage;
use App\Models\PipelineAutomation;
use App\Mail\CandidateStageChangedMail;
use App\Mail\TeamStageNotificationMail;
use App\Services\JobAiService;
use App\Services\MatchScoringService;
use App\Models\EmployerMessage;
use App\Models\CandidateProfile;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

class CompanyController extends Controller
{
    // Company Setup
    public function setup() {
        return Inertia::render('Jobify/Company/Setup');
    }

    public function store(Request $request) {
        $request->validate([
            'name'                  => 'required|string|max:255',
            'industry'              => 'required',
            'password'              => 'required|string|min:8|confirmed',
        ]);
        $slug = Str::slug($request->name) . '-' . Str::random(4);
        $org  = Organization::create([
            'name'     => $request->name,
            'slug'     => $slug,
            'industry' => $request->industry,
            'city'     => $request->city,
            'country'  => $request->country ?? 'QA',
            'website'  => $request->website,
            'size'     => $request->size,
        ]);
        OrganizationUser::create(['user_id' => auth()->id(), 'organization_id' => $org->id, 'role' => 'admin']);
        auth()->user()->update([
            'role_type' => 'company_admin',
            'password'  => bcrypt($request->password),
        ]);
        return redirect()->route('employer.dashboard')->with('success','Company created!');
    }

    // Company Dashboard
    public function dashboard() {
        $org    = $this->getOrg();
        $jobIds = $org->jobRequisitions()->pluck('id');

        $activeJobsCount   = $org->jobRequisitions()->where('status','active')->count();
        $applicationsCount = CandidateApplication::whereIn('job_requisition_id', $jobIds)->count();
        $needsReviewCount  = CandidateApplication::whereIn('job_requisition_id', $jobIds)->where('status','applied')->count();

        // Applicants by job (top 6 active jobs)
        $applicantsByJob = $org->jobRequisitions()
            ->where('status','active')
            ->withCount('applications')
            ->latest()->take(6)->get()
            ->map(fn($j) => ['title' => $j->title, 'count' => $j->applications_count]);

        // Stage distribution across all active jobs
        $activeJobIds = $org->jobRequisitions()->where('status','active')->pluck('id');
        $stageRows = PipelineStage::whereIn('job_requisition_id', $activeJobIds)
            ->withCount(['applications' => fn($q) => $q->whereIn('job_requisition_id', $activeJobIds)])
            ->orderBy('order')->get();
        $totalInStages = $stageRows->sum('applications_count');
        $stageDistribution = $stageRows->map(fn($s) => [
            'name'  => $s->name,
            'count' => $s->applications_count,
            'pct'   => $totalInStages > 0 ? round(($s->applications_count / $totalInStages) * 100) : 0,
        ])->filter(fn($s) => $s['count'] > 0)->values();

        // Pipeline totals per stage name (aggregate)
        $pipelineStages = $stageDistribution;

        // Recent jobs with applicant count
        $recentJobs = $org->jobRequisitions()
            ->withCount(['applications','applications as needs_review_count' => fn($q) => $q->where('status','applied')])
            ->latest()->take(6)->get();

        // Recent applications
        $recentApplications = CandidateApplication::whereIn('job_requisition_id', $jobIds)
            ->with(['candidate.user','job'])
            ->latest()->take(6)->get()
            ->map(fn($a) => [
                'id'             => $a->id,
                'candidate_name' => trim(($a->candidate?->user?->first_name ?? $a->candidate?->user?->name ?? '') . ' ' . ($a->candidate?->user?->last_name ?? '')),
                'job_title'      => $a->job?->title,
                'applied_at'     => $a->created_at?->diffForHumans(),
            ]);

        return Inertia::render('Jobify/Company/Dashboard', compact(
            'org','activeJobsCount','applicationsCount','needsReviewCount',
            'applicantsByJob','stageDistribution','pipelineStages',
            'recentJobs','recentApplications'
        ));
    }

    // Jobs
    public function jobIndex() {
        $org  = $this->getOrg();
        $jobs = $org->jobRequisitions()->withCount('applications')->latest()->paginate(20);
        return Inertia::render('Jobify/Company/Jobs/Index', ['org' => $org, 'jobs' => $jobs]);
    }

    public function jobCreate() {
        $org         = $this->getOrg();
        $departments = $org->departments()->get();
        $jobTypes    = \App\Models\JobTaxonomy::active()->type('job_type')->get();
        $functions   = \App\Models\JobTaxonomy::active()->type('job_functionality')->get();
        return Inertia::render('Jobify/Company/Jobs/Create', compact('org','departments','jobTypes','functions'));
    }

    public function jobAiDraft(Request $request, JobAiService $ai) {
        $org    = $this->getOrg();
        $result = $ai->draftJob($request->prompt, $org->name);
        \Log::info('AI draft result: ' . json_encode($result));
        return response()->json($result ?: ['error' => 'AI returned no data']);
    }

    public function jobStore(Request $request) {
        $org = $this->getOrg();
        $job = $org->jobRequisitions()->create(array_merge(
            $request->only(['title','summary','description','requirements','skills','screening_questions','salary_min','salary_max','currency','location','employment_type','visa_sponsorship','local_hire','urgent_hire','is_confidential','department_id','job_type_id','job_function_id','expires_at']),
            ['uuid' => Str::uuid(), 'status' => 'active', 'moderation_status' => 'approved']
        ));
        // Create default pipeline stages
        foreach (['Application Review','Phone Screen','Interview','Offer'] as $i => $name) {
            $job->pipelineStages()->create(['name' => $name, 'order' => $i]);
        }
        return redirect()->route('employer.jobs.show', $job->id)->with('success','Job created.');
    }

    public function jobShow(JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $job->load(['pipelineStages.applications.candidate.user','department','jobType','jobFunction']);
        return Inertia::render('Jobify/Company/Jobs/Show', ['org' => $org, 'job' => $job]);
    }

    public function jobEdit(JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $departments = $org->departments()->get();
        $jobTypes    = \App\Models\JobTaxonomy::active()->type('job_type')->get();
        $functions   = \App\Models\JobTaxonomy::active()->type('job_functionality')->get();
        return Inertia::render('Jobify/Company/Jobs/Edit', compact('job','org','departments','jobTypes','functions'));
    }

    public function jobUpdate(Request $request, JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $job->update($request->only(['title','summary','description','requirements','skills','salary_min','salary_max','currency','location','employment_type','visa_sponsorship','department_id','expires_at']));
        return back()->with('success','Job updated.');
    }

    public function jobPublish(JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $job->update(['status' => $job->status === 'active' ? 'paused' : 'active']);
        return back()->with('success','Job status updated.');
    }

    public function jobDestroy(JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $job->delete();
        return redirect()->route('employer.jobs')->with('success','Job deleted.');
    }

    // Applications
    public function applications(Request $request) {
        $org = $this->getOrg();
        $jobUuid     = $request->input('job', 'all');
        $stageFilter = $request->input('stage', 'all');
        $search      = $request->input('search');

        $jobs = $org->jobRequisitions()
            ->withCount('applications as count')
            ->latest()->get(['id','uuid','title','employment_type','location','salary_min','salary_max','created_at']);

        $selectedJob = ($jobUuid && $jobUuid !== 'all') ? $jobs->firstWhere('uuid', $jobUuid) : null;

        $stages = $selectedJob
            ? $selectedJob->pipelineStages()->orderBy('order')->get()
            : collect();

        $baseJobIds = $selectedJob
            ? [$selectedJob->id]
            : $org->jobRequisitions()->pluck('id')->toArray();

        $query = CandidateApplication::with(['candidate.user','candidate.resumes','job','pipelineStage'])
            ->whereIn('job_requisition_id', $baseJobIds);

        if ($search) {
            $query->whereHas('candidate.user', fn($q) =>
                $q->where('name','like',"%$search%")->orWhere('email','like',"%$search%")
            );
        }

        if ($stageFilter && $stageFilter !== 'all') {
            if ($stageFilter === 'unassigned') {
                $query->whereNull('pipeline_stage_id');
            } else {
                $query->where('pipeline_stage_id', $stageFilter);
            }
        }

        $baseCount   = CandidateApplication::whereIn('job_requisition_id', $baseJobIds);
        $stageCounts = [
            'all'        => (clone $baseCount)->count(),
            'unassigned' => (clone $baseCount)->whereNull('pipeline_stage_id')->count(),
        ];
        foreach ($stages as $stage) {
            $stageCounts[$stage->id] = (clone $baseCount)->where('pipeline_stage_id', $stage->id)->count();
        }

        $applications = $query->latest()->paginate(20)->withQueryString();

        return Inertia::render('Jobify/Company/Applications/Index', [
            'org'          => $org,
            'jobs'         => $jobs,
            'selectedJob'  => $selectedJob,
            'stages'       => $stages,
            'stageCounts'  => $stageCounts,
            'applications' => $applications,
            'filters'      => $request->only(['job','stage','search']),
        ]);
    }

    public function reviewApplication(CandidateApplication $application) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$application->job_requisition_id)->exists(), 403);
        $application->load(['candidate.user','candidate.resumes','job','pipelineStage']);
        $stages = $application->job->pipelineStages()->orderBy('order')->get();
        return Inertia::render('Jobify/Company/Applications/Review', [
            'application' => $application,
            'stages'      => $stages,
            'org'         => $org,
        ]);
    }

    public function moveStage(Request $request, CandidateApplication $application) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$application->job_requisition_id)->exists(), 403);
        $application->update(['pipeline_stage_id' => $request->stage_id, 'stage_entered_at' => now()]);

        // Fire automations for the new stage
        if ($request->stage_id) {
            $stage = PipelineStage::find($request->stage_id);
            if ($stage) {
                $this->dispatchAutomations($application->fresh(['candidate.user','job.organization.users']), $stage);
            }
        }

        return back()->with('success','Application moved.');
    }

    private function dispatchAutomations(CandidateApplication $application, PipelineStage $stage): void {
        $automations = PipelineAutomation::where('stage_id', $stage->id)->where('is_active', true)->get();
        if ($automations->isEmpty()) return;

        $candidateEmail  = $application->candidate?->user?->email;
        $candidateName   = $application->candidate?->user?->first_name ?? 'there';
        $jobTitle        = $application->job?->title ?? 'your application';
        $orgName         = $application->job?->organization?->name ?? 'Jobify';
        $orgEmails       = $application->job?->organization?->users()->pluck('email')->filter()->values()->all() ?? [];
        $brevoKey        = env('BREVO_API_KEY');

        foreach ($automations as $automation) {
            try {
                $config = $automation->action_config ?? [];

                if (in_array($automation->action_type, ['send_email','schedule_interview','request_assessment']) && $candidateEmail) {
                    $subject = !empty($config['subject'])
                        ? str_replace(['{{job_title}}','{{stage_name}}'], [$jobTitle, $stage->name], $config['subject'])
                        : match($automation->action_type) {
                            'schedule_interview' => "Interview Invitation — {$jobTitle}",
                            'request_assessment' => "Assessment Request — {$jobTitle}",
                            default              => "Application Update — {$jobTitle}",
                        };

                    $customBody = !empty($config['body']) ? "<div style='background:#F9FAFB;border-left:3px solid #38009A;padding:14px 18px;border-radius:0 8px 8px 0;color:#374151;font-size:14px;line-height:1.6;margin:20px 0'>" . e($config['body']) . "</div>" : match($automation->action_type) {
                        'schedule_interview' => "<p>Our team will be in touch shortly with interview details. Please keep an eye on your inbox.</p>",
                        'request_assessment' => "<p>As part of the next step, we'd like you to complete an assessment. Our team will send you the details shortly.</p>",
                        default              => "<p>We appreciate your patience and will keep you informed of any further updates.</p>",
                    };

                    $html = "<!DOCTYPE html><html><head><meta charset='utf-8'><style>body{font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:0}.container{max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08)}.header{background:linear-gradient(135deg,#38009A,#9E0059);padding:32px 36px}.header h1{color:#fff;margin:0;font-size:20px;font-weight:700}.header p{color:rgba(255,255,255,.7);margin:6px 0 0;font-size:14px}.body{padding:32px 36px}.stage-badge{display:inline-block;background:#EBE6F5;color:#38009A;padding:4px 14px;border-radius:999px;font-size:13px;font-weight:600;margin:0 0 20px}.footer{padding:20px 36px;border-top:1px solid #E5E7EB;color:#9CA3AF;font-size:12px}</style></head><body><div class='container'><div class='header'><h1>Application Update</h1><p>{$orgName}</p></div><div class='body'><div class='stage-badge'>{$stage->name}</div><p>Hi {$candidateName},</p><p>Your application for <strong>{$jobTitle}</strong> has been updated. You have progressed to the <strong>{$stage->name}</strong> stage.</p>{$customBody}</div><div class='footer'>This email was sent automatically by the Jobify hiring platform.</div></div></body></html>";

                    if ($brevoKey) {
                        \Illuminate\Support\Facades\Http::withHeaders(['api-key' => $brevoKey])
                            ->post('https://api.brevo.com/v3/smtp/email', [
                                'sender'      => ['name' => 'Jobify', 'email' => 'umer99976@gmail.com'],
                                'to'          => [['email' => $candidateEmail]],
                                'subject'     => $subject,
                                'htmlContent' => $html,
                            ]);
                    }
                } elseif ($automation->action_type === 'notify_team' && $orgEmails) {
                    $subject = "Pipeline Update: {$candidateName} moved to {$stage->name} — {$jobTitle}";
                    $html = "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;background:#f4f4f4;padding:40px 0'><div style='max-width:560px;margin:0 auto;background:#fff;border-radius:12px;padding:32px 36px;box-shadow:0 2px 8px rgba(0,0,0,.08)'><h2 style='color:#38009A;margin-top:0'>Pipeline Stage Update</h2><p><strong>{$candidateName}</strong> has been moved to the <strong>{$stage->name}</strong> stage for <strong>{$jobTitle}</strong>.</p>" . (!empty($config['body']) ? "<p>" . e($config['body']) . "</p>" : "") . "<p style='color:#9CA3AF;font-size:12px'>Jobify hiring platform</p></div></body></html>";

                    if ($brevoKey) {
                        foreach ($orgEmails as $email) {
                            \Illuminate\Support\Facades\Http::withHeaders(['api-key' => $brevoKey])
                                ->post('https://api.brevo.com/v3/smtp/email', [
                                    'sender'      => ['name' => 'Jobify', 'email' => 'umer99976@gmail.com'],
                                    'to'          => [['email' => $email]],
                                    'subject'     => $subject,
                                    'htmlContent' => $html,
                                ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Automation mail failed for automation {$automation->id}: " . $e->getMessage());
            }
        }
    }

    // Automations
    public function automations(JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $stages      = $job->pipelineStages()->orderBy('order')->get();
        $automations = $job->automations()->with('stage')->get();
        return Inertia::render('Jobify/Company/Jobs/Automations', compact('org','job','stages','automations'));
    }

    public function storeAutomation(Request $request, JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        $data = $request->validate([
            'stage_id'    => 'required|integer|exists:pipeline_stages,id',
            'action_type' => 'required|in:send_email,notify_team,request_assessment,schedule_interview',
            'action_config' => 'nullable',
        ]);
        $rawConfig    = $data['action_config'] ?? null;
        $actionConfig = is_array($rawConfig) ? $rawConfig : (is_string($rawConfig) && $rawConfig !== '' ? ['notes' => $rawConfig] : null);
        $job->automations()->create([
            'stage_id'      => $data['stage_id'],
            'trigger_event' => 'stage_entered',
            'action_type'   => $data['action_type'],
            'action_config' => $actionConfig,
            'is_active'     => true,
        ]);
        return back()->with('success','Automation created.');
    }

    public function toggleAutomation(PipelineAutomation $automation) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$automation->job_requisition_id)->exists(), 403);
        $automation->update(['is_active' => !$automation->is_active]);
        return back();
    }

    public function destroyAutomation(PipelineAutomation $automation) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$automation->job_requisition_id)->exists(), 403);
        $automation->delete();
        return back()->with('success','Automation removed.');
    }

    public function saveNote(Request $request, CandidateApplication $application) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$application->job_requisition_id)->exists(), 403);
        $application->update(['note' => $request->note, 'screening_rating' => $request->rating]);
        return back()->with('success','Note saved.');
    }

    public function rejectApplication(CandidateApplication $application) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id',$application->job_requisition_id)->exists(), 403);
        $application->update(['status' => 'rejected']);
        return back()->with('success','Application rejected.');
    }

    // Profile
    public function profile() {
        $org = $this->getOrg();
        return Inertia::render('Jobify/Company/Profile', ['org' => $org]);
    }

    public function updateProfile(Request $request) {
        $org = $this->getOrg();
        $org->update($request->only(['name','industry','size','city','country','website','description','phone','email']));
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('org-logos','public');
            $org->update(['logo' => $path]);
        }
        return back()->with('success','Profile updated.');
    }

    // Departments
    public function departments() {
        $org = $this->getOrg();
        return Inertia::render('Jobify/Company/Departments', ['org' => $org, 'departments' => $org->departments]);
    }

    public function storeDepartment(Request $request) {
        $org = $this->getOrg();
        $org->departments()->create(['name' => $request->name]);
        return back()->with('success','Department added.');
    }

    public function destroyDepartment(Department $dept) {
        $org = $this->getOrg();
        abort_if($dept->organization_id !== $org->id, 403);
        $dept->delete();
        return back()->with('success','Department removed.');
    }

    // Team
    public function team() {
        $org  = $this->getOrg();
        $team = $org->organizationUsers()->with('user')->get();
        return Inertia::render('Jobify/Company/Team', ['org' => $org, 'team' => $team]);
    }

    // Pipeline stages
    public function pipelineStages(Request $request, JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);
        if ($request->isMethod('post')) {
            $job->pipelineStages()->create(['name' => $request->name, 'order' => $job->pipelineStages()->count()]);
            return back()->with('success','Stage added.');
        }
        if ($request->isMethod('put')) {
            $stage = PipelineStage::findOrFail($request->stage_id);
            $stage->update(['name' => $request->name]);
            return back()->with('success','Stage updated.');
        }
        if ($request->isMethod('delete')) {
            PipelineStage::findOrFail($request->stage_id)->delete();
            return back()->with('success','Stage removed.');
        }
    }

    public function updateStage(Request $request, PipelineStage $stage) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id', $stage->job_requisition_id)->exists(), 403);
        $stage->update(['name' => $request->name]);
        return back()->with('success', 'Stage renamed.');
    }

    public function destroyStage(PipelineStage $stage) {
        $org = $this->getOrg();
        abort_if(!$org->jobRequisitions()->where('id', $stage->job_requisition_id)->exists(), 403);
        abort_if($stage->applications()->count() > 0, 422, 'Stage is not empty.');
        $stage->delete();
        return back()->with('success', 'Stage deleted.');
    }

    // AI Ranking
    public function aiRank(Request $request, JobAiService $ai, JobRequisition $job) {
        $org = $this->getOrg();
        abort_if($job->organization_id !== $org->id, 403);

        $scorer       = app(MatchScoringService::class);
        $applications = $job->applications()->with('candidate')->get();
        $rankings     = [];

        foreach ($applications as $application) {
            if (!$application->candidate) continue;
            $result = $scorer->score($application->candidate, $job);
            $application->update([
                'match_score'  => $result['score'],
                'match_report' => $result,
            ]);
            $rankings[] = [
                'candidate_id'   => $application->id,
                'score'          => $result['score'],
                'matched_skills' => $result['strengths'] ?? [],
                'missing_skills' => $result['missing_skills'] ?? [],
            ];
        }

        return response()->json(['rankings' => $rankings]);
    }

    public function candidates(Request $request) {
        $org = $this->getOrg();
        $q = $request->input('q');
        $candidates = CandidateProfile::with('user')
            ->when($q, function($query) use ($q) {
                $query->where(function($sub) use ($q) {
                    $sub->whereHas('user', fn($u) => $u->where('first_name','like',"%{$q}%")
                            ->orWhere('last_name','like',"%{$q}%")
                            ->orWhere('email','like',"%{$q}%"))
                        ->orWhere('headline','like',"%{$q}%")
                        ->orWhereJsonContains('skills', $q);
                });
            })
            ->where('onboarding_completed', true)
            ->latest()->paginate(20)->withQueryString();

        $jobs = $org->jobRequisitions()->where('status','active')->get(['id','title']);
        $stages = PipelineStage::whereIn('job_requisition_id', $jobs->pluck('id'))->get(['id','name','job_requisition_id']);

        return Inertia::render('Jobify/Company/Candidates', [
            'candidates' => $candidates,
            'filters'    => ['q' => $q],
            'jobs'       => $jobs,
            'stages'     => $stages,
        ]);
    }

    public function addCandidateToPipeline(Request $request) {
        $org     = $this->getOrg();
        $job     = JobRequisition::where('id', $request->job_id)->where('organization_id', $org->id)->firstOrFail();
        $profile = CandidateProfile::findOrFail($request->candidate_profile_id);
        $stage   = PipelineStage::where('id', $request->stage_id)->where('job_requisition_id', $job->id)->firstOrFail();

        if ($job->applications()->where('candidate_profile_id', $profile->id)->exists()) {
            return back()->with('error', 'Candidate already in pipeline for this job.');
        }

        $job->applications()->create([
            'uuid'                 => (string)\Illuminate\Support\Str::uuid(),
            'candidate_profile_id' => $profile->id,
            'pipeline_stage_id'    => $stage->id,
            'status'               => 'applied',
            'source'               => 'employer_added',
            'applied_at'           => now(),
            'stage_entered_at'     => now(),
        ]);

        return back()->with('success', 'Candidate added to pipeline.');
    }

    public function messages(Request $request) {
        $org = $this->getOrg();
        $candidateId = $request->input('candidate');

        try {
            $threads = EmployerMessage::where('organization_id', $org->id)
                ->with('candidate.user')
                ->selectRaw('candidate_profile_id, MAX(created_at) as last_at, COUNT(*) as msg_count')
                ->groupBy('candidate_profile_id')
                ->orderByDesc('last_at')
                ->get();
        } catch (\Throwable $e) {
            $threads = collect();
        }

        $activeThread = null;
        $threadMessages = [];
        if ($candidateId) {
            $activeThread = CandidateProfile::with('user')->find($candidateId);
            $threadMessages = EmployerMessage::where('organization_id', $org->id)
                ->where('candidate_profile_id', $candidateId)
                ->orderBy('created_at')
                ->get();
            EmployerMessage::where('organization_id', $org->id)
                ->where('candidate_profile_id', $candidateId)
                ->whereNull('read_at')
                ->where('sender_type', 'candidate')
                ->update(['read_at' => now()]);
        }

        return Inertia::render('Jobify/Company/Messages', [
            'threads'        => $threads,
            'activeThread'   => $activeThread,
            'threadMessages' => $threadMessages,
            'selectedId'     => $candidateId ? (int)$candidateId : null,
        ]);
    }

    public function sendMessage(Request $request) {
        $request->validate(['body' => 'required|string|max:2000', 'candidate_profile_id' => 'required|integer']);
        $org = $this->getOrg();
        EmployerMessage::create([
            'organization_id'      => $org->id,
            'candidate_profile_id' => $request->candidate_profile_id,
            'sender_type'          => 'employer',
            'body'                 => $request->body,
        ]);
        return back()->with('success', 'Message sent.');
    }

    protected function getOrg(): Organization {
        return auth()->user()->organizations()->firstOrFail();
    }
}
