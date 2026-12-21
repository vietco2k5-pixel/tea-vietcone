<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Delivery\ViettelPostGateway;
use App\Domain\Settings\Setting;
use App\Domain\Shipping\ShippingZone;
use App\Domain\Shipping\ShippingZoneProvince;
use App\Support\Provinces;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** FR-25: khu vực giao hàng, phí, COD, ngưỡng miễn phí (BPM-20.1). Đơn đã tạo giữ phí cũ (SHP-10). */
class ShippingAdminController
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => ShippingZone::with('provinces')->orderBy('id')->get()->map(fn ($z) => $this->present($z))]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate($this->rules(true, null), [], $this->names());
        $zone = DB::transaction(function () use ($d) {
            $zone = ShippingZone::create($d);
            $this->syncProvinces($zone, $d['province_codes']);
            Audit::record('shipping.zone_created', $zone, $d);

            return $zone;
        });

        return response()->json(['data' => $this->present($zone->load('provinces'))], 201);
    }

    public function update(Request $request, ShippingZone $zone): JsonResponse
    {
        $d = $request->validate($this->rules(false, $zone), [], $this->names());
        DB::transaction(function () use ($zone, $d) {
            $zone->update($d);
            if (array_key_exists('province_codes', $d)) {
                $this->syncProvinces($zone, $d['province_codes']);
            }
            Audit::record('shipping.zone_updated', $zone, $d);
        });

        return response()->json(['data' => $this->present($zone->fresh('provinces'))]);
    }

    public function destroy(ShippingZone $zone): Response
    {
        Audit::record('shipping.zone_deleted', $zone, ['name' => $zone->name]);
        $zone->delete();

        return response()->noContent();
    }

    public function settings(): JsonResponse
    {
        return response()->json(['data' => [
            'free_shipping_enabled' => (bool) Setting::get('free_shipping_enabled', false),
            'free_shipping_threshold' => (int) Setting::get('free_shipping_threshold', 0),
        ]]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $d = $request->validate([
            'free_shipping_enabled' => ['required', 'boolean'],
            'free_shipping_threshold' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [], ['free_shipping_threshold' => 'ngưỡng miễn phí vận chuyển']);
        Setting::put('free_shipping_enabled', (bool) $d['free_shipping_enabled']);
        Setting::put('free_shipping_threshold', (int) $d['free_shipping_threshold']);
        Audit::record('shipping.settings_updated', null, $d);

        return $this->settings();
    }

    /** @param list<string> $codes */
    /** Trạng thái kết nối Viettel Post để trang Vận chuyển hướng dẫn cấu hình. Không trả mật khẩu hay token. */
    public function carrier(): JsonResponse
    {
        return response()->json(['data' => [
            'configured' => ViettelPostGateway::configured(),
            'auth' => (string) config('viettelpost.token') !== '' ? 'token' : ((string) config('viettelpost.username') !== '' ? 'password' : null),
            'sandbox' => ViettelPostGateway::sandbox(),
            'base_url' => config('viettelpost.base_url'),
            'service' => config('viettelpost.service'),
            'webhook_url' => url('/webhooks/viettelpost'),
            'webhook_secret_set' => (string) config('viettelpost.webhook_secret') !== '',
        ]]);
    }

    public function checkCarrier(): JsonResponse
    {
        if (! ViettelPostGateway::configured()) {
            return response()->json(['data' => ['ok' => false, 'message' => 'Chưa cấu hình VTP_TOKEN hoặc VTP_USERNAME/VTP_PASSWORD.']]);
        }

        return response()->json(['data' => app(ViettelPostGateway::class)->check()]);
    }

    private function syncProvinces(ShippingZone $zone, array $codes): void
    {
        $zone->provinces()->delete();
        foreach (array_unique($codes) as $code) {
            ShippingZoneProvince::create(['shipping_zone_id' => $zone->id, 'province_code' => $code]);
        }
    }

    private function rules(bool $creating, ?ShippingZone $zone): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$req, 'string', 'max:100'],
            'shipping_fee' => [$req, 'integer', 'min:0', 'max:10000000'],
            'cod_enabled' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'province_codes' => [$req, 'array', 'min:1'],
            'province_codes.*' => [
                'string', Rule::in(Provinces::codes()),
                Rule::unique('shipping_zone_provinces', 'province_code')->when($zone, fn ($r) => $r->where(fn ($q) => $q->where('shipping_zone_id', '!=', $zone->id))),
            ],
        ];
    }

    private function names(): array
    {
        return ['name' => 'tên khu vực', 'shipping_fee' => 'phí vận chuyển', 'province_codes' => 'tỉnh/thành', 'province_codes.*' => 'tỉnh/thành'];
    }

    private function present(ShippingZone $z): array
    {
        return [
            'id' => $z->id, 'name' => $z->name, 'shipping_fee' => $z->shipping_fee, 'cod_enabled' => $z->cod_enabled, 'is_active' => $z->is_active,
            'province_codes' => $z->provinces->pluck('province_code')->sort()->values()->all(),
        ];
    }
}
