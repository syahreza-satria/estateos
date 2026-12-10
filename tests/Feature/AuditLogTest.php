<?php

use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ReservationRoom;
use App\Models\RoomType;
use App\Models\Shift;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\ShiftService;
use App\Services\StayService;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->property = propertyWithRooms();
    $this->room = roomNumber($this->property, '101');
    $this->owner = owner();
    $this->resepsionis = receptionist($this->property);
});

function logsFor(string $model, string $event)
{
    return Activity::query()->where('subject_type', $model)->where('event', $event)->orderBy('id')->get();
}

test('pembayaran tercatat beserta pelaku dan propertinya', function () {
    $shift = openShift($this->property);
    $r = book($this->room, inDays(0), inDays(2));
    $this->actingAs($this->resepsionis);

    app(PaymentService::class)->record($r, $this->resepsionis, PaymentMethod::Tunai, 100_000);

    $log = logsFor(Payment::class, 'created')->sole();
    expect($log->causer_id)->toBe($this->resepsionis->id)
        ->and((int) $log->getAttribute('property_id'))->toBe($this->property->id)
        ->and((int) $log->attribute_changes['attributes']['amount'])->toBe(100_000)
        ->and(logsFor(Shift::class, 'created'))->toHaveCount(1)
        ->and($shift->exists)->toBeTrue();
});

test('perubahan harga mencatat nilai lama dan baru', function () {
    $type = RoomType::withoutGlobalScopes()->findOrFail($this->room->room_type_id);
    $this->actingAs($this->owner);

    $type->update(['base_rate' => 450_000]);
    $this->property->update(['tax_percent' => 11]);

    $price = logsFor(RoomType::class, 'updated')->sole();
    expect((int) $price->attribute_changes['old']['base_rate'])->toBe(300_000)
        ->and((int) $price->attribute_changes['attributes']['base_rate'])->toBe(450_000)
        ->and((int) logsFor(Property::class, 'updated')->sole()->getAttribute('property_id'))->toBe($this->property->id);
});

test('baris kamar otomatis, void check-out awal, dan pelepasan kamar ikut tercatat', function () {
    $r = inHouse($this->room, 3);
    expect(logsFor(FolioItem::class, 'created'))->toHaveCount(3);

    app(StayService::class)->checkOut($r, $this->owner, acceptReceivable: true);
    expect(logsFor(FolioItem::class, 'updated'))->toHaveCount(2);

    $cancelled = book(roomNumber($this->property, '102'), inDays(1), inDays(2));
    app(BookingService::class)->transition($cancelled, ReservationStatus::Batal);

    expect(logsFor(Reservation::class, 'updated')->where('subject_id', $cancelled->id))->not->toBeEmpty()
        ->and(logsFor(ReservationRoom::class, 'updated')->last()->attribute_changes['attributes']['is_active'])->toBeFalsy();
});

test('tutup shift tercatat', function () {
    $shift = openShift($this->property, 50_000);

    app(ShiftService::class)->close($shift, $this->owner, 50_000, null);

    expect(logsFor(Shift::class, 'updated'))->toHaveCount(1);
});

test('hanya owner yang bisa membuka log audit, dengan filter jenis dan properti', function () {
    openShift($this->property);

    $this->actingAs($this->resepsionis)->get('/audit')->assertForbidden();

    $this->actingAs($this->owner)->get("/audit?type=kas&property={$this->property->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('activities.data', 1)
            ->where('activities.data.0.property', $this->property->name));
});
