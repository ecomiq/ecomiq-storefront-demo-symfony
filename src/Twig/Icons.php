<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFunction;

final class Icons
{
    private const PATHS = [
        'search' => [
            'M17 17L21 21',
            'M3 11C3 15.4183 6.58172 19 11 19C13.213 19 15.2161 18.1015 16.6644 16.6493C18.1077 15.2022 19 13.2053 19 11C19 6.58172 15.4183 3 11 3C6.58172 3 3 6.58172 3 11Z',
        ],
        'bag' => [
            'M19.2609 9.69589L20.6455 18.6959C20.8319 19.9074 19.8945 21 18.6688 21H5.33122C4.10545 21 3.16809 19.9074 3.35448 18.6959L4.73909 9.69589C4.8892 8.72022 5.7287 8 6.71584 8H17.2842C18.2713 8 19.1108 8.72022 19.2609 9.69589Z',
            'M14 5C14 3.89543 13.1046 3 12 3C10.8954 3 10 3.89543 10 5',
        ],
        'chevron-down' => ['M6 9L12 15L18 9'],
        'chevron-left' => ['M15 6L9 12L15 18'],
        'chevron-right' => ['M9 6L15 12L9 18'],
        'minus' => ['M6 12H18'],
        'plus' => ['M6 12H12M18 12H12M12 12V6M12 12V18'],
        'xmark' => ['M6.75827 17.2426L12.0009 12M17.2435 6.75736L12.0009 12M12.0009 12L6.75827 6.75736M12.0009 12L17.2435 17.2426'],
        'lock' => ['M16 12H17.4C17.7314 12 18 12.2686 18 12.6V19.4C18 19.7314 17.7314 20 17.4 20H6.6C6.26863 20 6 19.7314 6 19.4V12.6C6 12.2686 6.26863 12 6.6 12H8M16 12V8C16 6.66667 15.2 4 12 4C8.8 4 8 6.66667 8 8V12M16 12H8'],
        'map-pin' => [
            'M20 10C20 14.4183 12 22 12 22C12 22 4 14.4183 4 10C4 5.58172 7.58172 2 12 2C16.4183 2 20 5.58172 20 10Z',
            'M12 11C12.5523 11 13 10.5523 13 10C13 9.44772 12.5523 9 12 9C11.4477 9 11 9.44772 11 10C11 10.5523 11.4477 11 12 11Z',
        ],
    ];

    #[AsTwigFunction('icon', isSafe: ['html'])]
    public function icon(string $name, string $class = 'icon'): string
    {
        $paths = implode('', array_map(fn (string $path): string => '<path d="'.$path.'"/>', self::PATHS[$name]));

        return '<svg class="'.htmlspecialchars($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    }
}
