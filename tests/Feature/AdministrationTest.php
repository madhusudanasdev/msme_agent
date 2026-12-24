<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'test-password-only';

    public function test_account_roles_have_separate_routes_and_admins_land_on_scheme_documents(): void
    {
        $admin = $this->account('Admin', 'admin@example.test', admin: true);
        $business = $this->account('Business Owner', 'owner@example.test');

        $this->withSession(['url.intended' => route('dashboard')])->post('/login', [
            'email' => $admin->email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/admin/scheme-documents');
        $this->get('/admin/scheme-documents')->assertOk()->assertSee('MSME Administration')->assertSee('Users')->assertDontSee('Monthly history');
        $this->get('/admin/users')->assertOk();
        $this->get('/dashboard')->assertForbidden();
        $this->get('/')->assertForbidden();
        $this->post('/analyze')->assertForbidden();
        $this->get('/months')->assertForbidden();
        $this->get('/profile')->assertForbidden();
        $this->put('/profile')->assertForbidden();
        $this->post('/schemes/search')->assertForbidden();
        $this->put('/admin/users/'.$admin->id.'/status', ['status' => 'suspended'])->assertNotFound();
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['email' => $business->email, 'password' => self::PASSWORD])->assertRedirect('/months');
        $this->get('/dashboard')->assertOk();
        $this->get('/profile')->assertOk();
        $this->get('/months')->assertRedirect('/profile');
        $this->get('/schemes')->assertOk();
        $this->get('/admin/scheme-documents')->assertForbidden();
        $this->post('/admin/scheme-documents')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->put('/admin/users/'.$business->id.'/status', ['status' => 'suspended'])->assertForbidden();
        $this->assertNull($business->fresh()->suspended_at);
    }

    public function test_users_search_and_pagination_list_business_account_fields_only(): void
    {
        $admin = $this->account('Admin Birch', 'admin-birch@example.test', admin: true);
        $owner = $this->account('Birch Workshop', 'accounts@example.test');
        $owner->businessProfile()->create([
            'business_name' => 'Confidential profile name',
            'state' => 'West Bengal',
            'sector' => 'Manufacturing',
            'udyam_status' => 'Registered',
        ]);

        $this->actingAs($admin)->get('/admin/users?q=Birch')->assertOk()
            ->assertSee('Birch Workshop')->assertSee('accounts@example.test')->assertSee('Registered date')->assertSee('Active')
            ->assertDontSee('Admin Birch')->assertDontSee('Confidential profile name');
        $this->get('/admin/users?q=accounts%40example.test')->assertOk()->assertSee('Birch Workshop');
        $this->get('/admin/users?q=%25')->assertOk()->assertSee('No matching business accounts.');

        for ($i = 0; $i < 21; $i++) {
            User::create(['name' => 'Paging '.$i, 'email' => "paging-$i@example.test", 'password' => $owner->password]);
        }

        $this->get('/admin/users?q=Paging')->assertOk()->assertSee('Page 1 of 2')->assertSee('Paging 20')
            ->assertDontSee('Paging 0')->assertSee('q=Paging&amp;page=2', false);
        $this->get('/admin/users?q=Paging&page=2')->assertOk()->assertSee('Page 2 of 2')->assertSee('Paging 0');
    }

    public function test_suspension_revokes_existing_sessions_and_reactivation_requires_a_new_login(): void
    {
        $admin = $this->account('Administrator', 'admin@example.test', admin: true);
        $business = $this->account('Business', 'business@example.test');
        $credentials = ['email' => $business->email, 'password' => self::PASSWORD];
        $guardKey = Auth::guard()->getName();
        $statusUrl = '/admin/users/'.$business->id.'/status';

        $this->post('/login', $credentials)->assertRedirect('/months');
        $this->get('/profile')->assertOk();

        $this->actingAs($admin)->put($statusUrl, ['status' => 'suspended'])->assertRedirect('/admin/users');
        Auth::forgetGuards();
        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
        $this->from('/login')->post('/login', $credentials)->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Your account is suspended. Contact your administrator to request reactivation.']);
        $this->get('/login')->assertSee('Your account is suspended. Contact your administrator to request reactivation.');
        $this->post('/login', array_replace($credentials, ['password' => 'wrong-password']))
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        $this->assertGuest();

        $this->actingAs($admin)->get('/admin/users')->assertSee('Suspended')->assertSee('Reactivate');
        $this->put($statusUrl, ['status' => 'active'])->assertRedirect('/admin/users');
        Auth::forgetGuards();

        // A second session that never made a request while the account was suspended is stale too.
        $this->withSession([$guardKey => $business->id, 'account_session_version' => 0])
            ->put('/profile')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', $credentials)->assertSessionHas('account_session_version', 1);
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($business);
        $this->assertSame($business->id, User::where('email', $business->email)->value('id'));
    }

    private function account(string $name, string $email, bool $admin = false): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Hash::make(self::PASSWORD)]);
        $user->is_scheme_admin = $admin;
        $user->save();

        return $user;
    }
}
