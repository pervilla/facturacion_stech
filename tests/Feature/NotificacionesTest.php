<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\NotificacionInterna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_notificacion_interna_solo_usa_database_por_defecto(): void
    {
        config([
            'services.notificaciones.email_interno' => false,
            'services.notificaciones.whatsapp_interno' => false,
        ]);
        Notification::fake();

        $user = User::factory()->create(['telefono' => '987654321']);
        $user->notify(new NotificacionInterna('Titulo', 'Mensaje', '/admin/comprobantes'));

        Notification::assertSentTo($user, NotificacionInterna::class, function ($notification, $channels) {
            return $channels === ['database'];
        });
    }

    public function test_canales_email_y_whatsapp_se_agregan_si_estan_habilitados(): void
    {
        config([
            'services.notificaciones.email_interno' => true,
            'services.notificaciones.whatsapp_interno' => true,
        ]);
        Notification::fake();

        $user = User::factory()->create(['telefono' => '987654321']);
        $user->notify(new NotificacionInterna('Titulo', 'Mensaje', '/admin/comprobantes'));

        Notification::assertSentTo($user, NotificacionInterna::class, function ($notification, $channels) {
            return in_array('database', $channels, true)
                && in_array('mail', $channels, true)
                && in_array(WhatsAppChannel::class, $channels, true);
        });
    }

    public function test_whatsapp_channel_envia_mensaje_a_cloud_api(): void
    {
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.api_url' => 'https://graph.facebook.com/v21.0',
            'services.whatsapp.phone_number_id' => '123456',
            'services.whatsapp.token' => 'tok-wa',
            'services.whatsapp.default_country_code' => '51',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]], 200),
        ]);

        $user = User::factory()->create(['telefono' => '987654321']);
        (new WhatsAppChannel())->send($user, new NotificacionInterna('Titulo', 'Mensaje de prueba', 'https://example.test/x'));

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_contains($request->url(), '/123456/messages')
                && $request->hasHeader('Authorization', 'Bearer tok-wa')
                && ($data['to'] ?? null) === '51987654321'
                && ($data['type'] ?? null) === 'text'
                && str_contains($data['text']['body'] ?? '', 'Mensaje de prueba');
        });
    }

    public function test_whatsapp_channel_no_envia_si_esta_deshabilitado(): void
    {
        config(['services.whatsapp.enabled' => false]);
        Http::fake();

        $user = User::factory()->create(['telefono' => '987654321']);
        (new WhatsAppChannel())->send($user, new NotificacionInterna('Titulo', 'Mensaje'));

        Http::assertNothingSent();
    }

    public function test_endpoints_y_campana_de_notificaciones(): void
    {
        $user = User::factory()->create();
        $user->notify(new NotificacionInterna('Nueva', 'Mensaje 1', '/admin/comprobantes'));
        $user->notify(new NotificacionInterna('Otra', 'Mensaje 2'));

        $this->actingAs($user)
            ->getJson('/admin/notificaciones/no-leidas')
            ->assertOk()
            ->assertJsonPath('no_leidas', 2)
            ->assertJsonCount(2, 'items');

        $this->actingAs($user)
            ->get('/admin/notificaciones')
            ->assertOk()
            ->assertSee('navbarNotificaciones', false)
            ->assertSee('Nueva');

        $primera = $user->notifications()->first();

        $this->actingAs($user)
            ->postJson('/admin/notificaciones/'.$primera->id.'/leer')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($user)
            ->getJson('/admin/notificaciones/no-leidas')
            ->assertJsonPath('no_leidas', 1);

        $this->actingAs($user)
            ->postJson(route('admin.notificaciones.leer-todas'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/admin/notificaciones/no-leidas')
            ->assertJsonPath('no_leidas', 0);
    }

    public function test_perfil_guarda_telefono_para_whatsapp(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.profile.update'), [
                'name' => 'Usuario Prueba',
                'email' => $user->email,
                'telefono' => '999111222',
            ])
            ->assertRedirect();

        $this->assertSame('999111222', $user->fresh()->telefono);
    }
}
