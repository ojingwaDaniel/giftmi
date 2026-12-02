<?php

namespace Tests\Feature;

use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\MarketplaceListing;
use App\Models\Role;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_approved_seller_can_submit_a_product_listing_for_review(): void
    {
        Storage::fake('public');
        $sellerProfile = SellerProfile::factory()->create();
        $seller = $this->activateSeller($sellerProfile);

        $this->actingAs($seller)->post(route('seller.listings.store'), [
            ...$this->productDetails(),
            'image' => UploadedFile::fake()->image('gift.jpg'),
            'submit_for_review' => '1',
        ])->assertRedirect(route('seller.listings.index'));

        $listing = MarketplaceListing::query()->where('title', 'Thoughtful Gift Box')->firstOrFail();
        $this->assertSame(MarketplaceListingType::Product, $listing->type);
        $this->assertSame(MarketplaceListingStatus::PendingReview, $listing->status);
        $this->assertSame('NGN', $listing->currency);
        Storage::disk('public')->assertExists($listing->image_path);
    }

    public function test_seller_cannot_edit_another_sellers_listing(): void
    {
        $ownerProfile = SellerProfile::factory()->create();
        $listing = MarketplaceListing::factory()->create(['seller_profile_id' => $ownerProfile->id]);
        $otherProfile = SellerProfile::factory()->create();
        $otherSeller = $this->activateSeller($otherProfile);

        $this->actingAs($otherSeller)
            ->get(route('seller.listings.edit', $listing))
            ->assertForbidden();
    }

    public function test_seller_submitted_service_has_booking_details_and_no_stock(): void
    {
        $sellerProfile = SellerProfile::factory()->create(['business_type' => 'services']);
        $seller = $this->activateSeller($sellerProfile);

        $this->actingAs($seller)->post(route('seller.listings.store'), [
            'type' => 'service',
            'title' => 'Private Floral Workshop',
            'description' => 'A guided floral design session for two.',
            'category' => 'Experiences',
            'price' => '45000.00',
            'duration_minutes' => '120',
            'service_location' => 'Lagos',
            'submit_for_review' => '1',
        ])->assertRedirect(route('seller.listings.index'));

        $listing = MarketplaceListing::query()->where('title', 'Private Floral Workshop')->firstOrFail();
        $this->assertSame(MarketplaceListingType::Service, $listing->type);
        $this->assertSame(120, $listing->duration_minutes);
        $this->assertNull($listing->stock_quantity);
    }

    public function test_admin_can_publish_a_reviewed_listing_and_only_published_items_show_publicly(): void
    {
        $sellerProfile = SellerProfile::factory()->create();
        $publishedListing = MarketplaceListing::factory()->create([
            'seller_profile_id' => $sellerProfile->id,
            'title' => 'Thoughtful Gift Box',
            'status' => MarketplaceListingStatus::PendingReview,
            'submitted_at' => now(),
        ]);
        MarketplaceListing::factory()->create([
            'seller_profile_id' => $sellerProfile->id,
            'title' => 'Private Draft Gift',
            'status' => MarketplaceListingStatus::Draft,
        ]);
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::query()->where('name', 'administrator')->firstOrFail());

        $this->actingAs($administrator)->post(route('admin.marketplace-listings.review', $publishedListing), [
            'decision' => 'publish',
        ])->assertRedirect(route('admin.marketplace-listings.index'));

        $this->assertSame(MarketplaceListingStatus::Published, $publishedListing->fresh()->status);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Thoughtful Gift Box')
            ->assertSee($sellerProfile->business_name)
            ->assertDontSee('Private Draft Gift');
    }

    /** @return array<string, string> */
    private function productDetails(): array
    {
        return [
            'type' => 'product',
            'title' => 'Thoughtful Gift Box',
            'description' => 'A warm collection of gifts for an important moment.',
            'category' => 'Gift sets',
            'price' => '35000.00',
            'sku' => 'MV-BOX-001',
            'stock_quantity' => '6',
        ];
    }

    private function activateSeller(SellerProfile $sellerProfile): User
    {
        $seller = $sellerProfile->user;
        $seller->roles()->attach(Role::query()->where('name', 'seller')->firstOrFail());

        return $seller;
    }
}
