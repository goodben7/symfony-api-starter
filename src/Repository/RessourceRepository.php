<?php
namespace App\Repository;

use Doctrine\ORM\EntityManagerInterface;
use App\Model\RessourceRepository as RepositoryRessourceRepository;

class RessourceRepository extends RepositoryRessourceRepository {

    public function __construct(
        private EntityManagerInterface $em,
        private readonly string $projectDir,
    )
    {
    }

    public function getAllRessources(): iterable
    {
        $appConfigFile = sprintf('%s/config/app.php', $this->projectDir);

        if (file_exists($appConfigFile)) {
            $app = require $appConfigFile;
            $resources = $app['resources'] ?? null;

            if (!is_callable($resources)) {
                throw new \RuntimeException(sprintf('Invalid app config (missing "resources" callable): %s', $appConfigFile));
            }

            $raw = $resources();
        } else {
            $fx = require sprintf('%s/config/ressources.php', $this->projectDir);
            $raw = $fx();
        }

        $list = [];
        /** @var \App\Model\Ressource $ressource */
        foreach ($raw as $ressource) {
            $list[$ressource->getEntityClass()] = $ressource;
        }

        return $list;
    }

    public function isRessourceExist(string $id, string $name): bool {
        $classname = $this->getClassForRessourceNamed($name);

        return null !== $this->em->find($classname, $id);
    }

    public function fetch(string $id, string $name): mixed
    {
        $classname = $this->getClassForRessourceNamed($name);

        return $this->em->find($classname, $id);
    }
}
