<?php

namespace App\Libraries\Export;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfExporter
{
    /**
     * Generate PDF binary stream for a trip version.
     *
     * @param array $trip
     * @param array $version
     * @param array $itinerary
     * @param array $worstCases
     * @param array $packing
     * @param array $spending
     * @return string PDF binary data
     */
    public function generate(array $trip, array $version, array $itinerary, array $worstCases, array $packing, array $spending): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);

        // Group itinerary by day
        $itineraryByDay = [];
        foreach ($itinerary as $item) {
            $day = (int) $item['day'];
            $itineraryByDay[$day][] = $item;
        }
        ksort($itineraryByDay);

        // Group packing by category
        $packingByCategory = [];
        foreach ($packing as $item) {
            $cat = ! empty($item['category']) ? $item['category'] : 'Umum';
            $packingByCategory[$cat][] = $item['item_name'];
        }

        $html = view('export/pdf_template', [
            'trip'              => $trip,
            'version'           => $version,
            'itineraryByDay'    => $itineraryByDay,
            'worstCases'        => $worstCases,
            'packingByCategory' => $packingByCategory,
            'spending'          => $spending,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
