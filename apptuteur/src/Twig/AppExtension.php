<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('initiales', [$this, 'initiales']),
            new TwigFilter('tel', [$this, 'tel'], ['is_safe' => ['html']]),
        ];
    }

    /** @param array{prenom?: string, nom?: string} $personne */
    public function initiales(array $personne): string
    {
        $p = mb_strtoupper(mb_substr((string) ($personne['prenom'] ?? ''), 0, 1));
        $n = mb_strtoupper(mb_substr((string) ($personne['nom'] ?? ''), 0, 1));

        return trim($p . '. ' . $n . '.');
    }

    public function tel(string $telephone): string
    {
        $clean = preg_replace('/[^0-9+]/', '', $telephone) ?? '';
        $escapedLabel = htmlspecialchars($telephone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escapedHref = htmlspecialchars($clean, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf('<a href="tel:%s">%s</a>', $escapedHref, $escapedLabel);
    }
}