<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Generator\Controller;

use Error;
use ErrorException;
use InvalidArgumentException;
use Yiisoft\Yii\Gii\Component\CodeFile\CodeFile;
use Yiisoft\Yii\Gii\Generator\AbstractGenerator;
use Yiisoft\Yii\Gii\GeneratorCommandInterface;

use function sprintf;

/**
 * This generator will generate a controller and one or a few action view files.
 */
final class Generator extends AbstractGenerator
{
    public static function getId(): string
    {
        return 'controller';
    }

    public static function getName(): string
    {
        return 'Controller';
    }

    public static function getDescription(): string
    {
        return 'This generator helps you to quickly generate a new controller class with
            one or several controller actions and their corresponding views.';
    }

    public function getRequiredTemplates(): array
    {
        return [
            'controller.php',
            'view.php',
        ];
    }

    public function doGenerate(GeneratorCommandInterface $command): array
    {
        if (!$command instanceof Command) {
            throw new InvalidArgumentException();
        }

        $files = [];

        $rootPath = $this->aliases->get('@root');

        $codeFile = (new CodeFile(
            $this->getControllerFile($command),
            $this->render($command, 'controller.php'),
        ))->withBasePath($rootPath);
        $files[$codeFile->getId()] = $codeFile;

        $directory = $this->aliases->get($this->getTemplatePath($command));
        foreach ($command->getActions() as $action) {
            $codeFile = (new CodeFile(
                $this->getViewFile($command, $action),
                $this->renderView($command, $directory, $action),
            ))->withBasePath($rootPath);
            $files[$codeFile->getId()] = $codeFile;
        }

        return $files;
    }

    /**
     * @param string $action the action ID
     *
     * @return string the action view file path
     */
    public function getViewFile(Command $command, string $action): string
    {
        $directory = empty($command->getViewsPath()) ? '@views/' : $command->getViewsPath();

        return $this->aliases->get(
            str_replace(
                ['\\', '//'],
                '/',
                sprintf(
                    '%s/%s/%s.php',
                    $directory,
                    $command->getControllerID(),
                    $action,
                ),
            ),
        );
    }

    public static function getCommandClass(): string
    {
        return Command::class;
    }

    private function renderView(Command $command, string $directory, string $action): string
    {
        $path = "$directory/$action.php";
        if (
            $action !== 'controller'
            && preg_match('/^[a-z][a-z0-9]*$/D', $action)
            && is_file($path) && !is_link($path)
        ) {
            try {
                return $this->render($command, "$action.php", ['action' => $action]);
            } catch (Error|ErrorException $error) {
                // Only fall back if the optional template disappeared before require.
                clearstatcache(true, $path);
                if (is_file($path) || !str_contains($error->getMessage(), $path)) {
                    throw $error;
                }
            }
        }

        return $this->render($command, 'view.php', ['action' => $action]);
    }

    /**
     * @return string the controller class file path
     */
    private function getControllerFile(Command $command): string
    {
        $directory = empty($command->getDirectory()) ? '@src/Controller/' : $command->getDirectory();

        return $this->aliases->get(
            str_replace(
                ['\\', '//'],
                '/',
                sprintf(
                    '%s/%s.php',
                    $directory,
                    $command->getControllerClass(),
                ),
            ),
        );
    }
}
