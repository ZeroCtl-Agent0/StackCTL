
<section class="text-center py-20">
    <h1 class="text-4xl font-bold mb-4">
        StackCTL Framework
    </h1>

    <p class="text-lg text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
        A minimal PHP framework built for clarity, speed, and real-world development.
    </p>

    <div class="mt-6 flex justify-center gap-4">
        <a href="#getting-started" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            Get Started
        </a>

        <a href="https://stackctl.org/docs" target="_blank"
           class="border px-4 py-2 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
            Documentation
        </a>
    </div>
</section>

<section class="max-w-4xl mx-auto py-12">
    <h2 class="text-2xl font-semibold mb-4">Philosophy</h2>

    <ul class="space-y-2 text-gray-700 dark:text-gray-300">
        <li>• Minimalism over abstraction</li>
        <li>• 1 action = 1 controller = 1 view</li>
        <li>• No hidden magic</li>
        <li>• Built for real-world systems</li>
    </ul>
</section>

<section class="max-w-4xl mx-auto py-12">
    <h2 class="text-2xl font-semibold mb-4">Example</h2>

    <pre class="bg-gray-900 text-green-400 p-4 rounded text-sm overflow-x-auto">
$router->get('/', 'HomeController@welcome');

class HomeController extends BaseController {
    public function welcome() {
        return $this->view('welcome');
    }
}
    </pre>
</section>

<section id="getting-started" class="max-w-4xl mx-auto py-12">
    <h2 class="text-2xl font-semibold mb-4">Getting Started</h2>

    <pre class="bg-gray-900 text-white p-4 rounded text-sm">
git clone https://github.com/ZeroCtl-Agent0/StackCTL
cd StackCTL
composer install
    </pre>
</section>
