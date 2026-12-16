<?php

use App\Models\LicenseType;
use App\Models\Question;
use App\Models\User;
use App\Models\UserQuestionProgress;

test('guests are redirected to the home page', function () {
    $this->get(route('dashboard'))->assertRedirect('/');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(User::factory()->create(['default_license_type_id' => LicenseType::factory()->create()->id]));

    $this->get(route('dashboard'))->assertOk();
});

test('a profile without a licence picks one before Home', function () {
    $this->actingAs(User::factory()->create(['default_license_type_id' => null]));

    $this->get(route('dashboard'))->assertRedirect(route('onboarding.license'));
});

test('pages share the app version for the update check', function () {
    config(['nativephp.version' => '1.7.0']);
    $this->actingAs(User::factory()->create(['default_license_type_id' => LicenseType::factory()->create()->id]));

    $this->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('appVersion', '1.7.0'));
});

test('progress counts only the chosen licence and its subcategories', function () {
    $license = LicenseType::factory()->create();
    $child = LicenseType::factory()->create(['parent_id' => $license->id]);
    $other = LicenseType::factory()->create();

    $own = Question::factory()->create(['is_active' => true]);
    $own->licenseTypes()->attach([$license->id, $child->id]);
    $childOnly = Question::factory()->create(['is_active' => true]);
    $childOnly->licenseTypes()->attach($child->id);
    $foreign = Question::factory()->create(['is_active' => true]);
    $foreign->licenseTypes()->attach($other->id);

    $user = User::factory()->create(['default_license_type_id' => $license->id]);
    foreach ([$own, $foreign] as $question) {
        UserQuestionProgress::create(['user_id' => $user->id, 'question_id' => $question->id, 'times_correct' => 1, 'times_wrong' => 0]);
    }

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('progress.total', 2)
            ->where('progress.studied', 1)
            ->where('progress.percentage', 50));
});
