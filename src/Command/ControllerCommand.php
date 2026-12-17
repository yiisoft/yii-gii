<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Command;

use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Yiisoft\Strings\Inflector;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Yii\Gii\Component\CodeFile\CodeFileWriter;
use Yiisoft\Yii\Gii\GiiInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Yiisoft\Yii\Gii\Generator\Controller\Generator;
use Yiisoft\Yii\Gii\GeneratorCommandInterface;
use Yiisoft\Yii\Gii\GeneratorInterface;
use Yiisoft\Yii\Gii\Generator\Controller\Command;

use function count;

use const JSON_THROW_ON_ERROR;
use const LOCK_EX;
use const LOCK_NB;

/**
 * This is the command line version of Gii - a code generator.
 *
 * You can use this command to generate controllers, actions, etc. For example,
 * to generate a controller with some actions, you can run:
 *
 * ```shell
 * $ ./yii gii:controller OrderController --actions=index,view,edit
 * ```
 */
#[AsCommand(name: 'gii:controller')]
final class ControllerCommand extends BaseGenerateCommand
{
    public function __construct(
        GiiInterface $gii,
        CodeFileWriter $codeFileWriter,
        private readonly Aliases $aliases,
    ) {
        parent::__construct($gii, $codeFileWriter);
    }

    public function getGenerator(): GeneratorInterface
    {
        return $this->gii->getGenerator(Generator::getId());
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $root = $this->aliases->get('@root');
        $path = realpath($root);
        $key = hash('sha256', $path === false ? $root : $path);
        $lock = fopen(sys_get_temp_dir() . "/yii-gii-controller-$key.lock", 'c');
        if ($lock === false) {
            throw new RuntimeException('Cannot open the controller generation lock.');
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                $output->writeln('Another controller is being generated in this application.');
                return self::FAILURE;
            }
            return parent::execute($input, $output);
        } finally {
            fclose($lock);
        }
    }

    protected function generateCode(array $files, InputInterface $input, OutputInterface $output): bool
    {
        // Install the controller only after all its views have been written.
        $controller = reset($files);
        if ($controller === false) {
            return true;
        }
        unset($files[$controller->getId()]);
        if (!$input->getOption('viewsPath') && !is_file($controller->getPath())) {
            foreach ($files as $view) {
                if (is_file($view->getPath())) {
                    $output->writeln("View {$view->getRelativePath()} already exists. Specify --viewsPath.");
                    return false;
                }
            }
        }
        $files[$controller->getId()] = $controller;
        return parent::generateCode($files, $input, $output);
    }

    protected function configure(): void
    {
        $this->setDescription('Gii controller generator')
            ->addArgument('controllerClass', InputArgument::REQUIRED, 'Name of the generated controller')
            ->addOption('viewsPath', 'vp', InputArgument::OPTIONAL, 'Controller views path')
            ->addOption('baseClass', 'b', InputArgument::OPTIONAL, 'Controller base class')
            ->addOption('actions', 'a', InputArgument::OPTIONAL, 'Name of the controller actions');
        parent::configure();
    }

    protected function createGeneratorCommand(InputInterface $input): GeneratorCommandInterface
    {
        $actions = $input->getOption('actions');
        $actions = $actions !== null ? explode(',', (string) $actions) : ['index'];

        /**
         * @var string|null $template
         */
        $template = $input->getOption('template');
        $template ??= 'default';

        $name = (string) $input->getArgument('controllerClass');
        $namespace = 'App\\Controller';
        $directory = '@src/Controller';
        $views = (string) $input->getOption('viewsPath');
        $separator = strrpos($name, '\\');
        if ($separator !== false && $separator > 0) {
            [$prefix, $path] = $this->getApplicationMapping();
            $relative = substr($name, 0, $separator);
            $name = substr($name, $separator + 1);
            $namespace = $prefix . $relative;
            $directory = $path . '/' . str_replace('\\', '/', $relative);
            $views = $views ?: $directory;
        } elseif ($views === '' && !isset($this->aliases->getAll()['@views'])) {
            $id = (new Inflector())->pascalCaseToId(substr($name, 0, -10));
            $views = "$directory/$id";
        }

        return new Command(
            controllerNamespace: $namespace,
            controllerClass: $name,
            controllerPath: $directory,
            viewsPath: $views,
            baseClass: (string) $input->getOption('baseClass'),
            actions: $actions,
            template: $template,
        );
    }

    /**
     * @return array{string, string}
     */
    private function getApplicationMapping(): array
    {
        $file = $this->aliases->get('@root/composer.json');
        if (!is_file($file)) {
            throw new RuntimeException("Cannot find $file.");
        }
        /** @var array{autoload?: array{psr-4?: array<string, string|list<string>>}} $composer */
        $composer = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $mappings = $composer['autoload']['psr-4'] ?? [];
        $src = isset($this->aliases->getAll()['@src']) ? $this->aliases->get('@src') : null;
        $fallback = null;
        foreach ($mappings as $prefix => $paths) {
            foreach ((array) $paths as $path) {
                $directory = rtrim('@root/' . $path, '/');
                $fallback ??= [$prefix, $directory];
                if ($this->aliases->get($directory) === $src) {
                    return [$prefix, $directory];
                }
            }
        }
        if (count($mappings) === 1 && $fallback !== null) {
            return $fallback;
        }
        throw new RuntimeException('Define one Composer PSR-4 mapping or point @src to the application directory.');
    }
}
