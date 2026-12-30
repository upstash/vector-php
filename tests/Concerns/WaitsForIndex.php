<?php

namespace Upstash\Vector\Tests\Concerns;

use Upstash\Vector\Contracts\IndexNamespaceInterface;

trait WaitsForIndex
{
    /**
     * Writes are applied asynchronously, so wait until all of them are readable.
     */
    private function waitForIndex(IndexNamespaceInterface $namespace, int $expectedCount): void
    {
        $deadline = microtime(true) + 30;

        do {
            $info = $namespace->getNamespaceInfo();
            if ($info->vectorCount >= $expectedCount && $info->pendingVectorCount === 0) {
                return;
            }
            usleep(200_000); // 0.2 seconds
        } while (microtime(true) < $deadline);

        $this->fail("Expected {$expectedCount} vectors, got {$info->vectorCount} ({$info->pendingVectorCount} pending).");
    }
}
