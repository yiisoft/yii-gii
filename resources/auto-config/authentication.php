<?php

declare(strict_types=1);

use Yiisoft\Auth\IdentityInterface;
use Yiisoft\Auth\IdentityRepositoryInterface;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Definitions\Reference;
use Yiisoft\Session\SessionInterface;
use Yiisoft\User\CurrentUser;

return [
    CurrentUser::class => [
        'withSession()' => [Reference::to(SessionInterface::class)],
    ],
    IdentityRepositoryInterface::class => static function (ConnectionInterface $db): IdentityRepositoryInterface {
        return new class ($db) implements IdentityRepositoryInterface {
            public function __construct(private ConnectionInterface $db) {}

            public function findIdentity(string $id): ?IdentityInterface
            {
                $value = $this->db->createCommand('SELECT id FROM {{%user}} WHERE id = :id', [':id' => $id])
                    ->queryScalar();
                if ($value === false || $value === null) {
                    return null;
                }

                return new class ((string) $value) implements IdentityInterface {
                    public function __construct(private string $id) {}

                    public function getId(): string
                    {
                        return $this->id;
                    }
                };
            }
        };
    },
];
