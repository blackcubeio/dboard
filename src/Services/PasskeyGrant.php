<?php

declare(strict_types=1);

/**
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */

namespace Blackcube\Dboard\Services;

use Blackcube\Dboard\Models\Administrator;
use OAuth2\GrantType\GrantTypeInterface;
use OAuth2\RequestInterface;
use OAuth2\ResponseInterface;
use OAuth2\ResponseType\AccessTokenInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * OAuth2 passkey grant: the body carries the challenge and the credential the browser signed
 * (@blackcube/aurelia-webauthn), the ceremonies of blackcube/webauthn verify them, and the administrator who owns
 * the passkey must be active. One refusal message whatever the reason: the reason goes to the log of the ceremonies.
 *
 * @copyright 2010-2026 Blackcube - Philippe Gaultier
 * @license https://www.blackcube.io/license
 * @link https://www.blackcube.io
 */
class PasskeyGrant implements GrantTypeInterface
{
    private ?array $userInfo = null;

    public function __construct(
        private readonly PasskeyCeremonies $passkeyCeremonies,
        private readonly ?ServerRequestInterface $serverRequest = null,
    ) {
    }

    public function getQueryStringIdentifier(): string
    {
        return 'passkey';
    }

    public function validateRequest(RequestInterface $request, ResponseInterface $oauth2Response): bool
    {
        $isValid = false;
        $administrator = null;
        $passkey = $this->passkeyCeremonies->verify([
            'challenge' => $request->request('challenge'),
            'credential' => $request->request('credential'),
        ], $this->serverRequest);

        if ($passkey !== null) {
            $administrator = Administrator::query()
                ->active()
                ->andWhere([
                    'id' => $passkey->getOwnerId(),
                ])
                ->one();
        }

        if ($administrator === null) {
            $oauth2Response->setError(401, 'invalid_grant', 'Passkey refused');
        } else {
            $this->userInfo = [
                'user_id' => $administrator->getId(),
                'scope' => null,
            ];
            $isValid = true;
        }

        return $isValid;
    }

    public function getClientId(): ?string
    {
        return null;
    }

    public function getUserId(): ?string
    {
        return $this->userInfo['user_id'] ?? null;
    }

    public function getScope(): ?string
    {
        return $this->userInfo['scope'] ?? null;
    }

    public function createAccessToken(
        AccessTokenInterface $accessToken,
        $client_id,
        $user_id,
        $scope
    ): array {
        return $accessToken->createAccessToken($client_id, $user_id, $scope);
    }
}
