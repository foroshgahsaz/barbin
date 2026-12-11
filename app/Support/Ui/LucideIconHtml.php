<?php

namespace App\Support\Ui;

use Illuminate\Contracts\Support\Htmlable;

final class LucideIconHtml implements Htmlable
{
    public function __construct(
        private string $name,
        private string $class = 'h-5 w-5',
    ) {}

    public function toHtml(): string
    {
        $paths = LucideIcons::paths($this->name);
        $pathHtml = '';
        foreach ($paths as $d) {
            $pathHtml .= '<path d="'.e($d).'"/>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" class="'.e($this->class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$pathHtml.'</svg>';
    }
}