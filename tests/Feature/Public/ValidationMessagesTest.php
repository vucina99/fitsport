<?php

namespace Tests\Feature\Public;

/**
 * Form errors must be real sentences in the visitor's language, never raw translation keys.
 */
class ValidationMessagesTest extends PublicTestCase
{
    public function test_serbian_contact_form_errors_are_in_serbian(): void
    {
        $this->createPages();

        $response = $this->from('/kontakt')->post('/kontakt', ['website' => '']);

        $response->assertSessionHasErrors(['name', 'email', 'message', 'consent']);
        $errors = session('errors')->getBag('default');
        $this->assertSame('Polje mejl adresa je obavezno.', $errors->first('email'));
        foreach ($errors->all() as $message) {
            $this->assertStringNotContainsString('validation.', $message);
        }
    }

    public function test_english_contact_form_errors_are_in_english(): void
    {
        $this->createPages();

        $this->from('/en/contact')->post('/en/contact', ['email' => 'not-an-email', 'website' => ''])
            ->assertSessionHasErrors(['email' => 'The email address field must be a valid email address.']);
    }

    public function test_serbian_feedback_form_errors_are_in_serbian(): void
    {
        $this->createPages();

        $this->from('/zalbe-i-sugestije')->post('/zalbe-i-sugestije', ['type' => 'bogus', 'website' => ''])
            ->assertSessionHasErrors(['type' => 'Izabrana vrednost u polju vrsta poruke nije ispravna.']);
    }

    public function test_pagination_and_auth_strings_exist_in_both_languages(): void
    {
        foreach (['sr', 'en'] as $locale) {
            app()->setLocale($locale);
            $this->assertNotSame('pagination.next', __('pagination.next'));
            $this->assertNotSame('auth.throttle', __('auth.throttle', ['seconds' => 30]));
        }
    }
}
