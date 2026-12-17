<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Command;

use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Process\Process;
use Yiisoft\Aliases\Aliases;

use function dirname;
use function is_string;
use function strlen;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;
use const LOCK_EX;
use const LOCK_NB;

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
        $path = realpath($root);
        $key = hash('sha256', $path === false ? $root : $path);
        $lock = fopen(sys_get_temp_dir() . "/yii-gii-config-$key.lock", 'c');
        if ($lock === false) {
            throw new RuntimeException('Cannot open the application configuration lock.');
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                $output->writeln('Another setup is running in this application.');
                return self::FAILURE;
            }
            return $this->configureApplication($root, $input, $output);
        } finally {
            fclose($lock);
        }
    }

    private function configureApplication(string $root, InputInterface $input, OutputInterface $output): int
    {
        $authorization = $input->getOption('authorization');
        if ($authorization !== null && $authorization !== 'rbac-db') {
            $output->writeln('Use --authorization=rbac-db.');
            return self::INVALID;
        }
        if (!is_file("$root/composer.json") || !is_dir("$root/config/common/di") || !is_file("$root/yii")) {
            $output->writeln('Expected a Yii application with config/common/di and a yii console script.');
            return self::INVALID;
        }

        $local = "$root/config/gii-local";
        $file = "$local/mysql.json";
        /** @var array{database?: string, user?: string, password?: string} $saved */
        $saved = is_file($file) ? json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) : [];
        $database = (string) ($input->getOption('dbname') ?? $saved['database'] ?? '');
        $user = (string) ($input->getOption('dbuser') ?? $saved['user'] ?? '');
        if ($input->getOption('dbdriver') !== 'mysql' || !preg_match('/^[\w-]+$/D', $database) || $user === '') {
            $output->writeln('Use --dbdriver=mysql, --dbname and --dbuser.');
            return self::INVALID;
        }
        $password = $input->getOption('dbpassword')
            ?? $saved['password'] ?? $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD');
        if (!is_string($password) && $input->isInteractive()) {
            $question = (new Question('Database password: '))
                ->setTrimmable(false)
                ->setHidden(true)
                ->setHiddenFallback(false);
            $password = (new QuestionHelper())->ask($input, $output, $question);
        }
        if (!is_string($password)) {
            $output->writeln('Set DB_PASSWORD or pass --dbpassword.');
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
                $this->writeFile($path, $contents, dirname($path) === $local);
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

    private function writeFile(string $path, string $contents, bool $private): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, $private ? 0700 : 0755, true)) {
            throw new RuntimeException("Cannot create $directory.");
        }
        $temporary = tempnam($directory, '.gii-');
        if ($temporary === false) {
            throw new RuntimeException("Cannot create a temporary file in $directory.");
        }
        try {
            // Publish only complete files and never replace a file created by another process.
            if (
                file_put_contents($temporary, $contents) !== strlen($contents)
                || !chmod($temporary, $private ? 0600 : 0644)
                || !link($temporary, $path)
            ) {
                throw new RuntimeException("Cannot write $path.");
            }
        } finally {
            unlink($temporary);
        }
    }

    /**
     * @param list<string> $arguments
     */
    private function runProcess(array $arguments, string $root, OutputInterface $output): void
    {
        $process = new Process($arguments, $root, timeout: 600);
        $process->mustRun(static function (string $type, string $data) use ($output): void {
            $output->write($data, false, OutputInterface::OUTPUT_RAW);
        });
    }
}
