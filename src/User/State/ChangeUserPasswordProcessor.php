<?php

namespace App\User\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\User\Manager\UserManager;

class ChangeUserPasswordProcessor implements ProcessorInterface
{
    public function __construct(private UserManager $manager)
    {
    }

    public function process($data, Operation $operation, $uriVariables = [], $context = [])
    {
        return $this->manager->changePassword($uriVariables['id'], $data->actualPassword, $data->newPassword);
    }
}
