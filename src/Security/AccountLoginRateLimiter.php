<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\HttpFoundation\RateLimiter\PeekableRequestRateLimiterInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * Adds a per-account limit on top of Symfony's default login throttling
 * (per IP and per identifier+IP), so that a distributed brute force against one
 * account is capped whatever the number of IPs used. The account is resolved
 * from the identifier, so its email and its username share the same limit.
 */
#[AsDecorator('security.login_throttling.main.limiter')]
final readonly class AccountLoginRateLimiter implements PeekableRequestRateLimiterInterface
{
    public function __construct(
        #[AutowireDecorated]
        private PeekableRequestRateLimiterInterface $inner,
        #[Autowire(service: 'limiter.login_account')]
        private RateLimiterFactoryInterface $accountLimiterFactory,
        private UserRepository $userRepository,
        #[Autowire('%kernel.secret%')]
        #[\SensitiveParameter]
        private string $secret,
    ) {
    }

    public function consume(Request $request): RateLimit
    {
        return self::mostRestrictive(
            $this->inner->consume($request),
            $this->accountLimiter($request)->consume()
        );
    }

    public function peek(Request $request): RateLimit
    {
        return self::mostRestrictive(
            $this->inner->peek($request),
            $this->accountLimiter($request)->consume(0)
        );
    }

    public function reset(Request $request): void
    {
        $this->inner->reset($request);
        $this->accountLimiter($request)->reset();
    }

    private function accountLimiter(Request $request): LimiterInterface
    {
        $identifier = trim($request->attributes->getString(SecurityRequestAttributes::LAST_USERNAME));
        $user = $identifier !== '' ? $this->userRepository->findByEmailOrUsername($identifier) : null;
        $key = $user !== null ? 'user-' . $user->getId() : 'unknown-' . mb_strtolower($identifier);

        return $this->accountLimiterFactory->create(hash_hmac('sha256', $key, $this->secret));
    }

    private static function mostRestrictive(RateLimit $first, RateLimit $second): RateLimit
    {
        if ($first->isAccepted() !== $second->isAccepted()) {
            return $first->isAccepted() ? $second : $first;
        }

        return $first->getRemainingTokens() <= $second->getRemainingTokens() ? $first : $second;
    }
}
