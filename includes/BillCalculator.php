<?php
/**
 * BillCalculator
 * Slab-based electricity bill calculation.
 *
 * Slab 1 : first 50 units        @ Rs. 3.50 / unit
 * Slab 2 : next 100 units (51-150)  @ Rs. 4.00 / unit
 * Slab 3 : next 100 units (151-250) @ Rs. 5.20 / unit
 * Slab 4 : units above 250          @ Rs. 6.50 / unit
 */
class BillCalculator
{
    /** @var array<int,array{label:string,size:float,rate:float}> */
    private static array $slabs = [
        ['label' => '0 - 50 units',    'size' => 50,  'rate' => 3.50],
        ['label' => '51 - 150 units',  'size' => 100, 'rate' => 4.00],
        ['label' => '151 - 250 units', 'size' => 100, 'rate' => 5.20],
        ['label' => 'Above 250 units', 'size' => INF, 'rate' => 6.50],
    ];

    public static function getSlabDefinitions(): array
    {
        return self::$slabs;
    }

    /**
     * @return array{units:float,breakdown:array,energyCharge:float,total:float}
     */
    public static function calculate(float $units): array
    {
        $units = max(0, $units);
        $remaining = $units;
        $breakdown = [];
        $energyCharge = 0.0;

        foreach (self::$slabs as $slab) {
            if ($remaining <= 0) {
                $breakdown[] = [
                    'label'      => $slab['label'],
                    'rate'       => $slab['rate'],
                    'unitsUsed'  => 0,
                    'amount'     => 0,
                    'active'     => false,
                ];
                continue;
            }

            $slabUnits = min($remaining, $slab['size']);
            $amount    = round($slabUnits * $slab['rate'], 2);

            $breakdown[] = [
                'label'      => $slab['label'],
                'rate'       => $slab['rate'],
                'unitsUsed'  => $slabUnits,
                'amount'     => $amount,
                'active'     => $slabUnits > 0,
            ];

            $energyCharge += $amount;
            $remaining    -= $slabUnits;
        }

        $energyCharge = round($energyCharge, 2);

        return [
            'units'        => $units,
            'breakdown'    => $breakdown,
            'energyCharge' => $energyCharge,
            'total'        => $energyCharge,
        ];
    }
}
