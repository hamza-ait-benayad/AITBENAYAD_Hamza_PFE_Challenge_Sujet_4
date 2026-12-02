<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity;
use App\Enum\ContributionRole;
use App\Enum\CopyCondition;
use App\Enum\DocumentFormat;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:load-demo', description: 'Charge les données de démonstration dans une base vide')]
final class LoadDemoCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $loaded = $this->em->wrapInTransaction(function (): bool {
            foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
                if ($this->em->getRepository($metadata->getName())->count([]) > 0) {
                    return false;
                }
            }

            $this->load();

            return true;
        });

        if (!$loaded) {
            $io->warning('La base contient déjà des données. Chargement ignoré.');

            return Command::SUCCESS;
        }

        $io->success('240 œuvres, 280 éditions, 360 exemplaires, 60 adhérents et 90 prêts créés.');

        return Command::SUCCESS;
    }

    private function load(): void
    {
        $branches = [
            new Entity\Branch('Médiathèque du Centre', '12 rue des Écoles'),
            new Entity\Branch('Médiathèque des Jardins', '8 avenue du Parc'),
        ];
        $plans = [
            new Entity\SubscriptionPlan('Découverte', 3, 14),
            new Entity\SubscriptionPlan('Duo', 6, 21),
            new Entity\SubscriptionPlan('Famille', 10, 28),
        ];
        foreach ([...$branches, ...$plans] as $record) {
            $this->em->persist($record);
        }

        $firstNames = ['Camille', 'Lina', 'Jules', 'Nora', 'Malik', 'Élise', 'Nina', 'Adam', 'Yasmine', 'Lucie'];
        $lastNames = ['Martin', 'Diallo', 'Moreau', 'Haddad', 'Bernard', 'Rossi'];
        $today = new \DateTimeImmutable('today');
        $members = [];

        foreach ($lastNames as $lastName) {
            foreach ($firstNames as $firstName) {
                $index = count($members);
                $member = new Entity\Member(
                    $plans[$index % count($plans)],
                    $firstName.' '.$lastName,
                    sprintf('adherent-%02d@example.test', $index + 1),
                    $today->modify(sprintf('-%d days', 120 + $index * 4)),
                );
                $members[] = $member;
                $this->em->persist($member);
            }
        }

        $collections = [
            ['Les carnets de l’Atlas', DocumentFormat::BOOK, 'Salma Benali', ContributionRole::AUTHOR, 'Éditions du Passage'],
            ['Chroniques du littoral', DocumentFormat::BOOK, 'Lucie Renard', ContributionRole::AUTHOR, 'Maison des Marées'],
            ['Une enquête à Clairval', DocumentFormat::BOOK, 'Adrien Petit', ContributionRole::AUTHOR, 'Éditions du Passage'],
            ['Les saisons de Jade', DocumentFormat::BOOK, 'Élise Nguyen', ContributionRole::AUTHOR, 'Maison des Marées'],
            ['Mémoire des petites villes', DocumentFormat::BOOK, 'Nora Martin', ContributionRole::AUTHOR, 'Atelier du Canal'],
            ['Les aventures de Mina', DocumentFormat::COMIC, 'Camille Lefèvre', ContributionRole::AUTHOR, 'Atelier du Canal'],
            ['Le club des lucioles', DocumentFormat::COMIC, 'Inès Diallo', ContributionRole::AUTHOR, 'Éditions du Passage'],
            ['Le quai des étoiles', DocumentFormat::COMIC, 'Malo Robert', ContributionRole::AUTHOR, 'Atelier du Canal'],
            ['Fenêtres sur le monde', DocumentFormat::DVD, 'Samir Haddad', ContributionRole::DIRECTOR, 'Studio Horizon'],
            ['Histoires de quartier', DocumentFormat::DVD, 'Lina Rossi', ContributionRole::DIRECTOR, 'Studio Horizon'],
            ['L’atelier des voyageurs', DocumentFormat::BOOK, 'Jules Moreau', ContributionRole::AUTHOR, 'Atelier du Canal'],
            ['Au fil des rivières', DocumentFormat::DVD, 'Paul Bernard', ContributionRole::DIRECTOR, 'Studio Horizon'],
        ];
        $subtitles = [
            'La maison bleue', 'Les jardins suspendus', 'La piste des oiseaux', 'Le vieux phare',
            'Un été au marché', 'Le train de nuit', 'Les ombres du port', 'Le premier matin',
            'La route du sel', 'Les portes du désert', 'Le secret de la colline', 'La dernière traversée',
            'Le carnet retrouvé', 'Le pont de pierre', 'L’île aux roseaux', 'Un hiver à vélo',
            'Sous les platanes', 'La clef du grenier', 'Le sentier des sources', 'Le retour au village',
        ];
        $works = $copies = [];
        foreach ($collections as $series => [$collection, $format, $name, $role, $publisher]) {
            $contributor = new Entity\Contributor($name);
            $this->em->persist($contributor);

            foreach ($subtitles as $volume => $subtitle) {
                $index = count($works);
                $work = new Entity\Work($collection.' · '.$subtitle, $format, null);
                $works[] = $work;
                $year = 2008 + ($series + $volume) % 15;
                $edition = new Entity\Edition($work, $publisher, $year, null);
                $copy = new Entity\Copy($edition, $branches[$index % 2], sprintf('MED-%05d', $index * 2 + 1), CopyCondition::GOOD);
                $copies[] = $copy;
                foreach ([$work, new Entity\Contribution($work, $contributor, $role), $edition, $copy] as $record) {
                    $this->em->persist($record);
                }
                if ($index % 2 === 0) {
                    $secondEdition = $edition;
                    if ($index % 6 === 0) {
                        $secondEdition = new Entity\Edition($work, $publisher, $year + 2, null);
                        $this->em->persist($secondEdition);
                    }
                    $secondCopy = new Entity\Copy($secondEdition, $branches[1], sprintf('MED-%05d', $index * 2 + 2), CopyCondition::GOOD);
                    $copies[] = $secondCopy;
                    $this->em->persist($secondCopy);
                }
            }
        }

        for ($index = 0; $index < 90; ++$index) {
            $member = $members[$index % count($members)];
            $isActive = $index < 30;
            $borrowed = $today->modify(sprintf('-%d days', $isActive ? 2 + $index % 23 : 35 + $index % 55));
            $due = $borrowed->modify(sprintf('+%d days', $member->getPlan()->getLoanDays()));
            $returned = $isActive ? null : $borrowed->modify(sprintf('+%d days', 5 + $index % 24));
            $this->em->persist(new Entity\Loan($copies[$index], $member, $borrowed, $due, $returned));
        }

        for ($index = 0; $index < 12; ++$index) {
            $this->em->persist(new Entity\Reservation($works[$index], $members[30 + $index], $branches[$index % 2], $today->modify('-1 day'), ReservationStatus::PENDING));
        }
        for ($index = 100; $index < 104; ++$index) {
            $copy = $copies[$index];
            $destination = $copy->getBranch() === $branches[0] ? $branches[1] : $branches[0];
            $this->em->persist(new Entity\Transfer($copy, $copy->getBranch(), $destination, $today->modify('-2 days'), null));
        }
    }
}
