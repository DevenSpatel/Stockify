<?php

namespace App\Support;

final class SqlLike
{
    /**
     * The escape character used in SQL LIKE patterns across MySQL and SQLite.
     */
    public const ESCAPE_CHAR = '!';

    /**
     * Escape SQL LIKE wildcard characters and wrap the search term in leading/trailing wildcards.
     */
    public static function contains(string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE_CHAR, '%', '_'],
            [self::ESCAPE_CHAR.self::ESCAPE_CHAR, self::ESCAPE_CHAR.'%', self::ESCAPE_CHAR.'_'],
            $term
        );

        return '%'.$escaped.'%';
    }
}
