<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_locale_cookie_picks_the_language()
    {
        $this->withUnencryptedCookie('locale', 'vi')
            ->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'vi')
                ->where('locales', ['vi' => 'Tiếng Việt', 'en' => 'English'])
            );
    }

    public function test_an_unknown_locale_falls_back_to_the_default()
    {
        $this->withUnencryptedCookie('locale', 'xx')
            ->get(route('login'))
            ->assertInertia(fn (Assert $page) => $page->where('locale', config('app.locale')));
    }

    public function test_validation_messages_follow_the_locale()
    {
        $this->withUnencryptedCookie('locale', 'vi')
            ->from(route('login'))
            ->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Email không được để trống.']);
    }

    public function test_core_and_module_strings_have_vietnamese_text()
    {
        app()->setLocale('vi');

        $this->assertSame('Đã cập nhật hồ sơ.', __('Profile updated.'));
        $this->assertSame('Đã tạo dịch vụ.', __('Service created.'));
        $this->assertSame('Bạn đang làm việc ở Salon Mây.', __('You are now working in :name.', ['name' => 'Salon Mây']));
    }
}
