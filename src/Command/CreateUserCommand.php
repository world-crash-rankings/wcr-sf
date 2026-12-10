<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(
    name: 'app:create-user',
    description: 'Create a new user',
)]
final readonly class CreateUserCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        // Ask for email
        $emailQuestion = new Question('Email: ');
        $emailQuestion->setValidator(function ($answer) {
            if (!filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Invalid email address');
            }
            return $answer;
        });
        $email = $io->askQuestion($emailQuestion);
        assert(is_string($email));

        // Ask for username
        $usernameQuestion = new Question('Username: ');
        $usernameQuestion->setValidator(function ($answer) {
            if (empty($answer)) {
                throw new \RuntimeException('Username cannot be empty');
            }
            return $answer;
        });
        $username = $io->askQuestion($usernameQuestion);
        assert(is_string($username));

        // Ask for password
        $passwordQuestion = new Question('Password: ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setValidator(function (mixed $answer): string {
            if (!is_string($answer)) {
                throw new \RuntimeException('Password cannot be empty');
            }

            $violations = $this->validator->validate($answer, [
                new Assert\Length(min: User::PASSWORD_MIN_LENGTH, max: 4096),
                new Assert\PasswordStrength(),
            ]);
            if (count($violations) > 0) {
                throw new \RuntimeException((string) $violations->get(0)->getMessage());
            }

            return $answer;
        });
        $password = $io->askQuestion($passwordQuestion);
        assert(is_string($password));

        // Ask if admin
        $isAdmin = $io->confirm('Is admin?', false);

        // Create user
        $user = new User();
        $user->setEmail($email);
        $user->setUsername($username);

        // Hash password
        $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        // Set roles
        if ($isAdmin) {
            $user->setRoles(['ROLE_ADMIN']);
        }

        // Persist
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf(
            'User "%s" created successfully%s',
            $username,
            $isAdmin ? ' with ROLE_ADMIN' : ''
        ));

        return Command::SUCCESS;
    }
}
