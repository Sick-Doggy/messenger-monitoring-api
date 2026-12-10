<?php

declare(strict_types=1);

namespace App\ApiResource\Dictionary\Document;

/**
 * Słownikowe pole MonitorState. Każdy typ ma własny endpoint GET kolekcji,
 * wszystkie współdzielą jedną kolekcję MongoDB (pole „type" rozróżnia wpisy).
 */
enum DictionaryType: string
{
    case Application = 'application';
    case Transport = 'transport';
    case Bus = 'bus';
    case Environment = 'environment';
}
