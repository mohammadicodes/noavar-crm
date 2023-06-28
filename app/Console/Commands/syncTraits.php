<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;

class SyncTraits extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:traits';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'synchronization Traits - Classes || Handlers || (Queries  && Repositories)';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('Synchronization traits ...');
        $folders = [
            // app_path('Classes'),
            // app_path('Commands'),
            // app_path('Handlers'),
            app_path('Queries'),
            // app_path('Repositories'),
        ];
        // $pattern = '/\bfunction\s+([^\(]+)\(([^\)]*)\)\s*{([^}]*)}/';

        foreach ($folders as $folder) {
            $files = File::allFiles($folder);
            $i = 0;
            foreach ($files as $file) {
                if ($file->getExtension() === 'php' && strpos($file->getRealPath(), 'Traits') === false) {
                    $i++;
                    $name = str_replace('.php', '', $file->getRealPath());

                    $fileContents = File::get($file);
                    $className = $this->getClassNameFromString($fileContents);

                    if ($className == '')
                        continue;

                    $reflectionClass = new \ReflectionClass($className);
                    $namespace = $reflectionClass->getNamespaceName();
                    $methods = $reflectionClass->getMethods();

                    $traits = array_keys($reflectionClass->getTraits());

                    $methodsName = [];
                    foreach ($methods as $method) {
                        $functionName = $method->getName();

                        if (in_array($method->getDeclaringClass()->getName() . "\\" . $functionName, $traits))
                            continue;

                        if ($method->getDeclaringClass()->getName() === $className && !$this->isMethodMagic($functionName)) {

                            $traitPath = $name . DIRECTORY_SEPARATOR . "Traits" . DIRECTORY_SEPARATOR . "$functionName.php";

                            if (File::isFile($traitPath)) {
                                $this->warn($traitPath . ' has exists.');
                                exit;
                            }

                            $functionContent = $this->getContentMethod($className, $functionName);
                            $allClassInMethod = $this->getAllClassInMethod($functionContent);

                            $getAllUseInThisClass = $this->getAllUse($this->getTopContentClass($className));

                            if($getAllUseInThisClass && $allClassInMethod){
                                $arr = array_intersect($allClassInMethod, array_map(function ($item) {
                                    return basename($item);
                                }, $allClassInMethod));
                                pdd($getAllUseInThisClass, $allClassInMethod, $arr);
                            }

                            pdd($name, $getAllUseInThisClass);

                            // $modifiers = $this->getMethodModifiers($className, $functionName);
                            // $params = $this->getMethodParameters($className, $functionName);
                            // $methodReturnType = $this->hasReturnStatement($functionContent) ? $this->getMethodReturnTypeAsString($className, $functionName) : "void";
                            // $methods = <<<EOT
                            //     $modifiers function $functionName($params) : $methodReturnType {
                            //         $functionContent
                            //     }

                            // EOT;

                            $artisanParams = [
                                'fileName' => $name,
                                'content' => $functionContent,
                                'name' => $functionName,
                                'namespace' => $className,
                                'traitPath' => $traitPath,
                            ];

                            // pdd($artisanParams);

                            Artisan::call('make:trait', $artisanParams);

                            $methodsName[] = $functionName;

                            $this->line("make:trait Classes $name (created successfully)");
                        }
                    }

                    if (count($methodsName) > 0) {
                        $this->removeMethodsFromFile($className, $methodsName);

                        $this->addTraitsToClass($className, array_map(function ($item) use ($className) {
                            return basename($className) . "\\" . $item;
                        }, $methodsName));

                        if (!$this->checkParentAndLastDirectoryEquals($name)) {
                            File::move("$name.php", $name . DIRECTORY_SEPARATOR . basename($name) . ".php");
                        }
                    }

                    // pdd();
                }
            }
        }
        $this->info('CQRS created successfully.');

        return true;
    }


    protected function checkParentAndLastDirectoryEquals($directoryPath)
    {
        $lastDirectory = basename($directoryPath); // نام آخرین دایرکتوری
        $parentDirectory = basename(dirname($directoryPath)); // نام دایرکتوری بالایی

        return ($lastDirectory === $parentDirectory) ? true : false;
    }

    protected function getContentMethod($className, $methodName)
    {
        $reflectionMethod = new \ReflectionMethod($className, $methodName);
        $methodStartLine = $reflectionMethod->getStartLine();
        $methodEndLine = $reflectionMethod->getEndLine();

        $filename = $reflectionMethod->getFileName();
        $fileContents = file_get_contents($filename);

        $lines = explode("\n", $fileContents);
        $methodLines = array_slice($lines, $methodStartLine - 1, $methodEndLine - $methodStartLine + 1);
        $trimmedContents = trim(implode("\n", $methodLines));

        // // Check if the first character is '{' and remove it
        // if ($trimmedContents[0] === '{') {
        //     $trimmedContents = substr($trimmedContents, 1);
        // }

        // // Check if the last character is '}' and remove it
        // if ($trimmedContents[strlen($trimmedContents) - 1] === '}') {
        //     $trimmedContents = substr($trimmedContents, 0, -1);
        // }

        return trim($trimmedContents);
    }

    protected function getContentClass($className)
    {
        $reflectionClass = new \ReflectionClass($className);
        $methodStartLine = $reflectionClass->getStartLine();
        $methodEndLine = $reflectionClass->getEndLine();

        $filename = $reflectionClass->getFileName();
        $fileContents = file_get_contents($filename);

        $lines = explode("\n", $fileContents);
        $methodLines = array_slice($lines, $methodStartLine - 1, $methodEndLine - $methodStartLine + 1);
        $trimmedContents = trim(implode("\n", $methodLines));

        // // Check if the first character is '{' and remove it
        // if ($trimmedContents[0] === '{') {
        //     $trimmedContents = substr($trimmedContents, 1);
        // }

        // // Check if the last character is '}' and remove it
        // if ($trimmedContents[strlen($trimmedContents) - 1] === '}') {
        //     $trimmedContents = substr($trimmedContents, 0, -1);
        // }

        return trim($trimmedContents);
    }

    protected function getTopContentClass($className)
    {
        $reflectionClass = new \ReflectionClass($className);
        $methodStartLine = $reflectionClass->getStartLine();
        $methodEndLine = $reflectionClass->getEndLine();

        $filename = $reflectionClass->getFileName();
        $fileContents = file_get_contents($filename);

        $lines = explode("\n", $fileContents);
        $methodLines = array_slice($lines, 0, $methodStartLine-1);
        $trimmedContents = trim(implode("\n", $methodLines));

        // // Check if the first character is '{' and remove it
        // if ($trimmedContents[0] === '{') {
        //     $trimmedContents = substr($trimmedContents, 1);
        // }

        // // Check if the last character is '}' and remove it
        // if ($trimmedContents[strlen($trimmedContents) - 1] === '}') {
        //     $trimmedContents = substr($trimmedContents, 0, -1);
        // }

        return trim($trimmedContents);
    }

    protected function getAllClassInMethod($content): array
    {
        preg_match_all('/new\s+([^\s(]+)/', $content, $allNew);
        preg_match_all('/([^\s]+)::/', $content, $allStatic);

        $result = array_filter(
            array_map(function ($item) {
                return trim(str_replace(['"', "'", '(', ')', ':', ';'], '', $item));
            }, array_unique(array_merge($allNew[1] ?? [], $allStatic[1] ?? []))),
            function ($item) {
                return !empty($item);
            }
        );

        return $result;
    }

    protected function getAllUse($content): array
    {
        preg_match_all('/use\s+([^\s;]+)/', $content, $allUses);

        $result = array_filter(
            array_map(function ($item) {
                return trim(str_replace(['"', "'", '(', ')', ':', ';'], '', $item));
            }, array_unique($allUses[1] ?? [])),
            function ($item) {
                return !empty($item);
            }
        );

        return $result ?? [];
    }

    protected function addTraitsToClass($className, $traits)
    {
        $reflectionClass = new \ReflectionClass($className);
        $methodStartLine = $reflectionClass->getStartLine();

        $filename = $reflectionClass->getFileName();

        $lines = file($filename);

        $updatedLines = [];

        foreach ($lines as $lineNumber => $line) {
            $updatedLines[] = $line;

            if ($lineNumber === $methodStartLine) {
                foreach ($traits as $trait) {
                    $updatedLines[] = "    use " . $trait . ";\n";
                }
            }
        }

        $updatedContent = implode('', $updatedLines);
        file_put_contents($filename, $updatedContent);
    }

    protected function removeMethodsFromFile($className, $methodNames)
    {
        $reflectionClass = new \ReflectionClass($className);
        $filename = $reflectionClass->getFileName();
        $lines = file($filename);
        $updatedLines = [];

        foreach ($lines as $lineNumber => $line) {
            $removeLine = false;

            foreach ($methodNames as $methodName) {
                $reflectionMethod = $reflectionClass->getMethod($methodName);
                $startLine = $reflectionMethod->getStartLine();
                $endLine = $reflectionMethod->getEndLine();

                if ($lineNumber + 1 >= $startLine && $lineNumber + 1 <= $endLine) {
                    $removeLine = true;
                    break;
                }
            }

            if (!$removeLine) {
                $updatedLines[] = $line;
            }
        }

        $updatedContent = implode('', $updatedLines);
        file_put_contents($filename, $updatedContent);
    }

    protected function getNamespaceOfClass($className)
    {
        $reflectionClass = new \ReflectionClass($className);
        return $reflectionClass->getNamespaceName();
    }

    protected function getMethodModifiers($className, $methodName)
    {
        $reflection = new \ReflectionMethod($className, $methodName);

        $details = "";

        if ($reflection->isAbstract()) {
            $details .= "abstract ";
        }

        if ($reflection->isFinal()) {
            $details .= "final ";
        }

        if ($reflection->isPrivate()) {
            $details .= "private ";
        } elseif ($reflection->isProtected()) {
            $details .= "protected ";
        } else {
            $details .= "public ";
        }

        if ($reflection->isStatic()) {
            $details .= "static ";
        }

        return trim($details);
    }

    protected function isMethodMagic($methodName)
    {
        return (strpos($methodName, '__') === 0) ? true : false;
    }

    protected function getMethodParameters($className, $methodName)
    {
        $reflection = new \ReflectionMethod($className, $methodName);

        $parameters = $reflection->getParameters();

        $result = [];
        foreach ($parameters as $parameter) {
            $name = $parameter->getName();
            $type = $this->getParameterType($parameter);

            $name = "\$$name";
            if ($parameter->isPassedByReference())
                $name = "&$name";

            if ($parameter->isDefaultValueAvailable())
                $name = "$name = " . $parameter->getDefaultValueConstantName();

            $result[] = "$type $name";
        }

        return join(',', $result);
    }

    public function getParameterType(\ReflectionParameter $parameter): string
    {

        $type = $parameter->getType();

        return $type === null ? 'mixed' : $type->getName();
    }

    public function getMethodReturnTypeAsString($className, $methodName)
    {
        $reflectionMethod = new \ReflectionMethod($className, $methodName);
        $returnType = $reflectionMethod->getReturnType();

        return $returnType === null ? "mixed" : $returnType->getName();
    }

    public function hasReturnStatement(string $text): bool
    {
        return strpos($text, 'return ') !== false;
    }

    protected function getClassNameFromString($fileContents)
    {
        // الگو برای پیدا کردن namespace
        $namespacePattern = '/namespace\s+([^;]+);/';

        // الگو برای پیدا کردن نام کلاس
        $classPattern = '/\bclass\s+(\w+)/';

        // جستجو برای namespace
        preg_match($namespacePattern, $fileContents, $namespaceMatches);
        $namespace = isset($namespaceMatches[1]) ? trim($namespaceMatches[1]) : '';

        // جستجو برای نام کلاس
        preg_match($classPattern, $fileContents, $classMatches);
        $className = isset($classMatches[1]) ? trim($classMatches[1]) : '';

        if (!empty($className)) {
            // ادغام namespace و نام کلاس
            if (!empty($namespace)) {
                $className = $namespace . '\\' . $className;
            }

            return $className;
        }

        return null; // نام کلاس پیدا نشد
    }

    public function trimLines($text)
    {
        // تقسیم رشته به خطوط
        $lines = explode("\n", $text);

        // تریم هر خط
        foreach ($lines as &$line) {
            $line = trim($line);
        }

        // ترکیب خطوط به رشته جدید
        $trimmedText = implode("\n  ", $lines);

        return $trimmedText;
    }
}