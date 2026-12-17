Basic Usage
===========

Gii registers JSON API routes under `/gii/api`:

```text
GET  /gii/api/generator
GET  /gii/api/generator/{generator}
POST /gii/api/generator/{generator}/preview
POST /gii/api/generator/{generator}/generate
POST /gii/api/generator/{generator}/diff
```

The built-in generator IDs are:

* `controller` - generates a controller class and action view files.
* `active-record` - generates an Active Record class for an existing database table.

The same generators are available from the console:

```shell
./yii help gii:controller
./yii help gii:active-record
```

Generate a controller:

```shell
./yii gii:controller SampleController --actions=index --viewsPath=@runtime/gii-views --no-interaction
```

Gii writes `index.php` directly to `@runtime/gii-views`. Without `--viewsPath`, a short class name uses
`@views/<controller-id>` if defined. Otherwise the views go in `@src/Controller/<controller-id>`.

To keep the controller and views together under a Composer PSR-4 directory, quote the relative class name.

```sh
./yii gii:controller 'Presentation\Post\PostController' --actions=index --no-interaction
```

With `"App\\": "src/"` this creates `src/Presentation/Post/PostController.php` and `src/Presentation/Post/index.php`.
If another controller already uses the view, set `--viewsPath` explicitly.
If several mappings exist, Gii uses the one matching `@src`. The controller uses `yiisoft/yii-view-renderer`.

Generate an Active Record class for an existing table:

```shell
./yii gii:active-record city --namespace=App\\Model --no-interaction
```

The Active Record generator needs a working database connection and the target table must already exist.
