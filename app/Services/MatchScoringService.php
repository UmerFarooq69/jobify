<?php
namespace App\Services;

use App\Models\CandidateProfile;
use App\Models\JobRequisition;

class MatchScoringService
{
    public function score(CandidateProfile $candidate, JobRequisition $job): array
    {
        $jobSkills   = array_map('strtolower', $job->skills ?? []);
        $candSkills  = array_map('strtolower', $candidate->skills ?? []);

        // Build a bag-of-words from job text
        $jobText = strtolower(implode(' ', array_filter([
            $job->title, $job->summary, $job->description, $job->requirements,
            implode(' ', $job->skills ?? []),
        ])));

        // Build candidate text
        $candText = strtolower(implode(' ', array_filter([
            $candidate->headline, $candidate->summary,
            implode(' ', $candidate->skills ?? []),
            implode(' ', array_map(fn($e) => ($e['title'] ?? '') . ' ' . ($e['description'] ?? ''), $candidate->experience ?? [])),
        ])));

        // 1. Skill match (50 pts)
        $matched = [];
        $missing = [];
        foreach ($jobSkills as $skill) {
            if (in_array($skill, $candSkills) || str_contains($candText, $skill)) {
                $matched[] = $skill;
            } else {
                $missing[] = $skill;
            }
        }
        $skillScore = count($jobSkills) > 0
            ? round((count($matched) / count($jobSkills)) * 50)
            : 25;

        // 2. Title / headline relevance (20 pts)
        $titleWords   = array_filter(explode(' ', strtolower($job->title ?? '')));
        $titleMatches = 0;
        foreach ($titleWords as $word) {
            if (strlen($word) > 3 && str_contains($candText, $word)) $titleMatches++;
        }
        $titleScore = count($titleWords) > 0
            ? round(($titleMatches / count($titleWords)) * 20)
            : 0;

        // 3. Experience depth (20 pts)
        $expCount    = count($candidate->experience ?? []);
        $expScore    = min($expCount * 7, 20);

        // 4. Education (10 pts)
        $eduScore = count($candidate->education ?? []) > 0 ? 10 : 0;

        $total = min($skillScore + $titleScore + $expScore + $eduScore, 100);

        // Build strengths from matched skills
        $strengths = array_map(fn($s) => "Has skill: $s", array_slice($matched, 0, 5));
        if ($expCount > 0) $strengths[] = "$expCount work experience entr" . ($expCount > 1 ? 'ies' : 'y');

        return [
            'score'               => $total,
            'strengths'           => $strengths,
            'missing_skills'      => array_map('ucfirst', array_slice($missing, 0, 8)),
            'interview_questions' => [],
            'readiness_score'     => $total,
            'summary'             => "Keyword match score based on skills, title relevance, experience, and education.",
        ];
    }
}
