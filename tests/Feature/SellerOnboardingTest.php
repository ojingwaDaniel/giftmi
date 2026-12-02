<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\User;
use App\SellerApplicationStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_can_submit_a_seller_application_with_private_documents(): void
    {
        Storage::fake('local', ['root' => storage_path('framework/testing/seller-documents-'.uniqid())]);
        $customer = $this->customer();

        $this->actingAs($customer)->post(route('seller.application.store'), [
            ...$this->validApplication(),
            'verification_documents' => [UploadedFile::fake()->create('registration.pdf', 120, 'application/pdf')],
        ])->assertRedirect(route('seller.application.create'));

        $sellerProfile = SellerProfile::query()->where('user_id', $customer->id)->firstOrFail();

        $this->assertSame(SellerApplicationStatus::Pending, $sellerProfile->status);
        $this->assertTrue($customer->fresh()->hasRole('customer'));
        $this->assertFalse($customer->fresh()->hasRole('seller'));
        $this->assertCount(1, $sellerProfile->verificationDocuments);
        Storage::disk('local')->assertExists($sellerProfile->verificationDocuments->first()->file_path);
    }

    public function test_customer_cannot_apply_twice_or_self_approve(): void
    {
        $customer = $this->customer();
        $sellerProfile = $customer->sellerProfile()->create($this->validApplication());

        $this->actingAs($customer)
            ->post(route('seller.application.store'), $this->validApplication())
            ->assertForbidden();

        $this->post(route('admin.seller-applications.approve', $sellerProfile))
            ->assertForbidden();

        $this->assertSame(SellerApplicationStatus::Pending, $sellerProfile->fresh()->status);
        $this->assertFalse($customer->fresh()->hasRole('seller'));
    }

    public function test_authorized_administrator_can_approve_and_activate_a_seller(): void
    {
        $customer = $this->customer();
        $sellerProfile = $customer->sellerProfile()->create($this->validApplication());
        $administrator = $this->administrator();

        $this->actingAs($administrator)->post(route('admin.seller-applications.approve', $sellerProfile), [
            'review_notes' => 'Business details reviewed.',
        ])->assertRedirect(route('admin.seller-applications.show', $sellerProfile));

        $this->assertSame(SellerApplicationStatus::Approved, $sellerProfile->fresh()->status);
        $this->assertSame($administrator->id, $sellerProfile->fresh()->reviewed_by);
        $this->assertTrue($customer->fresh()->hasRole('seller'));
    }

    public function test_authorized_administrator_must_give_a_reason_when_rejecting(): void
    {
        $customer = $this->customer();
        $sellerProfile = $customer->sellerProfile()->create($this->validApplication());

        $this->actingAs($this->administrator())
            ->post(route('admin.seller-applications.reject', $sellerProfile))
            ->assertSessionHasErrors('review_notes');

        $this->post(route('admin.seller-applications.reject', $sellerProfile), [
            'review_notes' => 'Please provide clearer business verification details.',
        ])->assertRedirect(route('admin.seller-applications.show', $sellerProfile));

        $this->assertSame(SellerApplicationStatus::Rejected, $sellerProfile->fresh()->status);
        $this->assertSame('Please provide clearer business verification details.', $sellerProfile->fresh()->review_notes);
        $this->assertFalse($customer->fresh()->hasRole('seller'));
    }

    public function test_seller_documents_are_only_downloadable_by_marketplace_reviewers(): void
    {
        Storage::fake('local', ['root' => storage_path('framework/testing/seller-download-'.uniqid())]);
        $customer = $this->customer();
        $sellerProfile = $customer->sellerProfile()->create($this->validApplication());
        $document = $sellerProfile->verificationDocuments()->create([
            'document_type' => 'business_verification',
            'file_path' => 'seller-applications/documents/registration.pdf',
        ]);
        Storage::disk('local')->put($document->file_path, 'private document');

        $this->actingAs($customer)
            ->get(route('admin.seller-applications.documents.download', [$sellerProfile, $document]))
            ->assertForbidden();

        $this->actingAs($this->administrator())
            ->get(route('admin.seller-applications.documents.download', [$sellerProfile, $document]))
            ->assertOk();
    }

    public function test_applicant_and_administrator_can_view_their_application_pages(): void
    {
        $customer = $this->customer();
        $sellerProfile = $customer->sellerProfile()->create($this->validApplication());

        $this->actingAs($customer)
            ->get(route('seller.application.create'))
            ->assertOk()
            ->assertSee('Lagos Flower House')
            ->assertSee('Pending');

        $administrator = $this->administrator();
        $this->actingAs($administrator)
            ->get(route('admin.seller-applications.index'))
            ->assertOk()
            ->assertSee('Lagos Flower House');

        $this->get(route('admin.seller-applications.show', $sellerProfile))
            ->assertOk()
            ->assertSee('Victoria Island, Lagos');
    }

    /** @return array<string, string> */
    private function validApplication(): array
    {
        return [
            'business_name' => 'Lagos Flower House',
            'business_description' => 'Hand-tied bouquets made for meaningful celebrations.',
            'business_category' => 'Flowers',
            'business_type' => 'products',
            'business_address' => 'Victoria Island, Lagos',
            'business_phone' => '+2348012345678',
        ];
    }

    private function customer(): User
    {
        $customer = User::factory()->create();
        $customer->roles()->attach(Role::query()->where('name', 'customer')->firstOrFail());

        return $customer;
    }

    private function administrator(): User
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::query()->where('name', 'administrator')->firstOrFail());

        return $administrator;
    }
}
