<?php

declare(strict_types=1);

namespace ParticleAcademy\LaravelJobs\Tests\Feature;

use Illuminate\Http\Request;
use ParticleAcademy\LaravelJobs\Exceptions\CandidateNotResolvedException;
use ParticleAcademy\LaravelJobs\Support\CandidateResolver;
use ParticleAcademy\LaravelJobs\Support\EmployerGate;
use ParticleAcademy\LaravelJobs\Tests\Fixtures\TestEmployer;
use ParticleAcademy\LaravelJobs\Tests\Fixtures\TestUser;
use ParticleAcademy\LaravelJobs\Tests\TestCase;

final class MaintenanceSecurityTest extends TestCase
{
    public function test_anonymous_query_identity_is_refused(): void
    {
        $this->getJson('/api/jobs/my-applications?user_id=7')->assertStatus(401);
    }

    public function test_anonymous_header_identity_is_refused(): void
    {
        $this->getJson('/api/jobs/my-applications', ['X-Candidate-Id' => '7'])->assertStatus(401);
    }

    public function test_anonymous_body_identity_is_refused(): void
    {
        $request = Request::create('/', 'POST', ['user_id' => 7]);
        $this->expectException(CandidateNotResolvedException::class);
        (new CandidateResolver)->resolve($request);
    }

    public function test_explicit_internal_identity_opt_in_still_works(): void
    {
        config()->set('laravel-jobs.allow_input_user_id', true);
        $this->assertSame(7, (new CandidateResolver)->resolve(Request::create('/', 'POST', ['user_id' => 7])));
    }

    public function test_authenticated_identity_wins_over_input(): void
    {
        $user = TestUser::query()->create(['name' => 'Example', 'email' => 'example@example.test']);
        $request = Request::create('/', 'POST', ['user_id' => 999]);
        $request->setUserResolver(fn () => $user);
        $this->assertSame($user->getAuthIdentifier(), (new CandidateResolver)->resolve($request));
    }

    public function test_anonymous_error_does_not_recommend_an_input_identity(): void
    {
        $response = $this->getJson('/api/jobs/my-applications')->assertStatus(401);
        $this->assertStringNotContainsString('supply user_id', $response->json('message'));
    }

    public function test_a_pending_employer_with_unloaded_status_is_denied(): void
    {
        config()->set('laravel-jobs.employer_gate.column', 'status');
        config()->set('laravel-jobs.employer_gate.approved', 'approved');
        $employer = TestEmployer::query()->create(['name' => 'Example', 'status' => 'pending']);
        $narrow = TestEmployer::query()->select(['id', 'name'])->findOrFail($employer->id);
        $this->assertArrayNotHasKey('status', $narrow->getAttributes());
        $this->assertFalse((new EmployerGate)->allowsPublishing($narrow));
    }

    public function test_an_approved_employer_with_unloaded_status_stays_allowed(): void
    {
        config()->set('laravel-jobs.employer_gate.column', 'status');
        config()->set('laravel-jobs.employer_gate.approved', 'approved');
        $employer = TestEmployer::query()->create(['name' => 'Example', 'status' => 'approved']);
        $narrow = TestEmployer::query()->select(['id', 'name'])->findOrFail($employer->id);
        $this->assertTrue((new EmployerGate)->allowsPublishing($narrow));
    }

    public function test_an_unsaved_employer_with_unloaded_status_cannot_publish(): void
    {
        config()->set('laravel-jobs.employer_gate.column', 'status');
        $this->assertFalse((new EmployerGate)->allowsPublishing(new TestEmployer));
    }

    public function test_an_explicitly_disabled_gate_stays_disabled(): void
    {
        config()->set('laravel-jobs.employer_gate.column', null);
        $this->assertTrue((new EmployerGate)->allowsPublishing(null));
    }
}
