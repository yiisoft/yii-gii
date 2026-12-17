<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Tests\Generators;

use Yiisoft\Injector\Injector;
use Yiisoft\Yii\Gii\Exception\InvalidGeneratorCommandException;
use Yiisoft\Yii\Gii\Generator\Controller\Command;
use Yiisoft\Yii\Gii\Generator\Controller\Generator;
use Yiisoft\Yii\Gii\ParametersProvider;
use Yiisoft\Yii\Gii\Tests\TestCase;

use function dirname;

final class ControllerGeneratorTest extends TestCase
{
    public function testValidGenerator(): void
    {
        $generator = $this->createGenerator();
        $command = new Command(
            template: 'default',
            controllerClass: 'TestController',
            actions: ['index', 'edit', 'view'],
        );

        $files = $generator->generate($command);

        $this->assertNotEmpty($files);
    }

    public function testInvalidGenerator(): never
    {
        $generator = $this->createGenerator(
            templates: [
                'default' => dirname(__DIR__ . '../templates'),
            ],
        );
        $command = new Command(
            template: 'test',
            controllerClass: 'Wr0ngContr0ller',
            actions: ['index', 'ed1t', 'view'],
        );

        $this->expectException(InvalidGeneratorCommandException::class);
        $files = $generator->generate($command);

        //        $this->assertFalse($result->isValid(), print_r($result->getErrors(), true));

        // TODO: fix test
        $this->markTestIncomplete('The template should be incomplete.'); // but why?
        //        $this->assertNotEmpty($result->getAttributeErrorMessages('template'));
        $this->assertNotEmpty($result->getAttributeErrorMessages('controllerClass'));
    }

    public function testCustomTemplate(): void
    {
        $generator = $this->createGenerator(
            templates: [
                Generator::getId() => [
                    'custom' => '@src/templates/controller',
                ],
            ],
        );
        $command = new Command(
            template: 'custom',
            controllerClass: 'TestController',
            actions: ['index', 'edit', 'view'],
        );

        $files = $generator->generate($command);
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $expected = basename($file->getPath()) === 'edit.php' ? 'Edit edit' : '';
            $this->assertSame($expected, $file->getContent());
        }
    }

    public function testRejectsActionPath(): void
    {
        $generator = $this->createGenerator();

        $this->expectException(InvalidGeneratorCommandException::class);
        $generator->generate(new Command(actions: ['../controller']));
    }

    public function testActionTemplateOutsideDirectoryIsIgnored(): void
    {
        $root = __DIR__ . '/../runtime';
        mkdir("$root/templates");
        touch("$root/templates/controller.php");
        file_put_contents("$root/templates/view.php", 'fallback');
        file_put_contents("$root/other.php", 'outside');
        if (!@symlink("$root/other.php", "$root/templates/index.php")) {
            $this->markTestSkipped('Symbolic links are unavailable.');
        }
        $generator = $this->createGenerator(templates: ['controller' => ['custom' => "$root/templates"]]);

        $files = $generator->generate(new Command(template: 'custom'));

        $this->assertContains('fallback', array_map(static fn($file) => $file->getContent(), $files));
    }

    private function createGenerator(...$params): Generator
    {
        $injector = new Injector(
            $this->getContainer([
                ParametersProvider::class => new ParametersProvider(...$params),
            ]),
        );

        return $injector->make(Generator::class);
    }
}
