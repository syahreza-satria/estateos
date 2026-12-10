<?php

use App\Enums\DepositMethod;
use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToProperty;
use App\Models\FolioItem;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Services\PaymentService;
use App\Services\ShiftService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Semua rute dengan parameter diperiksa otomatis. Rute baru dengan parameter yang belum
 * dikenal membuat test ini gagal sampai datanya ditambahkan di sini.
 */
test('resepsionis properti lain ditolak di setiap rute yang menunjuk data', function () {
    $property = propertyWithRooms();
    $owner = owner();
    $shift = openShift($property, 500_000);
    $reservation = inHouse(roomNumber($property, '101'), 2);
    $payment = app(PaymentService::class)->record($reservation, $owner, PaymentMethod::Tunai, 100_000);
    $expense = app(ShiftService::class)->addExpense($shift, $owner, 10_000, 'Air galon');
    $deposit = app(ShiftService::class)->addDeposit($shift, $owner, 10_000, DepositMethod::Tunai, 'Bu Sari');
    $room = roomNumber($property, '102');

    $ids = [
        'reservation' => $reservation->id,
        'reservation_room' => ReservationRoom::withoutGlobalScopes()->where('reservation_id', $reservation->id)->value('id'),
        'folio_item' => FolioItem::withoutGlobalScopes()->where('reservation_id', $reservation->id)->value('id'),
        'payment' => $payment->id,
        'shift' => $shift->id,
        'cash_expense' => $expense->id,
        'cash_deposit' => $deposit->id,
        'property' => $property->id,
        'room' => $room->id,
        'room_type' => $room->room_type_id,
        'user' => $owner->id,
        'guest' => $reservation->guest_id,
    ];

    $outsider = receptionist(propertyWithRooms(1));
    $checked = 0;

    foreach (Route::getRoutes() as $route) {
        $parameters = $route->parameterNames();
        if ($parameters === [] || ! in_array('web', $route->gatherMiddleware(), true) || Str::startsWith($route->uri(), ['reset-password', 'storage'])) {
            continue;
        }

        $uri = $route->uri();
        foreach ($parameters as $name) {
            expect($ids)->toHaveKey($name, message: "Rute {$uri}: parameter {$name} belum diuji.");
            $uri = str_replace('{'.$name.'}', (string) $ids[$name], $uri);
        }

        foreach (array_diff($route->methods(), ['HEAD', 'PATCH']) as $method) {
            $status = $this->actingAs($outsider)->call($method, '/'.$uri)->getStatusCode();
            expect($status)->toBeIn([403, 404], "{$method} /{$uri} mengembalikan {$status}");
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(30);
});

test('halaman khusus owner ditolak untuk resepsionis', function (string $url) {
    $this->actingAs(receptionist(propertyWithRooms(1)))->get($url)->assertForbidden();
})->with(['/audit', '/reports', '/reports/excel', '/reports/pdf', '/users', '/users/create', '/properties/create']);

test('setiap model dengan kolom property_id dibatasi per properti', function () {
    $missing = [];

    foreach (glob(app_path('Models/*.php')) as $file) {
        $class = 'App\\Models\\'.basename($file, '.php');
        /** @var Model $model */
        $model = new $class;

        if (Schema::hasColumn($model->getTable(), 'property_id') && ! in_array(BelongsToProperty::class, class_uses_recursive($class), true)) {
            $missing[] = class_basename($class);
        }
    }

    expect($missing)->toBe([]);
});

test('kamar dengan riwayat reservasi tidak bisa dihapus', function () {
    $property = propertyWithRooms(2);
    $used = roomNumber($property, '101');
    $unused = roomNumber($property, '102');
    book($used, inDays(1), inDays(2));
    $this->actingAs(owner());

    $this->delete("/rooms/{$used->id}")->assertSessionHas('error');
    $this->delete("/rooms/{$unused->id}")->assertSessionHasNoErrors();

    expect(Room::withoutGlobalScopes()->find($used->id))->not->toBeNull()
        ->and(Room::withoutGlobalScopes()->find($unused->id))->toBeNull();
});

test('header keamanan terpasang', function () {
    $response = $this->actingAs(owner())->get('/audit');

    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('backup database dan bukti pembayaran terjadwal ke disk backups', function () {
    $commands = collect(app(Schedule::class)->events())->map(fn ($event) => (string) $event->command)->implode(' ');

    expect($commands)->toContain('backup:run')->toContain('backup:clean')->toContain('backup:monitor')
        ->and(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('backup.backup.source.files.include'))->toBe([storage_path('app'.DIRECTORY_SEPARATOR.'private')])
        ->and(config('backup.backup.source.databases'))->not->toBeEmpty();
});
