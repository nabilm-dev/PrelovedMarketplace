<?php

namespace App\Contracts;

interface MetodeBayarInterface
{
    public function proses(array $post, array $files, array &$checkout): string;

    public function redirectErrorPath(): string;
}
