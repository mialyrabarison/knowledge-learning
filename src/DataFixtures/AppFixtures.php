<?php

namespace App\DataFixtures;

use App\Entity\Theme;
use App\Entity\Cursus;
use App\Entity\Lesson;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Define demonstration video URLs for each theme.
        $videoUrls = [
            'Musique' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Chitarra_esercizio_preparatorio_strumming_1.webm',

            'Informatique' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Basic_Introduction_to_HTML.webm',

            'Jardinage' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Growing_Plant_vimeo.webm',

            'Cuisine' => 'https://commons.wikimedia.org/wiki/Special:FilePath/Stirring_Fried_Rice_in_a_Pan.webm',
        ];

        // Define the initial training catalogue.
        $catalogue = [
            'Musique' => [
                [
                    'title' => 'Initiation à la guitare',
                    'description' => 'Découvrez les fondamentaux de la guitare, familiarisez-vous avec les différentes parties de l’instrument et apprenez à jouer vos premiers accords et gammes. Ce cursus est destiné aux débutants souhaitant acquérir les bases de la pratique musicale.',
                    'price' => '50.00',
                    'lessons' => [
                        ['Découverte de l’instrument', '26.00'],
                        ['Les accords et les gammes', '26.00'],
                    ],
                ],
                [
                    'title' => 'Initiation au piano',
                    'description' => 'Découvrez le fonctionnement du piano, apprenez à vous repérer sur le clavier et maîtrisez les premiers accords et gammes. Ce cursus vous permettra d’acquérir les connaissances essentielles pour débuter au piano.',
                    'price' => '50.00',
                    'lessons' => [
                        ['Découverte de l’instrument', '26.00'],
                        ['Les accords et les gammes', '26.00'],
                    ],
                ],
            ],
            'Informatique' => [
                [
                    'title' => 'Initiation au développement web',
                    'description' => 'Apprenez les bases de la création de sites internet grâce aux langages HTML, CSS et JavaScript. Ce cursus vous permettra de structurer une page web, de personnaliser son apparence et d’intégrer des fonctionnalités interactives.',
                    'price' => '60.00',
                    'lessons' => [
                        ['Les langages Html et CSS', '32.00'],
                        ['Dynamiser votre site avec Javascript', '32.00'],
                    ],
                ],
            ],
            'Jardinage' => [
                [
                    'title' => 'Initiation au jardinage',
                    'description' => 'Découvrez les techniques fondamentales du jardinage, apprenez à choisir et à utiliser les outils adaptés et familiarisez-vous avec les pratiques traditionnelles de jardinage selon les cycles lunaires.',
                    'price' => '30.00',
                    'lessons' => [
                        ['Les outils du jardinier', '16.00'],
                        ['Jardiner avec la lune', '16.00'],
                    ],
                ],
            ],
            'Cuisine' => [
                [
                    'title' => 'Initiation à la cuisine',
                    'description' => 'Découvrez les principaux modes de cuisson et apprenez à reconnaître et à associer les différentes saveurs. Ce cursus vous permettra d’acquérir les techniques culinaires essentielles pour préparer des plats équilibrés et savoureux.',
                    'price' => '44.00',
                    'lessons' => [
                        ['Les modes de cuisson', '23.00'],
                        ['Les saveurs', '23.00'],
                    ],
                ],
                [
                    'title' => 'Initiation à l’art du dressage culinaire',
                    'description' => 'Apprenez à valoriser vos préparations grâce aux techniques de présentation et de dressage des assiettes. Découvrez comment associer les couleurs, les textures et les volumes, et harmoniser la présentation d’un repas composé de quatre plats.',
                    'price' => '48.00',
                    'lessons' => [
                        ['Mettre en œuvre le style dans l’assiette', '26.00'],
                        ['Harmoniser un repas à quatre plats', '26.00'],
                    ],
                ],
            ],
        ];

        // Create themes, cursus and lessons.
        foreach ($catalogue as $themeName => $cursusList) {
            $theme = new Theme();
            $theme->setName($themeName);

            $manager->persist($theme);

            foreach ($cursusList as $cursusData) {
                $cursus = new Cursus();
                $cursus->setTitle($cursusData['title']);
                $cursus->setDescription($cursusData['description']);
                $cursus->setPrice($cursusData['price']);
                $cursus->setTheme($theme);

                $manager->persist($cursus);

                foreach ($cursusData['lessons'] as $index => $lessonData) {
                    $lesson = new Lesson();

                    $lesson->setTitle($lessonData[0]);
                    $lesson->setPrice($lessonData[1]);
                    $lesson->setCursus($cursus);
                    $lesson->setPosition($index + 1);

                    // Temporary lesson content for the prototype.
                    $lesson->setContent(
                        'Lorem ipsum dolor sit amet, consectetur '
                        . 'adipiscing elit. Sed do eiusmod tempor '
                        . 'incididunt ut labore et dolore magna aliqua.'
                    );

                    // Assign the demonstration video associated with the theme.
                    $lesson->setVideoUrl(
                        $videoUrls[$themeName]
                    );

                    $manager->persist($lesson);
                }
            }
        }

        // Save all catalogue records to the database.
        $manager->flush();
    }
}