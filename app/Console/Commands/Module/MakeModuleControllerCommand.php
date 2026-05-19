<?php

namespace App\Console\Commands\Module;

use Illuminate\Support\Str;

class MakeModuleControllerCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:module-controller {module} {name} 
                            {--api : Exclude the create and edit methods from the controller}
                            {--type= : Manually specify the controller stub file to use}
                            {--force : Create the class even if the controller already exists}
                            {--invokable : Generate a single method, invokable controller class}
                            {--model= : Generate a resource controller for the given model}
                            {--parent= : Generate a nested resource controller class}
                            {--resource : Generate a resource controller class}
                            {--singleton : Generate a singleton resource controller class}
                            {--requests : Generate FormRequest classes for store and update}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new controller class in a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');

        $this->validateModule($module);

        $this->createController($module, $name);

        if ($this->option('requests')) {
            $this->createRequests($module, $name);
        }
    }

    /**
     * Create the controller file
     *
     * @param string $module
     * @param string $name
     * @return void
     */
    protected function createController(string $module, string $name): void {
        $namespace = explode('/', $name);
        $className = array_pop($namespace);
        $namespace = implode('/', $namespace);

        $controllerName = Str::studly(str_replace('Controller', '', $className) . 'Controller');
        $controllerPath = $this->getModulePath($module) . "/App/Http/Controllers/$namespace/{$controllerName}.php";

        if (file_exists($controllerPath) && !$this->option('force')) {
            $this->components->error("Controller [{$name}] already exists in module [{$module}]!");
            return;
        }

        $stub = $this->getControllerStub();
        $namespace = str_replace('/', '\\', $namespace);
        $namespace = $namespace != ''
            ? "\\$namespace"
            : '';
        $newNamespace = $this->getModuleNamespace($module, "App\\Http\\Controllers$namespace");

        $replacements = [
            'namespace' => $newNamespace,
            'class' => $controllerName,
            'model' => $this->getModelName(),
            'modelVariable' => $this->getModelVariable(),
            'modelNamespace' => $this->getModelNamespace($module, $namespace),
        ];

        $content = $this->replaceStubPlaceholders($stub, $replacements);
        $this->writeFile($controllerPath, $content);

        $this->components->info("Controller [{$name}] created successfully in module [{$module}].");
    }

    /**
     * Create request classes if requested
     *
     * @param string $module
     * @param string $name
     * @return void
     */
    protected function createRequests(string $module, string $name): void {
        $modelName = str_replace('Controller', '', $name);

        $this->call('make:module-request', [
            'module' => $module,
            'name' => "Store{$modelName}Request",
        ]);

        $this->call('make:module-request', [
            'module' => $module,
            'name' => "Update{$modelName}Request",
        ]);
    }

    /**
     * Get the controller stub content
     *
     * @return string
     */
    protected function getControllerStub(): string {
        if ($this->option('invokable')) {
            return $this->getInvokableStub();
        } elseif ($this->option('resource')) {
            return $this->getResourceStub();
        } elseif ($this->option('api')) {
            return $this->getApiResourceStub();
        }

        return $this->getPlainStub();
    }

    /**
     * Get plain controller stub
     *
     * @return string
     */
    protected function getPlainStub(): string {
        return '<?php

namespace {{ namespace }};

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class {{ class }} extends Controller
{
    //
}';
    }

    /**
     * Get invokable controller stub
     *
     * @return string
     */
    protected function getInvokableStub(): string {
        return '<?php

namespace {{ namespace }};

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class {{ class }} extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        //
    }
}';
    }

    /**
     * Get resource controller stub
     *
     * @return string
     */
    protected function getResourceStub(): string {
        $modelImport = $this->option('model') ? "use {{ modelNamespace }};\\n" : '';
        $modelType = $this->option('model') ? '{{ model }} ' : '';

        return "<?php

namespace {{ namespace }};

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\Request;
{$modelImport}
class {{ class }} extends Controller {
    /**
     * Display a listing of the resource.
     */
    public function index() {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create() {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request \$request) {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show({$modelType}\${{ modelVariable }}) {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit({$modelType}\${{ modelVariable }}) {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request \$request, {$modelType}\${{ modelVariable }}) {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy({$modelType}\${{ modelVariable }}) {
        //
    }
}";
    }

    /**
     * Get API resource controller stub
     *
     * @return string
     */
    protected function getApiResourceStub(): string {
        $modelImport = $this->option('model') ? "use {{ modelNamespace }};\\n" : '';
        $modelType = $this->option('model') ? '{{ model }} ' : '';

        return "<?php

namespace {{ namespace }};

use App\\Http\\Controllers\\Controller;
use Illuminate\\Http\\Request;
{$modelImport}
class {{ class }} extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request \$request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show({$modelType}\${{ modelVariable }})
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request \$request, {$modelType}\${{ modelVariable }})
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy({$modelType}\${{ modelVariable }})
    {
        //
    }
}";
    }

    /**
     * Get the model name
     *
     * @return string
     */
    protected function getModelName(): string {
        return $this->option('model') ?: 'Model';
    }

    /**
     * Get the model variable name
     *
     * @return string
     */
    protected function getModelVariable(): string {
        $model = $this->getModelName();
        return Str::camel($model);
    }

    /**
     * Get the model namespace
     *
     * @param string $module
     * @return string
     */
    protected function getModelNamespace(string $module): string {
        return $this->getModuleNamespace($module, 'App\\Models\\' . $this->getModelName());
    }
}