# Changelog

All notable changes to this package are in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## 0.8.0 - 2026-12-23

### Breaking

- Removed the `types:analyze` and `types:cleanup` commands.
- Removed the `--no-common` and `--stats` options of `types:generate`.
- Removed the classes `IntelligentTypeAggregator`, `FileTypeDetector`, `AnalyzeTypesCommand` and `CleanupTypesCommand`.
- The constructor of `SimpleTypeGeneratorService` is now `(StructureParser, TypeScriptGenerator)`.
- Renamed `getCollisionWarnings()` to `getConflictWarnings()`.
- Removed these config keys: `aggregation.*`, `performance.*`, `generation.handle_collisions` and `files.backup_old_files`. Keys that stay in your config file are ignored.
- The output changes when two files define the same type. Identical definitions become a re-export. If one definition is a strict subset of the other, the larger file uses `interface X extends XBase`. If the definitions conflict, each file keeps its copy and the command prints a warning.
- A full run now deletes the `.ts` files in the output folder that have the generator header and that the run did not write.
- A nested array without a `type` key was skipped. It is now an inline shape. An array with only `isArray`, `optional` or `nullable` keys is still skipped, with a warning.
- Unknown type names inside generics, unions, groups, object types and function types now stop the command.
- The output of `types:stats` changed.
- `Paginated<...>` in a structure was written as it is. It now becomes the `paginated.name` type. If `paginated.import` is `null`, the command stops with an error, also when `Paginated` is in `known_types`.
- Renamed `TypeRegistry::collisionWarnings()` to `conflictWarnings()`. The `TypeRegistry` constructor now needs a `StructureParser`.

### Added

- The `toMatchType()` Pest expectation. Register it with `TypeMatcher::register()`. Use `TypeMatcher::flush()` to clear its cache.
- The `Paginated<T>` type and the `paginated` config key (`name` and `import`). If `import` is `null`, `Paginated<T>` stops the command with an error.
- Optional keys with a `?` suffix, for example `'tags?' => 'Tag[]'`.
- Class names in a structure, for example `Foo::class`, and backed enums.
- Inline shapes, for example `['line1' => 'string']`.

### Fixed

- Imports now come from the parse tree. The generator finds names inside unions, generics and groups.
- The output folder is read from the config on each run.

## 0.7.2 - 2026-12-23

### Added

- The `known_types` config key. List the type names that your TypeScript project declares globally, so the unknown-type check accepts them.

### Fixed

- A structure that names an unknown type no longer writes broken TypeScript. The command stops with exit code 1 and lists each class, key and type. No file is written, also with `--dry-run`.
- The class name now comes from the class declaration only. Before, the word "class" in a docblock could give the wrong name.
- Only a leading `app/` is removed from a source path. Before, every `app/` in the path was removed.

### Changed

- All types are collected into one sorted registry before any file is written. The first definition of a type still wins.
- Collision warnings go through the console output of the command, not `echo`.

## 0.7.1 - 2026-12-23

### Fixed

- `types:generate` no longer fails when `aggregation.extract_common_types` is `true`. The service called a method that does not exist. The command now catches `Throwable`.
- The command summary no longer reports common type extraction or an index file when the run did not make them.

### Changed

- The default of `aggregation.extract_common_types` is now `false`.

### Tests

- A golden test compares the output for 36 real resource attributes with the expected files.
