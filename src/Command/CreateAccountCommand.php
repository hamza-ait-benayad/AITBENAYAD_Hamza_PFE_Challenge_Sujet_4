<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Member;
use App\Entity\User;
use App\Enum\AccountRole;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-account', description: 'Créer un compte adhérent, bibliothécaire ou administrateur.')]
final class CreateAccountCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail du compte')
            ->addArgument('role', InputArgument::REQUIRED, 'member, librarian ou admin')
            ->addOption('member-id', null, InputOption::VALUE_REQUIRED, 'Identifiant de l’adhérent pour un compte member');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim($input->getArgument('email')));
        $role = AccountRole::tryFrom('ROLE_'.strtoupper($input->getArgument('role')));
        if (strlen($email) > 180 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $role === null) {
            $io->error('Indiquez une adresse e-mail valide et un rôle parmi member, librarian ou admin.');

            return Command::INVALID;
        }

        $member = null;
        $memberId = $input->getOption('member-id');
        if ($role === AccountRole::MEMBER) {
            $id = filter_var($memberId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $member = $id === false ? null : $this->em->find(Member::class, $id);
            if ($member === null) {
                $io->error('Indiquez un adhérent existant avec --member-id.');

                return Command::INVALID;
            }
        } elseif ($memberId !== null) {
            $io->error('L’option --member-id est réservée aux comptes adhérents.');

            return Command::INVALID;
        }

        $question = (new Question('Mot de passe'))->setHidden(true)->setHiddenFallback(false);
        $password = $io->askQuestion($question);
        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            $io->error('Le mot de passe doit contenir de 12 à 72 octets.');

            return Command::INVALID;
        }
        $confirmation = (new Question('Confirmez le mot de passe'))->setHidden(true)->setHiddenFallback(false);
        if ($password !== $io->askQuestion($confirmation)) {
            $io->error('Les mots de passe diffèrent.');

            return Command::INVALID;
        }

        $account = new User($email, $role, $member);
        $account->setPassword($this->hasher->hashPassword($account, $password));
        try {
            $this->em->persist($account);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            $io->error('Cette adresse e-mail ou cet adhérent est déjà associé à un compte.');

            return Command::FAILURE;
        }

        $io->success('Compte créé.');

        return Command::SUCCESS;
    }
}
