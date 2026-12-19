<?php

namespace App\Domain\Delivery;

use RuntimeException;

/** Hãng vận chuyển từ chối hoặc không phản hồi khi tạo vận đơn. */
class CarrierError extends RuntimeException {}
