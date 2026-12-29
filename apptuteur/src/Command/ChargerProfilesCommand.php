<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:charger-profiles',
    description: 'Charge des profils fictifs de démonstration en base.',
)]
class ChargerProfilesCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
            // Brest (4)
            ["Lune29",    "1998-05-12", "Brest",   "Cinéma et randonnée le long de la Penfeld."],
            ["Mare29",    "2000-02-18", "Brest",   "Musique, voile et bonnes adresses."],
            ["Océan29",   "1992-07-04", "Brest",   "Photographe amateur, passionné de mer."],
            ["Kouign29",  "1996-03-22", "Brest",   "Cuisine, jeux de société, lecture."],
            // Rennes (4)
            ["Pixel35",   "1995-11-03", "Rennes",  "Jeux vidéo et cuisine moléculaire."],
            ["Beurre35",  "1994-09-15", "Rennes",  "Concerts, expos, sorties vélo."],
            ["Menec35",   "1999-12-01", "Rennes",  "Architecture et voyages en train."],
            ["Kandale35", "1991-06-19", "Rennes",  "BD, escalade, permaculture."],
            // Quimper (3)
            ["Escapade",  "1993-08-21", "Quimper", "Voyages et lecture de polars."],
            ["Iroise29",  "1997-01-30", "Quimper", "Salsa, théâtre d'impro."],
            ["Bleu29",    "1990-04-09", "Quimper", "Randonnée, oiseaux, plage."],
            // Lorient (3)
            ["MerLorient", "1992-10-11", "Lorient", "Surf et musique celtique."],
            ["Port35",     "1998-03-05", "Lorient", "Photographie et plongée."],
            ["Korrigan56", "1996-07-27", "Lorient", "Jeux de rôle et festivals."],
        ];

        $repo = $this->em->getRepository(Profil::class);

        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(['pseudo' => $pseudo]) !== null) {
                continue;
            }

            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }

        $this->em->flush();
        $output->writeln('Profils enregistrés.');

        return Command::SUCCESS;
    }
}