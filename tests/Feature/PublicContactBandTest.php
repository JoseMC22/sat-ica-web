<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Contact band of the public home.
 *
 * The band used to say that the official details would be published later. It
 * now carries the real office data of the SAT Ica: the seat, how to see it on a
 * map, both attention schedules and the institutional mailbox.
 *
 * @internal
 *
 * @small
 */
class PublicContactBandTest extends TestCase
{
    public function testTheHomeContactBandPublishesTheRealOfficeData(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Sede Central')
            ->assertSee('AV JOSE MATIAS MANZANILLA NRO 421 - URB SAN MIGUEL - Ica - Ica - Ica - Perú')
            ->assertSee('Ver mapa')
            ->assertSee('De lunes a viernes de 8:00 a. m. a 4:30 p. m.')
            ->assertSee('Horario de atención de mesa de partes')
            ->assertSee('href="mailto:sgerencia@satica.gob.pe"', false)
            ->assertSee('href="' . \route('contact.map') . '"', false)
            ->assertDontSee('En preparación')
            ->assertDontSee('se publicará');
    }

    /**
     * The map opens from an internal link: the public <main> cannot carry an
     * external URL and nothing on the home opens a new tab.
     */
    public function testTheMapLinkRedirectsToTheMapInTheSameTab(): void
    {
        $this->get(\route('contact.map'))
            ->assertRedirect('https://www.google.com/maps/search/?api=1&query=' . \rawurlencode('AV JOSE MATIAS MANZANILLA NRO 421 URB SAN MIGUEL Ica Ica Peru'));
    }
}
