<?php

namespace App\Support;

final class BoletaQueryMap
{
    public static function all(): array
    {
        return [
            'preescolar_1' => [
                'nivel' => 'preescolar',
                'grado' => 1,
                'query' => 'queries/preescolar_1.sql',
                'queries' => ['queries/preescolar_1.sql', 'queries/preescolar_especial_1.sql'],
                'template' => 'templates/pre_1.jpg',
            ],
            'preescolar_2' => [
                'nivel' => 'preescolar',
                'grado' => 2,
                'query' => 'queries/preescolar_2.sql',
                'queries' => ['queries/preescolar_2.sql', 'queries/preescolar_especial_2.sql'],
                'template' => 'templates/pre_2.jpg',
            ],
            'preescolar_3' => [
                'nivel' => 'preescolar',
                'grado' => 3,
                'query' => 'queries/preescolar_3.sql',
                'queries' => ['queries/preescolar_3.sql', 'queries/preescolar_especial_3.sql'],
                'template' => 'templates/pre_3.jpg',
            ],
            'primaria_1' => [
                'nivel' => 'primaria',
                'grado' => 1,
                'query' => 'queries/primaria_1.sql',
                'queries' => ['queries/primaria_1.sql', 'queries/primaria_especial_1.sql'],
                'template' => 'templates/pri_1.jpg',
            ],
            'primaria_2' => [
                'nivel' => 'primaria',
                'grado' => 2,
                'query' => 'queries/primaria_2.sql',
                'queries' => ['queries/primaria_2.sql', 'queries/primaria_especial_2.sql'],
                'template' => 'templates/pri_2.jpg',
            ],
            'primaria_3' => [
                'nivel' => 'primaria',
                'grado' => 3,
                'query' => 'queries/primaria_3.sql',
                'queries' => ['queries/primaria_3.sql', 'queries/primaria_especial_3.sql'],
                'template' => 'templates/pri_3.jpg',
            ],
            'primaria_4' => [
                'nivel' => 'primaria',
                'grado' => 4,
                'query' => 'queries/primaria_4.sql',
                'queries' => ['queries/primaria_4.sql', 'queries/primaria_especial_4.sql'],
                'template' => 'templates/pri_4.jpg',
            ],
            'primaria_5' => [
                'nivel' => 'primaria',
                'grado' => 5,
                'query' => 'queries/primaria_5.sql',
                'queries' => ['queries/primaria_5.sql', 'queries/primaria_especial_5.sql'],
                'template' => 'templates/pri_5.jpg',
            ],
            'primaria_6' => [
                'nivel' => 'primaria',
                'grado' => 6,
                'query' => 'queries/primaria_6.sql',
                'queries' => ['queries/primaria_6.sql', 'queries/primaria_especial_6.sql'],
                'template' => 'templates/pri_6.jpg',
            ],
            'secundaria_1' => [
                'nivel' => 'secundaria',
                'grado' => 1,
                'query' => 'queries/secundaria_1.sql',
                'queries' => ['queries/secundaria_1.sql', 'queries/secundaria_especial_1.sql'],
                'template' => 'templates/sec_1.jpg',
            ],
            'secundaria_2' => [
                'nivel' => 'secundaria',
                'grado' => 2,
                'query' => 'queries/secundaria_2.sql',
                'queries' => ['queries/secundaria_2.sql', 'queries/secundaria_especial_2.sql'],
                'template' => 'templates/sec_2.jpg',
            ],
            'secundaria_3' => [
                'nivel' => 'secundaria',
                'grado' => 3,
                'query' => 'queries/secundaria_3.sql',
                'queries' => ['queries/secundaria_3.sql', 'queries/secundaria_especial_3.sql'],
                'template' => 'templates/sec_3.jpg',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function queryPaths(array $config): array
    {
        if (!empty($config['queries']) && is_array($config['queries'])) {
            return array_values(array_filter($config['queries'], static fn ($path) => is_string($path) && $path !== ''));
        }

        if (!empty($config['query']) && is_string($config['query'])) {
            return [$config['query']];
        }

        return [];
    }
}
