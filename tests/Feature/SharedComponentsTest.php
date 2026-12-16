<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Buttons, forms and modals come from the shared package anysio/ui, like in Anysio PMS. */
class SharedComponentsTest extends TestCase
{
    public function test_shared_components_come_from_the_package(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/components/form/primary-button.blade.php'));

        $html = Blade::render('<x-form.primary-button>Save</x-form.primary-button>');

        $this->assertStringContainsString('Save', $html);
        $this->assertStringContainsString('bg-indigo-600', $html);
    }

    public function test_a_file_of_the_hub_itself_is_used_instead_of_the_shared_one(): void
    {
        $file = resource_path('views/components/nav-link.blade.php');
        File::put($file, '<span data-own="hub">{{ $slot }}</span>');

        try {
            Artisan::call('view:clear');
            $this->assertStringContainsString('data-own="hub"', Blade::render('<x-nav-link href="#">Home</x-nav-link>'));
        } finally {
            File::delete($file);
            Artisan::call('view:clear');
        }
    }
}
