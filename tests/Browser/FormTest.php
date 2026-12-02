<?php

namespace Orchestra\Testbench\Dusk\Tests\Browser;

use Illuminate\Http\Request;
use Laravel\Dusk\Browser;
use Orchestra\Testbench\Dusk\TestCase;
use PHPUnit\Framework\Attributes\Test;

class FormTest extends TestCase
{
    /** {@inheritDoc} */
    #[\Override]
    protected function defineRoutes($router)
    {
        $router->get('form', ['uses' => static fn (Request $request) => <<<HTML
            <form method="POST" action="/form" enctype="{$request->query('enctype')}">
                <input type="text" name="name" value="Taylor">
                <input type="text" name="profile[role]" value="Developer">
                <input type="text" name="tags[]" value="laravel">
                <input type="text" name="tags[]" value="dusk">
                <input type="file" name="attachment" dusk="attachment">
                <button type="submit" dusk="submit">Submit</button>
            </form>
            HTML]);

        $router->post('form', ['uses' => static fn (Request $request) => response()->json([
            'input' => $request->except('attachment'),
            'attachment' => $request->hasFile('attachment') ? [
                'name' => $request->file('attachment')->getClientOriginalName(),
                'contents' => trim($request->file('attachment')->get()),
            ] : null,
        ])]);
    }

    #[Test]
    public function can_submit_url_encoded_form()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('form?enctype=application%2Fx-www-form-urlencoded')
            ->click('@submit')
            ->waitForText('"input":')
            ->assertSee('"input":{"name":"Taylor","profile":{"role":"Developer"},"tags":["laravel","dusk"]}')
        );
    }

    #[Test]
    public function can_submit_multipart_form_with_file()
    {
        $this->browse(static fn (Browser $browser) => $browser
            ->visit('form?enctype=multipart%2Fform-data')
            ->attach('@attachment', __FILE__)
            ->click('@submit')
            ->waitForText('"input":')
            ->assertSee('"input":{"name":"Taylor","profile":{"role":"Developer"},"tags":["laravel","dusk"]}')
            ->assertSee('"attachment":{"name":"FormTest.php","contents":"<?php')
        );
    }
}
