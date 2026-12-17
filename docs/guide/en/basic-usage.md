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

`yiisoft/app` does not define the `@views` alias by default, so either pass `--viewsPath` or define a `@views` alias in
your application.

Generate an Active Record class for an existing table:

```shell
./yii gii:active-record city --namespace=App\\Model --no-interaction
```

The Active Record generator needs a working database connection and the target table must already exist.

## Configure a new Yii application

Use an existing MySQL database on localhost, PHP with PDO MySQL, and the standard `yiisoft/app` layout.
Set `DB_PASSWORD` in your environment to keep the password out of shell history.
You can also pass `--dbpassword`.

```sh
./yii gii:auto-config --dbdriver=mysql --dbname=mysite --dbuser=mysite --activerecord
```

Gii runs Composer, adds DI files and rebuilds the Yii configuration. Omit `--activerecord` for a connection only.
Add either or both options to the same command.

- `--authentication` configures `CurrentUser` with sessions and looks up identities by `user.id`.
  Supply the user table and login flow. Edit `config/web/di/gii-authentication.php` for a different schema.
- `--authorization=rbac-db` configures the RBAC manager and immediately applies the item and assignment migrations.

Gii stores credentials in the Git-ignored file `config/gii-local/mysql.json`.
On other machines, set `DB_NAME`, `DB_USER` and `DB_PASSWORD` if that file is absent.
You can rerun the command to add options. Gii stops if a file it needs to write has changed.
