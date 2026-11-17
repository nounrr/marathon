<?php

namespace Database\Seeders;

/**
 * Noms, villes et numéros marocains plausibles pour les données de démonstration
 * (toujours les mêmes pour un même numéro : les captures restent stables).
 */
class DemoNames
{
    private const MEN = ['Youssef', 'Mehdi', 'Omar', 'Hamza', 'Anas', 'Karim', 'Rachid', 'Ilyas', 'Othmane', 'Ayoub', 'Amine', 'Said', 'Adam', 'Rayan', 'Nabil', 'Hicham', 'Zakaria', 'Bilal', 'Driss', 'Yassine'];

    private const WOMEN = ['Salma', 'Imane', 'Khadija', 'Nour', 'Sara', 'Meryem', 'Hajar', 'Yasmine', 'Fatima Zahra', 'Asmae', 'Ghita', 'Kawtar', 'Houda', 'Lina', 'Nadia', 'Rim', 'Soukaina', 'Inès', 'Aya', 'Wiam'];

    private const LAST = ['El Amrani', 'Bennani', 'Alaoui', 'Tazi', 'El Idrissi', 'Berrada', 'Chraibi', 'Lahlou', 'Benjelloun', 'El Fassi', 'Ouazzani', 'Belkadi', 'Haddad', 'Zerouali', 'Bouzidi', 'El Khattabi', 'Naciri', 'Sefrioui', 'Rifi', 'Touzani', 'Amraoui', 'Ziani', 'Mansouri', 'Kettani'];

    private const CITIES = ['Tanger', 'Tanger', 'Tanger', 'Tétouan', 'Rabat', 'Casablanca', 'Asilah', 'Larache', 'Fès', 'Kénitra'];

    private const CLUBS = ['Ittihad Riadi Tanger Athlétisme', 'Tanger Running Club', 'Club Athlétique de Tétouan', 'Runners du Détroit'];

    /**
     * @return array{string, string, string} prénom, nom, sexe (m ou f)
     */
    public function person(int $n): array
    {
        $female = $n % 2 === 0;
        $firsts = $female ? self::WOMEN : self::MEN;

        return [$firsts[($n * 7) % count($firsts)], self::LAST[($n * 11) % count(self::LAST)], $female ? 'f' : 'm'];
    }

    public function city(int $n): string
    {
        return self::CITIES[$n % count(self::CITIES)];
    }

    public function club(int $n): string
    {
        return self::CLUBS[$n % count(self::CLUBS)];
    }

    public function phone(int $n): string
    {
        return sprintf('+2126%08d', (61234567 + $n * 104729) % 100000000);
    }
}
