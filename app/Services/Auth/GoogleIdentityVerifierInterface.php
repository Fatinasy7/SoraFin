<?php

namespace App\Services\Auth;

interface GoogleIdentityVerifierInterface
{
    /**
     * @throws InvalidGoogleCredential
     * @throws GoogleVerificationUnavailable
     */
    public function verify(string $credential): GoogleIdentity;
}
