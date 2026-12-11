<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class HomeContactModalTest extends TestCase
{
    public function test_hero_has_accessible_modal_buttons_and_contact_form(): void
    {
        $this->view('includes.headmenu', ['errors' => new ViewErrorBag()])
            ->assertSee('data-bs-target="#aboutModal"', false)
            ->assertSee('data-bs-target="#contactModal"', false)
            ->assertSee('aria-label="About Us"', false)
            ->assertSee('aria-label="Contact Us"', false)
            ->assertSee('action="'.route('contact_us').'"', false)
            ->assertSee('name="g-recaptcha-response"', false)
            ->assertSee('name="contact_modal" value="1"', false);
    }

    public function test_invalid_modal_submission_returns_with_errors_and_input(): void
    {
        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'invalid',
        ])->assertRedirect('/en')
            ->assertSessionHasErrorsIn('contact', ['email', 'message', 'g-recaptcha-response'])
            ->assertSessionHasInput('name', 'Guest');
    }

    public function test_contact_modal_reopens_with_validation_errors(): void
    {
        $errors = new ViewErrorBag();
        $errors->put('contact', new MessageBag(['email' => ['Invalid email.']]));

        $this->view('includes.headmenu', ['errors' => $errors])
            ->assertSee('Invalid email.')
            ->assertSee("bootstrap.Modal.getOrCreateInstance(document.getElementById('contactModal')).show()", false);
    }

    public function test_valid_modal_submission_returns_with_success_message(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);
        Mail::shouldReceive('send')->once();

        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'token',
        ])->assertRedirect('/en')->assertSessionHas('contact_status', 'Your message has been sent. Thank you!');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret' && $request['response'] === 'token');
    }

    public function test_failed_recaptcha_does_not_send_email(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false, 'error-codes' => ['timeout-or-duplicate'],
        ])]);
        Mail::shouldReceive('send')->never();

        $this->from('/en')->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'expired-token',
        ])->assertRedirect('/en')
            ->assertSessionHasErrorsIn('contact', ['g-recaptcha-response' => 'Security verification failed. Please try again.']);
    }

    public function test_invalid_recaptcha_secret_is_reported(): void
    {
        config(['services.recaptcha.secret_key' => 'test-secret']);
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false, 'error-codes' => ['invalid-input-secret'],
        ])]);
        Mail::shouldReceive('send')->never();
        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('The reCAPTCHA verification is incorrectly configured.');

        $this->post(route('contact_us'), [
            'contact_modal' => '1', 'name' => 'Guest', 'email' => 'guest@example.test',
            'subject' => 'Question', 'message' => 'Hello', 'g-recaptcha-response' => 'token',
        ]);
    }
}
