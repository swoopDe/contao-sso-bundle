<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Exception;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

final class SsoAuthenticationException extends AuthenticationException {
}
