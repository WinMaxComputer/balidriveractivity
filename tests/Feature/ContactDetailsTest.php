<?php

namespace Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ContactDetailsTest extends TestCase
{
    public function test_about_page_and_footer_use_the_public_contact_number(): void
    {
        $this->get('/en/about-us')->assertOk()
            ->assertSee('+62 853-5305-9998')
            ->assertSee('phone=6285353059998&amp;text=Halo', false)
            ->assertSee('phone=6285353059998&amp;text=Hello', false)
            ->assertSee('assets/img/wa.png?v=', false);
    }

    public function test_contact_page_uses_the_public_contact_number(): void
    {
        $this->view('pages.contact', ['errors' => new ViewErrorBag()])
            ->assertSee('+62 853-5305-9998')
            ->assertSee('phone=6285353059998&amp;text=Halo', false);
    }
}
