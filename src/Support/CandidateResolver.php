<?php

declare(strict_types=1);

namespace ParticleAcademy\LaravelJobs\Support;

use Illuminate\Http\Request;
use ParticleAcademy\LaravelJobs\Exceptions\CandidateNotResolvedException;

/**
 * The authenticated candidate, unless the host explicitly trusts input identities.
 * A fallback is an opt-in for already-authenticated internal integrations.
 */
class CandidateResolver
{
    public function resolve(Request $request): int|string
    {
        $user = $request->user();

        if ($user !== null) {
            return $user->getAuthIdentifier();
        }

        // Default FALSE. A caller-supplied identity is trusted only where the host
        // has said so in its own config.
        if ((bool) config('laravel-jobs.allow_input_user_id', false)) {
            $explicit = $request->input('user_id') ?? $request->header('X-Candidate-Id');

            if ($explicit !== null && $explicit !== '') {
                return is_numeric($explicit) ? (int) $explicit : (string) $explicit;
            }
        }

        // Says nothing about how to become someone else. The previous message —
        // "Authenticate the request or supply user_id" — told an unauthenticated
        // caller precisely how to spoof a candidate, in the response body.
        throw new CandidateNotResolvedException(
            'Unable to resolve the candidate for this request.',
        );
    }

    public function resolveOrNull(Request $request): int|string|null
    {
        try {
            return $this->resolve($request);
        } catch (CandidateNotResolvedException) {
            return null;
        }
    }
}
