<?php
declare(strict_types=1);

namespace Qoliber\AgentReadiness\Api;

use Qoliber\AgentReadiness\Api\Data\OAuthMetadataDocument;

interface OAuthMetadataProviderInterface
{
    /**
     * Return public metadata for OAuth 2.0 services enabled in the store view.
     * Issuer documents describe only authorization servers operated on this origin.
     * The API and the issuer own token validation, issuance and access policies.
     *
     * @return iterable<OAuthMetadataDocument>
     */
    public function getDocuments(int $storeId): iterable;
}
