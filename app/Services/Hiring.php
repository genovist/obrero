<?php

namespace App\Services;

use App\Models\Application;
use App\Models\JobPost;
use App\Models\User;
use App\Services\Sms\Sms;

/** Applying for a job and deciding on applicants, shared by the website and the app. */
class Hiring
{
    public function __construct(private Sms $sms) {}

    /** Applying twice is fine: it stays one application. */
    public function apply(JobPost $job, User $worker): Application
    {
        abort_unless($job->takesApplications(), 404);

        $application = Application::firstOrCreate(['job_post_id' => $job->id, 'worker_id' => $worker->id]);

        if ($application->wasRecentlyCreated) {
            $this->sms->send($job->employer->phone, 'application',
                "OBREROS: May bag-o nga nag-aplay sa \"{$job->title}\". Tan-awa sa Obreros: ".route('posts.show', $job));
        }

        return $application;
    }

    /** Move an applicant to another stage. Declined workers get an SMS; the job closes by itself when every slot is filled. */
    public function setStage(Application $application, string $stage): void
    {
        $job = $application->jobPost;
        $application->update(['stage' => $stage]);

        if ($stage === 'declined') {
            $this->sms->send($application->worker->phone, 'declined',
                "OBREROS: Salamat sa pag-aplay sa \"{$job->title}\". Napuno na ini, pero may iban pa nga obra sa Obreros.");
        }

        if ($stage === 'agreed' && $job->agreedCount() >= $job->workers_needed) {
            $job->update(['status' => 'closed']);
        }
    }
}
