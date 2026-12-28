<?php

namespace Upstash\Vector\Operations\Concerns;

use Upstash\Vector\Exceptions\OperationFailedException;

trait BuildsNamespacePath
{
    /**
     * Appends the namespace name to the path as a single, percent-encoded segment.
     * The path is returned as it is for the default namespace.
     *
     * @throws OperationFailedException
     */
    private function buildPath(string $path, string $namespace): string
    {
        $namespace = trim($namespace);
        if ($namespace === '') {
            return $path;
        }

        if ($namespace === '.' || $namespace === '..') {
            throw new OperationFailedException('Namespace name cannot be "." or "..".');
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $namespace) === 1) {
            throw new OperationFailedException('Namespace name cannot contain control characters such as tab or new line.');
        }

        if (strpbrk($namespace, '/\\') !== false) {
            throw new OperationFailedException('Namespace name cannot contain "/" or "\\".');
        }

        if (str_contains($namespace, '%')) {
            throw new OperationFailedException('Namespace name cannot contain "%". Pass the name as it is, without percent-encoding it.');
        }

        return $path.'/'.rawurlencode($namespace);
    }
}
