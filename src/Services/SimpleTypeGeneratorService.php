<?php

namespace Codemystify\TypesGenerator\Services;

use Codemystify\TypesGenerator\Attributes\GenerateTypes;
use Illuminate\Support\Facades\File;
use ReflectionClass;

class SimpleTypeGeneratorService
{
    /** @var array<int, array{class: string, name: string, key: string, reason: string}> */
    private array $skippedKeys = [];

    /** @var array<int, array{class: string, name: string, key: string, type: string}> */
    private array $unknownTypes = [];

    /** @var array<int, string> */
    private array $collisionWarnings = [];

    public function __construct(
        private StructureParser $structureParser,
        private TypeScriptGenerator $typeScriptGenerator,
        private FileTypeDetector $fileTypeDetector
    ) {}

    public function generateTypes(array $options = []): array
    {
        $group = $options['group'] ?? null;
        $dryRun = $options['dry_run'] ?? false;

        $this->skippedKeys = [];
        $this->unknownTypes = [];

        $attributes = $this->discoverAttributes();
        $registry = $this->buildTypeRegistry($attributes);
        $this->collisionWarnings = $registry->collisionWarnings();
        $typeRegistry = $registry->names();
        $emitted = $group ? array_values(array_filter($attributes, fn (array $data): bool => $data['attribute']->group === $group)) : $attributes;

        $this->unknownTypes = $this->findUnknownTypes($emitted, $typeRegistry);
        if (! empty($this->unknownTypes)) {
            return [];
        }

        $results = $this->generateTypeScriptFiles($emitted, $attributes, $typeRegistry, $dryRun);

        if (config('types-generator.generation.generate_index', true) && ! $dryRun && ! empty($results)) {
            $this->generateIndexFile($results);
        }

        return $results;
    }

    /**
     * @return array<int, array{class: string, name: string, key: string, reason: string}>
     */
    public function getSkippedKeys(): array
    {
        return $this->skippedKeys;
    }

    /**
     * @return array<int, array{class: string, name: string, key: string, type: string}>
     */
    public function getUnknownTypes(): array
    {
        return $this->unknownTypes;
    }

    /**
     * @return array<int, string>
     */
    public function getCollisionWarnings(): array
    {
        return $this->collisionWarnings;
    }

    private function buildTypeRegistry(array $attributes): TypeRegistry
    {
        $registry = new TypeRegistry;

        foreach ($attributes as $attributeData) {
            $attribute = $attributeData['attribute'];
            $registry->register($attributeData['class'], $attribute, $this->sanitizeFileName($attribute->name));
        }

        return $registry;
    }

    /**
     * @return array<int, array{class: string, name: string, key: string, type: string}>
     */
    private function findUnknownTypes(array $attributes, array $typeRegistry): array
    {
        $unknown = [];

        foreach ($attributes as $attributeData) {
            $attribute = $attributeData['attribute'];
            $structures = [$attribute->name => $attribute->structure] + $attribute->types;

            foreach ($structures as $name => $structure) {
                $this->structureParser->parse($structure, $typeRegistry);
                $this->structureParser->pullSkippedKeys();

                foreach ($this->structureParser->pullUnknownTypes() as $found) {
                    $unknown[] = ['class' => $attributeData['class'], 'name' => $name] + $found;
                }
            }
        }

        return $unknown;
    }

    private function discoverAttributes(): array
    {
        $attributes = [];
        $sourcePaths = config('types-generator.sources', []);

        foreach ($sourcePaths as $relativePath) {
            // Make path resolution framework-agnostic
            $path = $this->resolvePath($relativePath);
            if (! is_dir($path)) {
                continue;
            }

            $files = File::allFiles($path);
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $attributes = array_merge($attributes, $this->extractAttributesFromFile($file->getPathname()));
            }
        }

        return $attributes;
    }

    private function resolvePath(string $relativePath): string
    {
        // If it's already an absolute path, return as-is
        if (str_starts_with($relativePath, '/') || (PHP_OS_FAMILY === 'Windows' && preg_match('/^[A-Z]:\\\\/', $relativePath))) {
            return $relativePath;
        }

        // Try Laravel's app_path first if available
        if (function_exists('app_path')) {
            return app_path(preg_replace('#^app/#', '', $relativePath));
        }

        // Fallback to base path resolution
        if (function_exists('base_path')) {
            return base_path($relativePath);
        }

        // Final fallback - assume current working directory
        return getcwd().'/'.$relativePath;
    }

    private function getBasePath(): string
    {
        // Try Laravel's base_path first if available
        if (function_exists('base_path')) {
            return base_path();
        }

        // Fallback to current working directory
        return getcwd();
    }

    private function extractAttributesFromFile(string $filePath): array
    {
        $attributes = [];

        // Read the file content and extract the class namespace and name
        $content = file_get_contents($filePath);
        preg_match('/namespace\s+([^;]+);/', $content, $namespaceMatch);
        preg_match('/^\s*(?:final\s+|abstract\s+|readonly\s+)*class\s+(\w+)/m', $content, $classMatch);

        if (empty($namespaceMatch) || empty($classMatch)) {
            return $attributes;
        }

        $className = $namespaceMatch[1].'\\'.$classMatch[1];

        // Skip if class doesn't exist (might be abstract or have dependencies)
        if (! class_exists($className)) {
            return $attributes;
        }

        try {
            $reflection = new ReflectionClass($className);
        } catch (\ReflectionException $e) {
            return $attributes;
        }

        // Extract class-level attributes
        $attributes = array_merge($attributes, $this->extractClassAttributes($reflection, $filePath));

        // Extract method-level attributes
        $attributes = array_merge($attributes, $this->extractMethodAttributes($reflection, $filePath));

        return $attributes;
    }

    private function extractClassAttributes(ReflectionClass $reflection, string $filePath): array
    {
        $attributes = [];

        foreach ($reflection->getAttributes(GenerateTypes::class) as $attribute) {
            $instance = $attribute->newInstance();

            $fileType = $instance->fileType ?? $this->fileTypeDetector->detectFileType($filePath, $reflection->getName());

            $attributes[] = [
                'attribute' => $instance,
                'class' => $reflection->getName(),
                'method' => null,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'target' => 'class',
            ];
        }

        return $attributes;
    }

    private function extractMethodAttributes(ReflectionClass $reflection, string $filePath): array
    {
        $attributes = [];

        foreach ($reflection->getMethods() as $method) {
            foreach ($method->getAttributes(GenerateTypes::class) as $attribute) {
                $instance = $attribute->newInstance();

                $fileType = $instance->fileType ?? $this->fileTypeDetector->detectFileType($filePath, $reflection->getName());

                $attributes[] = [
                    'attribute' => $instance,
                    'class' => $reflection->getName(),
                    'method' => $method->getName(),
                    'file_path' => $filePath,
                    'file_type' => $fileType,
                    'target' => 'method',
                ];
            }
        }

        return $attributes;
    }

    private function generateTypeScriptFiles(array $attributes, array $allAttributes, array $typeRegistry, bool $dryRun): array
    {
        $results = [];
        $basePath = $this->getBasePath();
        $outputPath = $basePath.'/'.$this->fileTypeDetector->getOutputPath().'/';

        // Build a registry of all type names and their file names for cross-references
        $typeToFileMap = [];
        $localTypesPerFile = [];

        foreach ($allAttributes as $attributeData) {
            $attribute = $attributeData['attribute'];
            if (! empty($attribute->structure)) {
                $fileName = $this->sanitizeFileName($attribute->name);
                $typeToFileMap[$attribute->name] = $fileName;
                $localTypesPerFile[$fileName] = [$attribute->name];

                // Also map any related types defined in the attribute
                foreach ($attribute->types as $typeName => $typeStructure) {
                    $typeToFileMap[$typeName] = $fileName;
                    $localTypesPerFile[$fileName][] = $typeName;
                }
            }
        }

        foreach ($attributes as $attributeData) {
            $attribute = $attributeData['attribute'];

            // Check if structure is empty and provide helpful guidance
            if (empty($attribute->structure)) {
                if ($dryRun) {
                    echo "\n⚠️  Warning: {$attribute->name} has no structure defined.\n";
                    echo "   Add a structure array to your #[GenerateTypes] attribute like:\n";
                    echo "   #[GenerateTypes('{$attribute->name}', [\n";
                    echo "       'id' => 'string',\n";
                    echo "       'name' => 'string',\n";
                    echo "       // ... define your type structure\n";
                    echo "   ])]\n\n";
                }

                continue; // Skip types without structure
            }

            // Parse the structure
            $parsedStructure = $this->structureParser->parse($attribute->structure, $typeRegistry);
            $this->recordSkippedKeys($attributeData['class'], $attribute->name);

            // Generate TypeScript interface
            $interface = $this->typeScriptGenerator->generateInterface($attribute->name, $parsedStructure);

            // Generate any related types from the types registry
            $relatedTypes = [];
            foreach ($attribute->types as $typeName => $typeStructure) {
                $parsedTypeStructure = $this->structureParser->parse($typeStructure, $typeRegistry);
                $this->recordSkippedKeys($attributeData['class'], $typeName);
                $relatedTypes[] = $this->typeScriptGenerator->generateInterface($typeName, $parsedTypeStructure);
            }

            // Combine all content
            $content = $this->typeScriptGenerator->generateFileContent(array_merge([$interface], $relatedTypes));

            // Analyze content for cross-references and generate imports
            $currentFileName = $this->sanitizeFileName($attribute->name);
            $currentFileTypes = $localTypesPerFile[$currentFileName] ?? [];
            $imports = $this->generateImportsForContent($content, $typeToFileMap, $currentFileName, $currentFileTypes);

            // Add imports and header comment
            $finalContent = '';

            // Add header comment if enabled
            if (config('types-generator.files.add_header_comment', true)) {
                $finalContent .= "// Auto-generated TypeScript types\n// Generated by Types Generator\n// Do not edit this file manually\n\n";
            }

            // Add imports
            if (! empty($imports)) {
                $finalContent .= implode("\n", $imports)."\n\n";
            }

            // Add main content
            $finalContent .= $content;

            // All files go to the same directory (no type-based separation)
            $fileExtension = config('types-generator.files.extension', 'ts');
            $fileName = $this->sanitizeFileName($attribute->name).'.'.$fileExtension;
            $fullPath = $outputPath.$fileName;

            $results[] = [
                'name' => $attribute->name,
                'path' => $fullPath,
                'content' => $finalContent,
                'file_type' => $attributeData['file_type'],
            ];

            if (! $dryRun) {
                // Create directory if it doesn't exist
                File::ensureDirectoryExists(dirname($fullPath));

                // Write the file
                File::put($fullPath, $finalContent);
            }
        }

        return $results;
    }

    private function recordSkippedKeys(string $class, string $typeName): void
    {
        foreach ($this->structureParser->pullSkippedKeys() as $skipped) {
            $this->skippedKeys[] = ['class' => $class, 'name' => $typeName] + $skipped;
        }
    }

    private function generateImportsForContent(string $content, array $typeToFileMap, string $currentFileName, array $localTypes = []): array
    {
        $imports = [];
        $primitiveTypes = config('types-generator.primitive_types', ['string', 'number', 'boolean', 'any', 'unknown', 'void']);

        // Extract all type references from the content
        preg_match_all('/:\s*([A-Z][a-zA-Z0-9]*(?:\[\])?(?:\s*\|\s*null)?)/', $content, $matches);

        if (empty($matches[1])) {
            return $imports;
        }

        $referencedTypes = array_unique($matches[1]);
        $neededImports = [];

        foreach ($referencedTypes as $typeRef) {
            // Clean up the type reference (remove array notation, null union, etc.)
            $cleanType = preg_replace('/(\[\]|\s*\|\s*null)/', '', trim($typeRef));

            // Skip primitive types
            if (in_array(strtolower($cleanType), array_map('strtolower', $primitiveTypes))) {
                continue;
            }

            // Skip if this type is defined locally in the same file
            if (in_array($cleanType, $localTypes)) {
                continue;
            }

            // Check if this type is defined in another file
            if (isset($typeToFileMap[$cleanType]) && $typeToFileMap[$cleanType] !== $currentFileName) {
                $sourceFile = $typeToFileMap[$cleanType];
                if (! isset($neededImports[$sourceFile])) {
                    $neededImports[$sourceFile] = [];
                }
                $neededImports[$sourceFile][] = $cleanType;
            }
        }

        // Generate import statements
        foreach ($neededImports as $sourceFile => $types) {
            $uniqueTypes = array_unique($types);
            $typesList = implode(', ', $uniqueTypes);
            $imports[] = "import type { {$typesList} } from './{$sourceFile}';";
        }

        return $imports;
    }

    private function sanitizeFileName(string $name): string
    {
        $namingPattern = config('types-generator.files.naming_pattern', 'kebab-case');

        switch ($namingPattern) {
            case 'kebab-case':
                return str($name)->kebab()->toString();
            case 'snake_case':
                return str($name)->snake()->toString();
            case 'camelCase':
                return str($name)->camel()->toString();
            case 'PascalCase':
            default:
                return $name;
        }
    }

    private function generateIndexFile(array $results): void
    {
        $basePath = $this->getBasePath();
        $outputPath = $basePath.'/'.$this->fileTypeDetector->getOutputPath().'/';
        $indexPath = $outputPath.'index.ts';

        $content = "// Auto-generated index file\n// Generated by Types Generator\n\n";

        // Group results by file type
        $groupedResults = [];
        foreach ($results as $result) {
            $fileType = $result['file_type'] ?? 'unknown';
            if (! isset($groupedResults[$fileType])) {
                $groupedResults[$fileType] = [];
            }
            $groupedResults[$fileType][] = $result;
        }

        // Generate exports based on index categories configuration
        $indexCategories = config('types-generator.file_types.index_categories', []);
        foreach ($indexCategories as $categoryName => $fileTypes) {
            $categoryExports = [];

            foreach ($fileTypes as $fileType) {
                if (isset($groupedResults[$fileType])) {
                    foreach ($groupedResults[$fileType] as $result) {
                        $fileName = str_replace('.ts', '', basename($result['path']));
                        $categoryExports[] = "export * from './{$fileName}';";
                    }
                }
            }

            if (! empty($categoryExports)) {
                $content .= "// {$categoryName}\n";
                $content .= implode("\n", $categoryExports)."\n\n";
            }
        }

        // Add any ungrouped types
        $allCategorizedTypes = array_merge(...array_values($indexCategories));
        foreach ($groupedResults as $fileType => $results) {
            if (! in_array($fileType, $allCategorizedTypes)) {
                $content .= "// Other ({$fileType})\n";
                foreach ($results as $result) {
                    $fileName = str_replace('.ts', '', basename($result['path']));
                    $content .= "export * from './{$fileName}';\n";
                }
                $content .= "\n";
            }
        }

        File::put($indexPath, $content);
    }
}
