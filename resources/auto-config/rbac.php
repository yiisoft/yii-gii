<?php

declare(strict_types=1);

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Rbac\Db\AssignmentsStorage;
use Yiisoft\Rbac\Db\ItemsStorage;
use Yiisoft\Rbac\Db\TransactionalManagerDecorator;
use Yiisoft\Rbac\Manager;
use Yiisoft\Rbac\ManagerInterface;

return [
    ManagerInterface::class => static fn(ConnectionInterface $db) => new TransactionalManagerDecorator(
        new Manager(new ItemsStorage($db), new AssignmentsStorage($db)),
        $db,
    ),
];
