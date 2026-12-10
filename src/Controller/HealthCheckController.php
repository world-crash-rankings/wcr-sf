<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Cache\InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Health Check Controller with different security levels
 */
class HealthCheckController extends AbstractController
{
    private const int READY_CHECKS_TTL = 10;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CacheItemPoolInterface $cache
    ) {
    }

    /**
     * Basic health check endpoint - PUBLIC ACCESS
     * Returns HTTP 200 if application is responding
     */
    #[Route('/health', name: 'health_check', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status' => 'ok',
            'timestamp' => time(),
        ]);
    }

    /**
     * Liveness probe for Kubernetes/container orchestration - PUBLIC ACCESS
     */
    #[Route('/health/live', name: 'health_live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return $this->json([
            'status' => 'alive',
            'timestamp' => time()
        ]);
    }

    /**
     * Readiness probe for Kubernetes/container orchestration - PUBLIC ACCESS
     */
    #[Route('/health/ready', name: 'health_ready', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        // Public endpoint: the checks hit the database and the cache, so their result
        // is reused for a few seconds to keep anonymous polling cheap.
        $cachedChecks = $this->cache->getItem('health_ready_checks');
        if ($cachedChecks->isHit() && is_array($cachedChecks->get())) {
            $criticalChecks = $cachedChecks->get();
        } else {
            $criticalChecks = [
                'database' => $this->checkDatabase(),
                'cache' => $this->checkCache(),
            ];
            $cachedChecks->set($criticalChecks);
            $cachedChecks->expiresAfter(self::READY_CHECKS_TTL);
            $this->cache->save($cachedChecks);
        }

        foreach ($criticalChecks as $check) {
            if (!is_array($check) || ($check['status'] ?? 'error') === 'error') {
                return $this->json([
                    'status' => 'not_ready',
                    'timestamp' => time(),
                    'checks' => $criticalChecks
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }
        }

        return $this->json([
            'status' => 'ready',
            'timestamp' => time(),
            'checks' => $criticalChecks
        ]);
    }

    /**
     * Detailed health check with all system components - ADMIN ONLY
     */
    #[Route('/health/detailed', name: 'health_check_detailed', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN', message: 'Access denied. Admin role required for detailed health check.')]
    public function detailedHealth(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'disk_space' => $this->checkDiskSpace(),
            'log_directory' => $this->checkLogDirectory(),
            'memory' => $this->checkMemory()
        ];

        // Determine overall status
        $overallStatus = 'healthy';
        $httpStatus = Response::HTTP_OK;

        foreach ($checks as $check) {
            if ($check['status'] === 'error') {
                $overallStatus = 'unhealthy';
                $httpStatus = Response::HTTP_SERVICE_UNAVAILABLE;
                break;
            } elseif ($check['status'] === 'warning') {
                $overallStatus = 'degraded';
            }
        }

        return $this->json([
            'status' => $overallStatus,
            'timestamp' => time(),
            'checks' => $checks,
        ], $httpStatus);
    }

    /**
     * System metrics endpoint - SUPER ADMIN ONLY
     */
    #[Route('/health/metrics', name: 'health_metrics', methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN', message: 'Access denied. Super admin role required for system metrics.')]
    public function metrics(): JsonResponse
    {
        return $this->json([
            'metrics' => [
                'memory' => $this->getDetailedMemoryInfo(),
                'disk' => $this->getDetailedDiskInfo(),
                'php' => $this->getPhpInfo(),
                'system' => $this->getSystemInfo(),
            ],
            'timestamp' => time(),
        ]);
    }

    /**
     * Check database connectivity and basic query execution
     * @return array<mixed>
     */
    private function checkDatabase(): array
    {
        try {
            $connection = $this->entityManager->getConnection();

            // Execute a simple query (connection happens automatically)
            $result = $connection->executeQuery('SELECT 1')->fetchOne();

            if ($result !== 1) {
                throw new \Exception('Database query returned unexpected result');
            }

            return [
                'status' => 'healthy',
                'message' => 'Database connection successful',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database connection failed',
            ];
        }
    }

    /**
     * Check cache system functionality
     * @return array<mixed>
     * @throws InvalidArgumentException
     */
    private function checkCache(): array
    {
        try {
            $testKey = 'health_check_probe';
            $testValue = 'test_value';

            // Test cache write
            $item = $this->cache->getItem($testKey);
            $item->set($testValue);
            $item->expiresAfter(10); // 10 seconds
            $saved = $this->cache->save($item);

            if (!$saved) {
                throw new \Exception('Failed to save cache item');
            }

            // Test cache read
            $retrievedItem = $this->cache->getItem($testKey);
            if (!$retrievedItem->isHit() || $retrievedItem->get() !== $testValue) {
                throw new \Exception('Failed to retrieve cache item');
            }

            // Clean up test item
            $this->cache->deleteItem($testKey);

            return [
                'status' => 'healthy',
                'message' => 'Cache system operational',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Cache system failed',
            ];
        }
    }

    /**
     * Check available disk space
     * @return array<mixed>
     */
    private function checkDiskSpace(): array
    {
        try {
            $projectDir = $this->getStringParameter('kernel.project_dir');
            $varPath = $projectDir . '/var';
            $freeBytes = disk_free_space($varPath);
            $totalBytes = disk_total_space($varPath);

            if ($freeBytes === false || $totalBytes === false) {
                throw new \Exception('Unable to get disk space information');
            }

            $usedBytes = $totalBytes - $freeBytes;
            $usedPercentage = ($usedBytes / $totalBytes) * 100;

            $status = 'healthy';
            $message = 'Disk space sufficient';

            if ($usedPercentage > 90) {
                $status = 'error';
                $message = 'Disk space critically low';
            } elseif ($usedPercentage > 80) {
                $status = 'warning';
                $message = 'Disk space getting low';
            }

            return [
                'status' => $status,
                'message' => $message,
                'details' => [
                    'used_percentage' => round($usedPercentage, 2),
                    'free_space' => $this->formatBytes($freeBytes),
                    'total_space' => $this->formatBytes($totalBytes),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Disk space check failed',
            ];
        }
    }

    /**
     * Check log directory writability
     * @return array<mixed>
     */
    private function checkLogDirectory(): array
    {
        try {
            $logDir = $this->getStringParameter('kernel.logs_dir');

            if (!is_dir($logDir)) {
                throw new \Exception('Log directory does not exist');
            }

            if (!is_writable($logDir)) {
                throw new \Exception('Log directory is not writable');
            }

            return [
                'status' => 'healthy',
                'message' => 'Log directory writable',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Log directory check failed',
            ];
        }
    }

    /**
     * Check memory usage
     * @return array<mixed>
     */
    private function checkMemory(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $memoryLimit = $this->getMemoryLimit();

        $status = 'healthy';
        $message = 'Memory usage normal';

        if ($memoryLimit > 0) {
            $usagePercentage = ($memoryUsage / $memoryLimit) * 100;

            if ($usagePercentage > 90) {
                $status = 'error';
                $message = 'Memory usage critically high';
            } elseif ($usagePercentage > 80) {
                $status = 'warning';
                $message = 'Memory usage getting high';
            }
        }

        return [
            'status' => $status,
            'message' => $message,
            'details' => [
                'current_usage' => $this->formatBytes($memoryUsage),
                'peak_usage' => $this->formatBytes($memoryPeak),
                'memory_limit' => $memoryLimit > 0 ? $this->formatBytes($memoryLimit) : 'unlimited',
                'usage_percentage' => $memoryLimit > 0 ? round(($memoryUsage / $memoryLimit) * 100, 2) : null
            ]
        ];
    }

    // ... [Autres méthodes privées restent identiques]

    /**
     * @return array<mixed>
     */
    private function getDetailedMemoryInfo(): array
    {
        return [
            'current' => memory_get_usage(true),
            'peak' => memory_get_peak_usage(true),
            'limit' => $this->getMemoryLimit(),
            'real_usage' => memory_get_usage(false),
            'real_peak' => memory_get_peak_usage(false)
        ];
    }

    /**
     * @return array<mixed>
     */
    private function getDetailedDiskInfo(): array
    {
        $path = $this->getStringParameter('kernel.project_dir');
        return [
            'free' => disk_free_space($path),
            'total' => disk_total_space($path),
        ];
    }

    /**
     * @return array<mixed>
     */
    private function getPhpInfo(): array
    {
        return [
            'version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        ];
    }

    /**
     * @return array<mixed>
     */
    private function getSystemInfo(): array
    {
        return [
            'os_family' => PHP_OS_FAMILY,
        ];
    }

    private function getMemoryLimit(): int
    {
        $memoryLimit = ini_get('memory_limit');

        if ($memoryLimit === '-1') {
            return 0; // Unlimited
        }

        return $this->convertToBytes($memoryLimit);
    }

    private function convertToBytes(string $value): int
    {
        $value = trim($value);
        $last = strtolower($value[strlen($value) - 1]);
        $numericValue = (int) $value;

        switch ($last) {
            case 'g':
                $numericValue *= 1024;
            // no break
            case 'm':
                $numericValue *= 1024;
            // no break
            case 'k':
                $numericValue *= 1024;
        }

        return $numericValue;
    }

    private function formatBytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * (int) $pow));

        return round($bytes, 2) . ' ' . $units[(int) $pow];
    }

    /**
     * Get a string parameter from the container
     * @throws \InvalidArgumentException if parameter is not a string
     */
    private function getStringParameter(string $name): string
    {
        $value = $this->getParameter($name);
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('Parameter "%s" must be a string, %s given', $name, get_debug_type($value)));
        }
        return $value;
    }
}
