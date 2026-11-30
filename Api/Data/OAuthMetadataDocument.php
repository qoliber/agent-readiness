<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api\Data;

final class OAuthMetadataDocument
{
    public const AUTHORIZATION_SERVER = 'oauth-authorization-server';
    public const OPENID_PROVIDER = 'openid-configuration';
    public const PROTECTED_RESOURCE = 'oauth-protected-resource';

    /** @param array<string, mixed> $metadata Public OAuth or OIDC metadata. */
    public function __construct(public readonly string $type, public readonly array $metadata)
    {
    }
}
