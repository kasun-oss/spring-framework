<?php
return static function (array $query): array {
    $area = $query['area'] ?? '25';
    if (array_diff(array_keys($query), ['area']) || !is_string($area)
        || !preg_match('/^[1-9][0-9]{0,2}$/D', $area) || (int)$area > 500) {
        throw new DomainException('Area must be 1 to 500');
    }
    return [
        'title'=>'Design estimate',
        'blocks'=>[
            ['story', ['heading'=>'Plan your garden.', 'body'=>'Sample design fee of LKR 800 per square metre. Plants and installation are separate.']],
            ['meter', ['area'=>$area, 'total'=>'LKR ' . number_format(800 * (int)$area)]],
        ],
    ];
};
