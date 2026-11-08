<?php

namespace App\Services\PdfService;

use App\Models\School;
use App\Models\Testimonial;

class GenerateTestimonialPDFService extends PdfServiceBase
{
    public function handle(string $schoolUsername, $id)
    {
        $school = School::with('user')->where('school_username', $schoolUsername)->first();

        $testimonial = Testimonial::where('school_username', $schoolUsername)
            ->where('id', $id)
            ->first();

        $data = [
            'school' => $school,
            'testimonial' => $testimonial,
            'date' => date('m/d/Y')
        ];

        return $this->streamPdf('pdf.testimonial', $data, 'testimonial.pdf', 'a4', 'landscape');
    }
}