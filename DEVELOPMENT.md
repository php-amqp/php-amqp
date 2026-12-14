# PHP AMQP extension development

PHP AMQP comes with a Docker based development environment that offers containers with multiple PHP versions as well
as a properly configured RabbitMQ instance. The development environment supports building the library against multiple
PHP versions in parallel.

## Getting started

To start the development environment, run this command:

```commandline
docker compose up
```

For the impatient to not wait for all containers to finish building, only start a single container:

```commandline
docker compose up debian-83
```

The command will start the development environment in the foreground. This is quite nice as it will conveniently surface
all the logs, especially the RabbitMQ logs.

## The environment

Various development containers are provided:

- `debian-83`: PHP 8.3 on Debian 12 ("Bookworm") with debug build enabled
- `debian-84`: PHP 8.4 on Debian 13 ("Trixie") with debug build enabled
- `debian-85`: PHP 8.5 on Debian 13 ("Trixie") with debug build enabled
- `ubuntu-83` to `ubuntu-85`: PHP 8.3 to 8.5 on Ubuntu 24 ("Noble")
- `centos-83` to `centos-85`: PHP 8.3 to 8.5 on CentOS Stream 10

To enter the container, run this command:

```
docker compose exec debian-83 bash
```

You will automatically land in `/src/build/debian-83`, which is the container specific build dir. The whole source
tree is mounted to `/src`.

### Building the extension

To build the extension, a helper tool is available:

```commandline
pamqp-build
```

Once you have made a change, run `pamqp-build` again. `pamqp-build` will try and only build what is necessary. If you
want to build from scratch, run `pamqp-build`.

🧠 The few development tools available all start with `pamqp-`, so typing `pamqp` and then hitting <kbd>Tab</kbd>
gives you a list of tools available.

### Running tests

Once you have built the extension it’s a good idea to make sure that all tests are passing before you make your change.

Run this command:

```commandline
make test
```

To inspect a test failure, you can view the result file relative from the container build directory, as there is a
symlink available to make that as simple as possible:

```commandline
cat tests/amqp_some_test.out
```

### Run all checks locally

Before pushing a change, run tests, lint and validate stubs, validates argument parsing, and checks formatting of both C
and PHP code:

```commandline
pamqp-check
```

### Formatting

Discussing coding style is as much as it is futile, so PHP AMQP using clang-format to automatically format the source
code. Run this command to format C code:

```commandline
pamqp-format
```

Run this to format the stubs:
```commandline
pamqp-stubs-format
```

### Generating C declarations

Run `phpize` in the repository root before generating headers. The development
containers run `phpize` as part of `pamqp-build`. Repeat `phpize` when switching PHP versions.

Edit the published signatures in `stubs/`, run `infra/tools/pamqp-arginfo` and commit the updated headers
in `generated/`. The tool resolves imports and prepares temporary stubs in `build/arginfo/stubs/`, keeping
the original PHPDoc and static analysis types in the published files. It uses PHP core’s `build/gen_stub.php`
from `phpize`. On the first run, `gen_stub.php` downloads its version of PHP-Parser into `build/`.
Subsequent runs reuse the cached parser. Building the extension uses the committed headers directly.

Each class with its own argument metadata has an entry in `infra/tools/pamqp-arginfo`. The flag enums share
the `Flag` interface signature and the flag sets share the `QueueFlagSet` method table. Integer fields except
`UInt64` share the `Int8` table. `Float64` shares `Float32` and `Bytes` shares `LongString`.
The generator also produces the `ConnectionPool` method table and class registration. Other method tables
stay in C to preserve registration order, shared handlers and aliases.

### Generating ConnectionInfo methods

After changing the field table in `amqp_connection_info.c`, run `infra/tools/pamqp-connection-info-withers`.
It updates the methods that return a copy with one field changed. Keep one field per line in the table.
Commit the generated C code with the field change.

`pamqp-check` and CI run both generators with `--check` to catch stale output.

### Validating stubs

When PHP AMQP’s API changes, it is very important that reflection info is correct and in sync with the stubs. For that
reason `pamqp-stubs-validate` exists to validate that the two sources of information are in sync.

```commandline
pamqp-stubs-validate
```

# Branches

- `develop-3.x`, the default branch, is where 3.x is developed. Pull requests target it unless they fix a 2.x release.
- `develop-2.x` receives bug fixes for 2.x. Fixes that apply to both are merged into `develop-2.x` and then into
  `develop-3.x`.

Releases are cut from the branch of their major version and tagged there.

# Commit messages

PHP AMQP uses [conventional commits](https://www.conventionalcommits.org/), because the changelog is generated from
them. Write the subject as `<type>(<optional scope>): <description>`, for example
`fix(connection): release the socket on close`. Valid types are `build`, `chore`, `ci`, `docs`, `feat`, `fix`, `perf`,
`refactor`, `revert`, `style` and `test`. Mark a breaking change with `!` after the type or scope, or with a
`BREAKING CHANGE:` line in the commit body.

Pull requests are squash merged, so the pull request title becomes the commit subject on the target branch. For a single
commit pull request, GitHub uses the commit subject instead. CI checks both. To check your commits locally, run:

```commandline
pamqp-commits-validate origin/develop-3.x..HEAD
```

# Release management

Say we want to release "2.3.1" next. We check out `develop-2.x`, pull it and run
`./infra/tools/pamqp-release-cut 2.3.1`. Both release commands require a clean checkout at the tip of the matching
remote branch. The cut updates the version numbers and pre-populates the changelog from the conventional commits between
the previous version on that branch and now: features, bug fixes, performance improvements, reverts, documentation and
breaking changes. Build, CI, test, refactoring and chore commits are left out. It will prompt you to edit the changelog,
then writes it to both `CHANGELOG.md` and `package.xml`. Run the printed `git push --atomic` command to publish the
branch and tag together. After it succeeds, upload the archive to PECL. Pushing the tag triggers the Windows workflow,
which builds the DLLs and uploads them to a draft GitHub release with the release's section of `CHANGELOG.md` as
release notes. Review and publish that release.
Run `./infra/tools/pamqp-release-finalize 2.3.2dev` to bring the branch back into development mode afterward.
