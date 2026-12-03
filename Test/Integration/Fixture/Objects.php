<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignIn\Test\Integration\Fixture;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * The test application's objects, typed, and the ids of the customers its data fixtures made
 */
class Objects
{
    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function get(string $type): object
    {
        return self::typed(Bootstrap::getObjectManager()->get($type), $type);
    }

    /**
     * A new instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function create(string $type): object
    {
        return self::typed(Bootstrap::getObjectManager()->create($type), $type);
    }

    /**
     * The id of an entity a data fixture made
     *
     * @param string $name The name the fixture was stored under
     * @return int
     */
    public static function fixtureId(string $name): int
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        $id = $entity instanceof AbstractModel ? $entity->getId() : null;
        if (!is_numeric($id)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no entity with an id.', $name));
        }

        return (int) $id;
    }

    /**
     * The e-mail address of a customer a data fixture made
     *
     * @param string $name
     * @return string
     */
    public static function fixtureEmail(string $name): string
    {
        $entity = DataFixtureStorageManager::getStorage()->get($name);
        $email = $entity instanceof AbstractModel ? $entity->getData('email') : null;
        if (!is_string($email)) {
            throw new \LogicException(sprintf('The data fixture "%s" made no customer with an e-mail.', $name));
        }

        return $email;
    }

    /**
     * The default database connection
     *
     * @return AdapterInterface
     */
    public static function connection(): AdapterInterface
    {
        return self::get(ResourceConnection::class)->getConnection();
    }

    /**
     * A table's name with the installation's prefix
     *
     * @param string $table
     * @return string
     */
    public static function table(string $table): string
    {
        return self::get(ResourceConnection::class)->getTableName($table);
    }

    /**
     * @template T of object
     * @param mixed $object
     * @param class-string<T> $type
     * @return T
     */
    private static function typed(mixed $object, string $type): object
    {
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }
}
