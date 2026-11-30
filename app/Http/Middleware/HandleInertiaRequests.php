<?php

namespace App\Http\Middleware;

use App\Models\JobRequisition;
use App\Models\Organization;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user()?->load('candidateProfile'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
            'org' => function () use ($request) {
                $user = $request->user();
                if (!$user || !in_array($user->role_type, ['company_admin','company_hiring_manager','company_recruiter','company_viewer'])) return null;
                return $user->organizations()->first(['id','name','industry','logo','verified','city','country','website']);
            },
            'suggestedJobs' => function () use ($request) {
                $user = $request->user();
                if (!$user || in_array($user->role_type, ['company_admin','company_hiring_manager','company_recruiter','company_viewer','platform_admin'])) return [];
                return JobRequisition::where('status','active')->where('moderation_status','approved')
                    ->latest()->limit(4)->get(['id','uuid','title','location','employment_type','organization_id'])
                    ->map(fn($j) => ['uuid' => $j->uuid, 'title' => $j->title, 'location' => $j->location, 'type' => $j->employment_type]);
            },
        ]);
    }
}
