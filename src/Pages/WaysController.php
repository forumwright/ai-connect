<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\AiConnect\SignIn\Ways;
use Illuminate\Http\JsonResponse;

/** The two documents apps read to find the sign-in. */
final class WaysController
{
    /** For our server only: another path is somebody else's, or nobody's. */
    public function place(?string $path = null): JsonResponse
    {
        abort_unless($this->ours($path), 404);

        return $this->give(Ways::aboutServer());
    }

    public function signIn(?string $path = null): JsonResponse
    {
        abort_unless($this->ours($path), 404);

        return $this->give(Ways::aboutSignIn());
    }

    private function ours(?string $path): bool
    {
        $path = trim((string) $path, '/');

        return $path === '' || in_array($path, ['openid-configuration', 'oauth-authorization-server'], true) || $path === Ways::PATH || str_ends_with($path, '/'.Ways::PATH);
    }

    /** @param array<string, mixed> $what */
    private function give(array $what): JsonResponse
    {
        return response()->json($what, 200, ['Cache-Control' => 'public, max-age=300', 'Access-Control-Allow-Origin' => '*'], JSON_UNESCAPED_SLASHES);
    }
}
