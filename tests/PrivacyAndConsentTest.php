<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrivacyAndConsentTest extends TestCase
{
    public function test_privacy_page_contains_gdpr_information_and_imprint(): void
    {
        $this->get('/pages/privacy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Abdullah Alaswad')
            ->assertSee('Art. 77 GDPR')
            ->assertSee('https://abdullah-alaswad.link/impressum', false);
    }

    public function test_imprint_is_linked_in_the_footer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('https://abdullah-alaswad.link/impressum', false)
            ->assertSee('Imprint');
    }

    public function test_consent_banner_is_shown_without_a_decision(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="consent-banner"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('Accept')
            ->assertSee('Decline');
    }

    public function test_privacy_page_is_readable_without_accepting_consent(): void
    {
        $this->get('/pages/privacy')
            ->assertOk()
            ->assertDontSee('aria-modal="true"', false);
    }

    public function test_consent_banner_is_hidden_after_a_decision(): void
    {
        $this->withCookie('preferences_consent', 'declined')
            ->get('/')
            ->assertOk()
            ->assertDontSee('id="consent-banner"', false);
    }

    public function test_consent_choice_is_stored_in_a_cookie(): void
    {
        $this->post('/pages/consent', ['consent' => 'accepted'])
            ->assertRedirect()
            ->assertCookie('preferences_consent');
    }

    public function test_language_is_not_persisted_without_consent(): void
    {
        $this->get('/pages/lang/de')
            ->assertOk()
            ->assertSee('Datenschutzerklärung');

        $this->get('/')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertDontSee('Datenschutzerklärung');
    }

    public function test_language_selection_is_preserved_in_links_without_consent(): void
    {
        $this->get('/pages/lang/ar')
            ->assertOk()
            ->assertSee('سياسة الخصوصية')
            ->assertSee('lang=ar', false);

        $this->get('/pages/privacy?lang=ar')
            ->assertOk()
            ->assertSee('سياسة الخصوصية');
    }

    public function test_language_is_persisted_with_consent(): void
    {
        $this->withCookie('preferences_consent', 'accepted')
            ->get('/pages/lang/de')
            ->assertOk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Datenschutzerklärung');
    }
}
