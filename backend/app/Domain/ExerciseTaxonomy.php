<?php

namespace App\Domain;

final class ExerciseTaxonomy
{
    public const MUSCLE_GROUPS = [
        'chest' => 'Pecho',
        'back' => 'Espalda',
        'shoulders' => 'Hombros',
        'biceps' => 'Bíceps',
        'triceps' => 'Tríceps',
        'forearms' => 'Antebrazos',
        'quadriceps' => 'Cuádriceps',
        'hamstrings' => 'Isquiotibiales',
        'glutes' => 'Glúteos',
        'calves' => 'Gemelos',
        'core' => 'Core',
        'full_body' => 'Cuerpo completo',
        'other' => 'Otro',
    ];

    public const EQUIPMENT = [
        'bodyweight' => 'Peso corporal',
        'dumbbells' => 'Mancuernas',
        'barbell' => 'Barra',
        'kettlebell' => 'Kettlebell',
        'machine' => 'Máquina',
        'cable' => 'Polea',
        'bands' => 'Bandas',
        'other' => 'Otro',
    ];

}
