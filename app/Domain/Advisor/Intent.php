<?php

namespace App\Domain\Advisor;

/** Ý định của câu hỏi gửi trợ lý. */
enum Intent: string
{
    case Buy = 'buy';
    case Brewing = 'brewing';
    case Storage = 'storage';
    case ProductInfo = 'product_info';
    case Compare = 'compare';
    case Policy = 'policy';
    case Other = 'other';
}
