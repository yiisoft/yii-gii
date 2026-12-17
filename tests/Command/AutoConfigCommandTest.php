<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Tests\Command;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Tester\CommandTester;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Yii\Gii\Command\AutoConfigCommand;
use Yiisoft\Yii\Gii\Tests\TestCase;

use RuntimeException;

use const DIRECTORY_SEPARATOR;

final class AutoConfigCommandTest extends TestCase
{
    private const OPTIONS = [
        '--dbname' => 'mysite',
        '--dbuser' => 'mysite',
        '--dbpassword' => "p'ass$!",
    ];

    public static function options(): array
    {
        return [
            'database' => [[]],
            'active record' => [['--activerecord' => true]],
            'authentication' => [['--activerecord' => true, '--authentication' => true]],
            'authorization' => [[
                '--activerecord' => true,
                '--authentication' => true,
                '--authorization' => 'rbac-db',
            ]],
        ];
    }

    #[DataProvider('options')]
    public function testConfiguration(array $options): void
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('The Composer fixture uses a shell script.');
        }
        $root = realpath(__DIR__ . '/../runtime');
        mkdir("$root/config/common/di", 0700, true);
        file_put_contents("$root/composer.json", '{}');
        file_put_contents("$root/composer", "#!/bin/sh\necho \"\$@\" >> commands\n");
        chmod("$root/composer", 0700);
        file_put_contents("$root/yii", '<?php file_put_contents("migration", implode(" ", $argv));');
        $tester = $this->createTester($root);
        $path = getenv('PATH');
        putenv("PATH=$root:$path");
        try {
            $tester->execute(self::OPTIONS + $options);
            $tester->assertCommandIsSuccessful();
            $tester->execute([], ['interactive' => false]);
        } finally {
            putenv("PATH=$path");
        }

        $tester->assertCommandIsSuccessful();
        $commands = file_get_contents("$root/commands");
        $this->assertStringContainsString('yiisoft/db-mysql', $commands);
        $this->assertStringContainsString('yii-config-rebuild', $commands);
        $this->assertStringNotContainsString(self::OPTIONS['--dbpassword'], $commands . $tester->getDisplay());
        $this->assertFileExists("$root/config/common/di/gii-database.php");
        $this->assertSame(0644, fileperms("$root/config/common/di/gii-database.php") & 0777);
        $this->assertSame(0600, fileperms("$root/config/gii-local/mysql.json") & 0777);
        $this->assertSame(isset($options['--activerecord']), str_contains($commands, 'yiisoft/active-record'));
        $this->assertSame(isset($options['--authentication']), is_file("$root/config/web/di/gii-authentication.php"));
        $this->assertSame(isset($options['--authorization']), is_file("$root/config/common/di/gii-rbac.php"));
        if (isset($options['--authorization'])) {
            $arguments = file_get_contents("$root/migration");
            $this->assertStringContainsString('migrate:up', $arguments);
            $this->assertStringContainsString("{$root}/vendor/yiisoft/rbac-db/migrations/items", $arguments);
            $this->assertStringContainsString("{$root}/vendor/yiisoft/rbac-db/migrations/assignments", $arguments);
        } else {
            $this->assertFileDoesNotExist("$root/migration");
        }
    }

    public function testRejectsDsnOptionsInEnvironment(): void
    {
        $definitions = require __DIR__ . '/../../resources/auto-config/database.php';
        $environment = $_ENV;
        $_ENV['DB_NAME'] = 'mysite;host=other';
        $_ENV['DB_USER'] = 'mysite';
        $_ENV['DB_PASSWORD'] = 'secret';
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Invalid database name.');
            reset($definitions)();
        } finally {
            $_ENV = $environment;
        }
    }

    public function testRejectsUnknownAuthorization(): void
    {
        $tester = $this->createTester(__DIR__ . '/../runtime');
        $this->assertSame(2, $tester->execute(self::OPTIONS + ['--authorization' => 'other']));
        $this->assertStringContainsString('rbac-db', $tester->getDisplay());
    }

    public function testKeepsEditedConfiguration(): void
    {
        $root = __DIR__ . '/../runtime';
        mkdir("$root/config/common/di", 0700, true);
        touch("$root/composer.json");
        touch("$root/yii");
        $file = "$root/config/common/di/gii-database.php";
        file_put_contents($file, 'custom');

        $this->assertSame(1, $this->createTester($root)->execute(self::OPTIONS));
        $this->assertSame('custom', file_get_contents($file));
        $this->assertDirectoryDoesNotExist("$root/config/gii-local");
    }

    private function createTester(string $root): CommandTester
    {
        return new CommandTester(new AutoConfigCommand(new Aliases(['@root' => $root, '@vendor' => '@root/vendor'])));
    }
}
