<?php

namespace App\Tests\Entity;

use App\Entity\Role;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function testRoleIdDoesNotChangeWhenItsDetailsAreEdited(): void
    {
        $role = (new Role())
            ->setId(42)
            ->setName('ROLE_CUSTOM')
            ->setLabel('Custom role');
        $id = $role->getId();

        $role->setName('ROLE_CUSTOM_UPDATED')
            ->setLabel('Updated custom role');

        self::assertSame($id, $role->getId());
    }

    public function testUserExposesAssignedDynamicRoleNamesToSymfonySecurity(): void
    {
        $role = (new Role())->setName('ROLE_CUSTOM');
        $user = (new User())->addAssignedRole($role);

        self::assertSame(['ROLE_CUSTOM', 'ROLE_USER'], $user->getRoles());
    }
}
