<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class WindowsAuthEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function start(Request $request, AuthenticationException $exception = null): Response
    {
        // Couvre deux cas :
        // 1. REMOTE_USER absent (IIS Windows Auth mal configurée / anonymous activé)
        // 2. REMOTE_USER présent mais utilisateur introuvable en base (UserNotFoundException)
        return new RedirectResponse($this->urlGenerator->generate('app_access_denied'));
    }
}