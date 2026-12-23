# Laravel Types Generator

I got tired of manually writing TypeScript types for my Laravel APIs, so I built this. It's simple: you tell it exactly what your data looks like, and it generates clean TypeScript interfaces. No magic, no guessing, just straight-forward type generation.

## What This Actually Does

You add an attribute to your Laravel classes (like API resources), define the structure, run a command, and get TypeScript files. That's it.

## Installation

```bash
composer require codemystify/laravel-types-generator
```

If you want to customize the config:
```bash
php artisan vendor:publish --tag=types-generator-config
```

## Quick Example

Here's how I use it in my Laravel API resources:

```php
use Codemystify\TypesGenerator\Attributes\GenerateTypes;

class UserResource extends JsonResource
{
    #[GenerateTypes(
        name: 'User',
        structure: [
            'id' => 'number',
            'name' => 'string',
            'email' => 'string',
            'avatar' => ['type' => 'string', 'optional' => true],
            'created_at' => 'string',
        ]
    )]
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
```

Run the command:
```bash
php artisan types:generate
```

Get this TypeScript file:
```typescript
// user.ts
export interface User {
  id: number;
  name: string;
  email: string;
  avatar?: string;
  created_at: string;
}
```

## How to Define Types

### Basic Types
```php
[
    'title' => 'string',
    'count' => 'number', 
    'active' => 'boolean',
    'data' => 'any',        // Use sparingly
]
```

### Optional Fields
For fields that might not be present:
```php
[
    'bio' => ['type' => 'string', 'optional' => true],  // bio?: string
]
```

### Nullable Fields
For fields that can be null:
```php
[
    'deleted_at' => ['type' => 'string', 'nullable' => true],  // deleted_at: string | null
]
```

### Arrays
```php
[
    'tags' => 'string[]',     // Array of strings
    'users' => 'User[]',      // Array of User interfaces
]
```

### Union Types
```php
[
    'status' => 'string|null',  // status: string | null
]
```

## Real Example: Blog Post API

Here's how I handle a typical blog post resource:

```php
class PostResource extends JsonResource
{
    #[GenerateTypes(
        name: 'Post',
        structure: [
            'id' => 'number',
            'title' => 'string',
            'slug' => 'string',
            'content' => 'string',
            'excerpt' => ['type' => 'string', 'nullable' => true],
            'published' => 'boolean',
            'author' => 'Author',
            'tags' => 'string[]',
            'created_at' => 'string',
            'updated_at' => 'string',
        ],
        types: [
            'Author' => [
                'id' => 'number',
                'name' => 'string',
                'email' => 'string',
                'avatar' => ['type' => 'string', 'optional' => true],
            ]
        ]
    )]
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'excerpt' => $this->excerpt,
            'published' => $this->published,
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'avatar' => $this->user->avatar,
            ],
            'tags' => $this->tags->pluck('name')->toArray(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
```

This generates two clean interfaces:

```typescript
// post.ts
import type { Author } from './author';

export interface Post {
  id: number;
  title: string;
  slug: string;
  content: string;
  excerpt: string | null;
  published: boolean;
  author: Author;
  tags: string[];
  created_at: string;
  updated_at: string;
}

export interface Author {
  id: number;
  name: string;
  email: string;
  avatar?: string;
}
```

## Commands

### Generate Types
```bash
php artisan types:generate
```

### Preview Without Writing Files
```bash
php artisan types:generate --dry-run
```

### Generate Specific Group
```bash
php artisan types:generate --group=api
```

### Show Statistics
```bash
php artisan types:stats
```
It prints the total number of types and the five largest types with their property counts:
```
Type Generation Statistics:
Total types: 36

Largest types:
  Event: 24 properties
```

## Using Groups

I organize my types with groups:

```php
#[GenerateTypes(
    name: 'AdminUser',
    structure: [...],
    group: 'admin'
)]

#[GenerateTypes(
    name: 'PublicPost',
    structure: [...],
    group: 'public'
)]
```

Then generate specific groups:
```bash
php artisan types:generate --group=admin
```

## File Organization

All generated files go to `resources/js/types/` by default. Set the folder with `output.base_path`:

```
resources/js/types/
├── index.ts          # Exports everything
├── user.ts
├── post.ts
├── admin-user.ts
└── ...
```

The `index.ts` file automatically exports everything:
```typescript
export * from './user';
export * from './post';
export * from './admin-user';
```

So in your React/Vue components (this uses the `@` alias for `resources/js` that the Laravel starter kits set up):
```typescript
import { User, Post } from '@/types';
```

## Configuration

The defaults work fine, but you can customize:

```php
// config/types-generator.php
return [
    'sources' => [
        'app/Http/Resources',
        'app/Http/Controllers',
        'app/Models',
    ],

    'output' => [
        'base_path' => 'resources/js/types',
    ],

    'files' => [
        'extension' => 'ts',
        'naming_pattern' => 'kebab-case',
        'add_header_comment' => true,
    ],

    'known_types' => [],

    'paginated' => ['name' => 'PaginatedResource', 'import' => null],
];
```

## Grammar

A structure key and its value can use these forms:

```php
structure: [
    'id' => 'string',
    'tags?' => 'Tag[]',                                   // optional key: tags?: Tag[]
    'owner' => Owner::class.'|null',                       // class name: the #[GenerateTypes] name of that class
    'status' => Status::class,                             // backed enum: 'draft' | 'published'
    'address' => ['line1' => 'string', 'geo?' => ['lat' => 'number']],  // inline shape
    'places' => ['type' => ['name' => 'string'], 'isArray' => true],    // inline shape in an array
]
```

- A key that ends in `?` is optional.
- `Foo::class` gives the name of the `#[GenerateTypes]` attribute on that class. A backed enum gives the union of its values. A pure enum has no values, so the command stops with an error. Use a backed enum.
- An array without a `type` key is an inline shape.
- An array with a `type` key is a definition. Its other keys are `isArray`, `optional` and `nullable`.
- An array that has only `isArray`, `optional` or `nullable` keys has no `type`. The generator skips it and prints a warning.
- `Paginated<T>` is described below.

## Paginated types

Use `Paginated<T>` in a structure to get your own paginated wrapper type:

```php
'events' => 'Paginated<Event>',   // PaginatedResource<Event>
```

Tell the generator which type and module to use. In this example, `resources/js/types/index.ts` exports `PaginatedResource`:

```php
'paginated' => ['name' => 'PaginatedResource', 'import' => '@/types'],
```

The generator adds `import type { PaginatedResource } from '@/types';` to each file that uses it. If `import` is `null` (the default), `Paginated<T>` fails the run with an error.

## Known types

List type names that your TypeScript project declares globally. The unknown-type check then accepts them:

```php
'known_types' => ['Window'],
```

The command stops with exit code 1 if a structure uses a name that is not generated, not built in, and not in this list. This also applies to names inside generics, unions, groups, object types and function types. No file is written.

## When two files define the same type

Two files can define the same type name in `types: [...]`. The generator compares the shapes:

- Identical: one file defines the type. The other file re-exports it.
- One shape is a strict subset of the other: the larger file extends the smaller one.
- The shapes conflict: each file keeps its own copy. The command prints a warning.

```typescript
// subset-a.ts
export interface Shared { id: string; name: string; }

// subset-b.ts
import type { Shared as SharedBase } from './subset-a';
export interface Shared extends SharedBase { extra: number; more: boolean; }
```

With `generate_index` on, `index.ts` uses `export *` for each file. If two files export different copies of one name (the subset and conflict cases), that name is ambiguous in `index.ts`. Import it from its own file.

## Stale files

A full run deletes the `.ts` files in the output folder that have the generator header and that this run did not write. This removes the file of a type you deleted or renamed.

The run does not delete anything in these cases:

- You use `--group`.
- You use `--dry-run`. It lists the files it would delete.
- The run fails, for example on an unknown type.
- `files.add_header_comment` is `false`. Without the header, the generator cannot know that it made the file.

Also:

- A file with CRLF line endings or a BOM does not match the header. The generator never deletes it.
- `index.ts` has its own header. The generator never deletes it.
- A file that you edited by hand but that still has the "Do not edit" header is deleted. Remove the header from files you want to keep.

## Testing resource output

`toMatchType()` checks that an array has the shape that a `#[GenerateTypes]` structure declares. Register it once in `tests/Pest.php`:

```php
use Codemystify\TypesGenerator\Testing\TypeMatcher;

TypeMatcher::register();
```

Then use it with a class or a type name:

```php
expect((new EventResource($event))->resolve(request()))->toMatchType(EventResource::class);
expect($payload)->toMatchType('Event');
```

It reports a missing key, an extra key, and a value of the wrong type. It finds the structure from the `sources` config and keeps the result in a cache. Call `TypeMatcher::flush()` if the sources change during a test run.

Limits:

- `Map`, `Partial`, `Date` and inline `{}` values are not checked.
- An empty array `[]` passes as an empty object.
- `Paginated<T>` is checked with the shape of Laravel's paginator.

## Practical Tips

### 1. Start Simple
Don't try to define everything at once. Start with basic types and add complexity as needed.

### 2. Mirror Your API Exactly
The structure should match exactly what your API returns. Don't overthink it.

### 3. Use Optional vs Nullable Correctly
- `optional: true` - field might not exist in the response
- `nullable: true` - field exists but can be null

### 4. Handle Pagination
```php
#[GenerateTypes(
    name: 'PaginatedPosts',
    structure: [
        'data' => 'Post[]',
        'meta' => 'PaginationMeta',
    ],
    types: [
        'PaginationMeta' => [
            'current_page' => 'number',
            'last_page' => 'number',
            'per_page' => 'number',
            'total' => 'number',
        ]
    ]
)]
```

### 5. Keep It DRY with Shared Types
Define common types once and reuse them:

```php
// In a base resource or dedicated class
'address' => 'Address',

types: [
    'Address' => [
        'street' => 'string',
        'city' => 'string',
        'country' => 'string',
        'postal_code' => 'string',
    ]
]
```

## Why I Built This

I tried other solutions but they were either:
- Too magic (trying to guess types from code)
- Too complicated (requiring tons of configuration)
- Too unreliable (breaking when Laravel code changed)

This approach is explicit and predictable. You define exactly what you want, and you get exactly that. No surprises.

## Troubleshooting

### Types not generating?
- Make sure you're using the attribute in classes that the scanner can find
- Check that your `sources` config includes the right directories
- Run with `--dry-run` to see what would be generated

### Import errors in TypeScript?
- The generator creates proper import statements automatically
- Make sure you're importing from the right path
- Check that the `index.ts` file was generated

### Want to disable the package in production?
The attributes have no runtime impact. Leave them in place.

That's it! Simple, predictable TypeScript type generation for Laravel. No magic, just the types you define.
