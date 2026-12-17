<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Command;

use RuntimeException;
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
            $views = $directory;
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
        foreach ($mappings as $prefix => $paths) {
            foreach ((array) $paths as $path) {
                $directory = rtrim('@root/' . $path, '/');
                if (count($mappings) === 1 || $this->aliases->get($directory) === $src) {
                    return [$prefix, $directory];
                }
            }
        }
        throw new RuntimeException('Define one Composer PSR-4 mapping or point @src to the application directory.');
    }
}
