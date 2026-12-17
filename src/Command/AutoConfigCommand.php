<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Command;

use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process;
use Yiisoft\Aliases\Aliases;

use function dirname;
use function is_string;
use function strlen;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

#[AsCommand(name: 'gii:auto-config', description: 'Configure a Yii application with MySQL and optional components.')]
final class AutoConfigCommand extends Command
{
    public function __construct(private readonly Aliases $aliases)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dbdriver', null, InputOption::VALUE_REQUIRED, 'Database driver', 'mysql')
            ->addOption('dbname', null, InputOption::VALUE_REQUIRED, 'Database name')
            ->addOption('dbuser', null, InputOption::VALUE_REQUIRED, 'Database user')
            ->addOption('dbpassword', null, InputOption::VALUE_REQUIRED, 'Database password (defaults to DB_PASSWORD)')
            ->addOption('activerecord', null, InputOption::VALUE_NONE, 'Install Active Record')
            ->addOption('authentication', null, InputOption::VALUE_NONE, 'Configure session identities')
            ->addOption('authorization', null, InputOption::VALUE_REQUIRED, 'Install rbac-db and apply its migrations');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $root = $this->aliases->get('@root');
        $database = (string) $input->getOption('dbname');
        $user = (string) $input->getOption('dbuser');
        $password = $input->getOption('dbpassword') ?? $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD');
        $authorization = $input->getOption('authorization');
        if ($input->getOption('dbdriver') !== 'mysql' || !preg_match('/^[\w-]+$/D', $database) || $user === '') {
            $output->writeln('Use --dbdriver=mysql, --dbname and --dbuser.');
            return self::INVALID;
        }
        if (!is_string($password)) {
            $output->writeln('Set DB_PASSWORD or pass --dbpassword.');
            return self::INVALID;
        }
        if ($authorization !== null && $authorization !== 'rbac-db') {
            $output->writeln('Use --authorization=rbac-db.');
            return self::INVALID;
        }
        if (!is_file("$root/composer.json") || !is_dir("$root/config/common/di") || !is_file("$root/yii")) {
            $output->writeln('Expected a Yii application with config/common/di and a yii console script.');
            return self::INVALID;
        }

        $packages = ['yiisoft/db-mysql:^2.0'];
        $templates = ['database' => 'common'];
        if ($input->getOption('activerecord')) {
            $packages[] = 'yiisoft/active-record:^1.0';
        }
        if ($input->getOption('authentication')) {
            $packages[] = 'yiisoft/user:^2.3';
            $templates['authentication'] = 'web';
        }
        if ($authorization !== null) {
            $packages[] = 'yiisoft/rbac-db:^2.1';
            $packages[] = 'yiisoft/db-migration:^2.0';
            $templates['rbac'] = 'common';
        }

        $local = "$root/config/gii-local";
        $files = [
            "$local/.gitignore" => "*\n",
            "$local/mysql.json" => json_encode(compact('database', 'user', 'password'), JSON_THROW_ON_ERROR),
        ];
        foreach ($templates as $name => $group) {
            $path = "$root/config/$group/di/gii-$name.php";
            $files[$path] = (string) file_get_contents(dirname(__DIR__, 2) . "/resources/auto-config/$name.php");
        }
        foreach ($files as $path => $contents) {
            if (file_exists($path) && file_get_contents($path) !== $contents) {
                $output->writeln("Cannot overwrite $path. Resolve the conflict and run again.");
                return self::FAILURE;
            }
        }

        $this->runProcess(['composer', 'require', '--no-interaction', ...$packages], $root, $output);
        foreach ($files as $path => $contents) {
            if (!is_file($path)) {
                $this->writeFile($path, $contents);
            }
        }
        $this->runProcess(['composer', 'yii-config-rebuild'], $root, $output);
        if ($authorization !== null) {
            $migrations = $this->aliases->get('@vendor/yiisoft/rbac-db/migrations');
            $this->runProcess([
                PHP_BINARY, 'yii', 'migrate:up', '--force-yes', '--no-interaction',
                "--path=$migrations/items",
                "--path=$migrations/assignments",
            ], $root, $output);
        }
        return self::SUCCESS;
    }

    private function writeFile(string $path, string $contents): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
            throw new RuntimeException("Cannot create $directory.");
        }
        $file = fopen($path, 'xb');
        if ($file === false) {
            throw new RuntimeException("Cannot create $path.");
        }
        try {
            if (!chmod($path, 0600) || fwrite($file, $contents) !== strlen($contents)) {
                throw new RuntimeException("Cannot write $path.");
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * @param list<string> $arguments
     */
    private function runProcess(array $arguments, string $root, OutputInterface $output): void
    {
        $process = new Process($arguments, $root, timeout: null);
        $process->mustRun(static function (string $type, string $data) use ($output): void {
            $output->write($data, false, OutputInterface::OUTPUT_RAW);
        });
    }
}
