<?php

namespace Upstash\Vector\Operations;

use Upstash\Vector\Contracts\TransporterInterface;
use Upstash\Vector\Operations\Concerns\AssertsApiResponseErrors;
use Upstash\Vector\Operations\Concerns\BuildsNamespacePath;
use Upstash\Vector\Transporter\ContentType;
use Upstash\Vector\Transporter\Method;
use Upstash\Vector\Transporter\TransporterRequest;

/**
 * @internal
 */
final readonly class ResetNamespaceOperation
{
    use AssertsApiResponseErrors;
    use BuildsNamespacePath;

    public function __construct(private string $namespace, private TransporterInterface $transporter) {}

    public function reset(): void
    {
        $path = $this->buildPath('/reset', $this->namespace);

        $request = new TransporterRequest(
            contentType: ContentType::JSON,
            method: Method::DELETE,
            path: $path,
        );

        $response = $this->transporter->sendRequest($request);

        $this->assertResponse($response);
    }
}
