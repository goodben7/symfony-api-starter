<?php

namespace App\User\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\User\Manager\UserManager;
use App\User\Model\NewUserModel;

class CreateUserProcessor implements ProcessorInterface
{
    public function __construct(private UserManager $manager)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
        $model = new NewUserModel(
            $data->email,
            $data->plainPassword,
            $data->profile,
            $data->phone,
            $data->displayName
        );

        return $this->manager->createFrom($model);
    }
}
