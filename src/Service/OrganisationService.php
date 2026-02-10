<?php

namespace App\Service;

use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;

class OrganisationService
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    private function getUser(): ?User
    {
        return $this->security->getUser();
    }

    public function getOrganisation()
    {
        $user = $this->getUser();

        if (!$user) {
            return null;
        }

        return $user->getOrganisation();
    }

    public function getService()
    {
        $user = $this->getUser();

        if (!$user) {
            return null;
        }

        return $user->getService();
    }
}
