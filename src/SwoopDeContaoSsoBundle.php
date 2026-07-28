<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

final class SwoopDeContaoSsoBundle extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}