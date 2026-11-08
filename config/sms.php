<?php

return [
    'unit_cost' => (float) env('SMS_UNIT_COST', 0.45),
    'gateway_charge' => (float) env('SMS_GATEWAY_CHARGE', 0),
];
