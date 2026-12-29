<?php

namespace App\Entity;

use App\Repository\BlocageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BlocageRepository::class)]
#[ORM\UniqueConstraint(name: 'blocage_unique', columns: ['bloqueur_id', 'bloque_id'])]
class Blocage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $bloqueur = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Profil $bloque = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateBlocage = null;

    public function __construct()
    {
        $this->dateBlocage = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getBloqueur(): ?Profil { return $this->bloqueur; }
    public function setBloqueur(?Profil $bloqueur): static { $this->bloqueur = $bloqueur; return $this; }
    public function getBloque(): ?Profil { return $this->bloque; }
    public function setBloque(?Profil $bloque): static { $this->bloque = $bloque; return $this; }
    public function getDateBlocage(): ?\DateTimeImmutable { return $this->dateBlocage; }
    public function setDateBlocage(\DateTimeImmutable $dateBlocage): static { $this->dateBlocage = $dateBlocage; return $this; }
}